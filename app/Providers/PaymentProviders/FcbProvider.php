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
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Requests\FcbHeaderDTO;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;

/**
 * Провайдер для интеграции с FCB (First Capital Bank) согласно MAGMAH2H.
 *
 * Архитектура FCB:
 * - ОДИН платёж = ОДИН HTTP-запрос
 * - Нет consent, нет polling, нет callback
 * - Поддерживается ТОЛЬКО transactionTypeCode = "INT"
 *
 * Flow:
 * 1. Create - создание платежа локально (NEW)
 * 2. Prepare - Account Validation → ON_REVIEW или FAILED
 * 3. Approve - INT Payment → CREATED_IN_BANK или FAILED
 */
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
     * Формирует полный payload согласно документации MAGMAH2H.
     * @throws BusinessException
     */
    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        $header = FcbHeaderDTO::make('IntPayment');

        $dto = new FcbIntPaymentRequestDTO(
            header: $header,
            transactionNo: $this->transactionNo($payment),
            toAccountNo: $this->getToAccountNo($magma),
            transactionAmount: $payment->amount / 100,
            transactionDate: now()->format('Y-m-d'),
            transactionCurrency: $payment->currency,

            beneficiaryName: $this->truncate($magma->payee_name, 140),
            beneficiaryCountry: $magma->payee_address_country,
            beneficiarySwiftCode: $magma->payee_swift_code,
            remarks1: $this->truncate($magma->full_reference, 100),
            remitPurpose: $this->extractRemitPurpose($magma->full_reference),

            beneficiaryAddr1: $this->truncate($magma->payee_address_line1 ?? '', 100),
            beneficiaryAddr2: $this->truncate($magma->payee_address_line2 ?? '', 100),
            beneficiaryAddr3: $this->truncate($magma->payee_address_city ?? '', 100),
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
     * FCB не предоставляет API для проверки статуса платежа.
     */
    public function getPaymentStatus(string $externalPaymentId): string
    {
        return PaymentStatusEnum::CREATED_IN_BANK->value;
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

    /**
     * Валидация счёта через FCB Account Validation API.
     */
    private function validateAccountInFcb(string $accountId): void
    {
        $header = FcbHeaderDTO::make('AccountValidation');

        $dto = new FcbAccountValidationRequestDTO(
            header: $header,
            accountId: $accountId,
        );

        $response = $this->fcbRepository->validateAccount($dto);

        if (!$response->isSuccess) {
            $errorMsg = $response->message ?? 'Account validation failed';
            throw new BusinessException("FCB account validation failed: {$errorMsg}");
        }

        if ($response->accountStatus !== null && strtolower($response->accountStatus) !== 'active') {
            throw new BusinessException("FCB: Account is not active (status: {$response->accountStatus})");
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

    private function transactionNo(Payment $payment): string
    {
        return 'TXN' . $payment->id . '_' . $payment->currency;
    }

    private function extractRemitPurpose(string $reference): string
    {
        return $this->truncate($reference, 50);
    }

    private function truncate(string $value, int $maxLength): string
    {
        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
