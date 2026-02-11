<?php

declare(strict_types=1);

namespace App\Providers\PaymentProviders;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use Illuminate\Support\Str;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\PreparedPaymentContext;
use App\HttpRepositories\FCB\Requests\FcbHeaderDTO;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbTransactionInquiryRequestDTO;

final readonly class FcbProvider implements PaymentProviderInterface
{
    public function __construct(
        private FcbHttpRepositoryInterface $fcbRepository,
    ) {
    }

    public function getProvider(): BankEnum
    {
        return BankEnum::FCB;
    }

    /**
     * FCB не поддерживает поиск бенефициаров через API.
     */
    public function searchBeneficiary(PreparedPaymentContext $ctx): ?array
    {
        return null;
    }

    /**
     * FCB не имеет API для создания бенефициаров.
     * Генерируем локальный идентификатор.
     */
    public function createBeneficiary(PreparedPaymentContext $ctx): string
    {
        return 'fcb_local_' . Str::uuid()->toString();
    }

    /**
     * FCB не поддерживает поиск счетов бенефициаров через API.
     */
    public function searchBeneficiaryAccount(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): ?array {
        return null;
    }

    /**
     * Создание счёта бенефициара с валидацией через FCB API.
     *
     * Account Validation выполняется на этапе Prepare.
     * Если validation FAIL → платеж FAILED.
     */
    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx
    ): string {
        $accountNumber = $ctx->accountNumber;

        if (empty($accountNumber)) {
            throw new BusinessException('FCB: Account number is required');
        }

        $this->validateAccountInFcb($accountNumber);

        return 'fcb_local_acc_' . Str::uuid()->toString();
    }

    /**
     * Создание INT платежа в FCB.
     *
     * Вызывается на этапе Approve.
     * Формирует полный payload согласно документации MAGMAH2H (pages 10-13).
     *
     * @throws BusinessException
     */
    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        $header = FcbHeaderDTO::forPayment();
        $fromAccountNo = $this->getFromAccountNo($payment->currency);
        $transactionDate = $this->formatTransactionDate();

        $dto = new FcbIntPaymentRequestDTO(
            header: $header,
            transactionNo: $this->transactionNo($payment),
            fromAccountNo: $fromAccountNo,
            toAccountNo: $this->getToAccountNo($magma),
            transactionAmount: $payment->amount / 100,
            transactionDate: $transactionDate,
            transactionCurrency: $payment->currency,
            toBranch: 'HEAD',

            beneficiaryName: $this->truncate($magma->payee_name ?? '', 100),
            beneficiaryCountry: $magma->payee_address_country ?? '',
            beneficiarySwiftCode: $magma->payee_swift_code ?? '',
            remarks1: $this->truncate($magma->full_reference ?? '', 10),
            remitPurpose: $this->extractRemitPurpose($magma->full_reference ?? ''),
            brCode: 'HEAD',

            beneficiaryAddr1: $this->truncate($magma->payee_address_line1 ?? '', 35),
            beneficiaryAddr2: $this->truncate($magma->payee_address_line2 ?? '', 35),
            beneficiaryAddr3: $this->truncate($magma->payee_address_city ?? '', 35),

            chargeOption: 'OUR',
        );

        $response = $this->fcbRepository->createIntPayment($dto);

        if (!$response->isSuccess) {
            $errorMsg = $response->message ?? 'Unknown FCB error';
            $errorCode = $response->errorCode ?? 'N/A';

            throw new BusinessException("FCB payment failed [{$errorCode}]: {$errorMsg}");
        }

        if (empty($response->paymentId)) {
            throw new BusinessException('FCB: Payment created but no payment ID returned');
        }

        return $response->paymentId;
    }

    /**
     * Получение статуса платежа через FCB H2HTRANINQUIRY API.
     *
     * Per FCB spec (page 19-20):
     * - Success response means payment was found and processed
     * - Failure response means payment not found or error occurred
     */
    public function getPaymentStatus(string $externalPaymentId): string
    {
        $payment = Payment::query()->where('external_payment_id', $externalPaymentId)->first();

        if (empty($payment)) {
            throw new BusinessException('FCB: Payment not found');
        }

        $transactionNo = $this->transactionNo($payment);
        $account = $this->getFromAccountNo($payment->currency);

        $header = FcbHeaderDTO::forTransactionInquiry();

        $dto = new FcbTransactionInquiryRequestDTO(
            header: $header,
            transactionNo: $transactionNo,
            account: $account,
        );

        $result = $this->fcbRepository->inquire($dto);

        if ($result->isSuccessful && $result->found) {
            return 'completed';
        }

        return 'failed';
    }

    /**
     * Маппинг статуса FCB на локальный статус.
     */
    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string
    {
        $bankStatus = strtolower($bankStatus);

        return match ($bankStatus) {
            'completed', 'success', 'approved' => PaymentStatusEnum::COMPLETED->value,
            'failed', 'rejected', 'error' => PaymentStatusEnum::FAILED->value,
            'cancelled' => PaymentStatusEnum::CANCELLED->value,
            default => $currentLocalStatus,
        };
    }

    /**
     * FCB не поддерживает обновление бенефициаров.
     */
    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void
    {
    }

    /**
     * FCB не поддерживает обновление счетов бенефициаров.
     */
    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload
    ): void {
    }

    private function validateAccountInFcb(string $accountId): void
    {
        $header = FcbHeaderDTO::forAccountValidation();

        $dto = new FcbAccountValidationRequestDTO(
            header: $header,
            accountId: $accountId,
        );

        $response = $this->fcbRepository->validateAccount($dto);

        if (!$response->isSuccess) {
            throw new BusinessException("FCB account validation failed: {$response->message}");
        }

        $accountStatus = $response->accountStatus ?? '';

        if (strtoupper($accountStatus) !== 'A') {
            $statusDisplay = $accountStatus === '' ? 'empty' : $accountStatus;

            throw new BusinessException(
                "FCB: Account is not active (status: {$statusDisplay}). " .
                "Only accounts with status 'A' (Active) can receive payments."
            );
        }
    }

    /**
     * Получить toAccountNo (счёт получателя).
     */
    private function getToAccountNo(MagmaPaymentRequest $magma): string
    {
        if (!$magma->payee_account_number) {
            throw new BusinessException('FCB: Account number is required');
        }

        return $magma->payee_account_number;
    }

    private function getFromAccountNo(string $currency): string
    {
        $currency = strtoupper($currency);
        $debitAccounts = config('services.fcb.debit_accounts', []);

        // Проверяем наличие счёта для указанной валюты
        if (isset($debitAccounts[$currency]) && !empty($debitAccounts[$currency])) {
            return $debitAccounts[$currency];
        }

        // Fallback на устаревший единый счёт для обратной совместимости
        $legacyAccount = config('services.fcb.debit_account');
        if (!empty($legacyAccount)) {
            return $legacyAccount;
        }

        throw new BusinessException(
            "FCB: No debit account configured for currency {$currency}. " .
            "Please configure FCB_DEBIT_ACCOUNT_{$currency} in environment."
        );
    }

    private function formatTransactionDate(): string
    {
        return now()->format('Y-m-d\TH:i:s') . '.000';
    }

    private function transactionNo(Payment $payment): string
    {
        $base = 'TXN' . $payment->id;

        return mb_substr($base, 0, 13);
    }

    private function extractRemitPurpose(string $reference): string
    {
        return $this->truncate($reference, 100);
    }

    private function truncate(string $value, int $maxLength): string
    {
        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
