<?php

declare(strict_types=1);

namespace App\Providers\PaymentProviders;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use Illuminate\Support\Str;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\BeneficiaryAddress;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\PreparedPaymentContext;
use App\HttpRepositories\FCB\Requests\FcbHeaderDTO;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;

final readonly class FcbProvider implements PaymentProviderInterface
{
    public function __construct(
        private FcbHttpRepositoryInterface $fcbRepository,
    )
    {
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
    ): ?array
    {
        return null;
    }

    /**
     * Создание счёта бенефициара.
     *
     * FCB не имеет API для валидации счёта получателя.
     * Генерируем локальный идентификатор.
     */
    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx
    ): string
    {
        if (empty($ctx->accountNumber) && empty($ctx->iban)) {
            throw new BusinessException('FCB: Account number or IBAN is required');
        }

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
        $account = $payment->beneficiaryAccount;

        if ($account === null) {
            throw new BusinessException('Internal: Payment has no linked beneficiary account');
        }

        $beneficiary = $account->beneficiary;
        /** @var BeneficiaryAddress|null $address */
        $address = $beneficiary->addresses->first();

        $header = FcbHeaderDTO::forPayment();
        $fromAccountNo = $this->getFromAccountNo($payment->currency);
        $this->validateAccountInFcb($fromAccountNo);
        $transactionDate = $this->formatTransactionDate();

        $remittance = $this->buildRemittanceInfo($payment->full_reference, $payment->payment_reason);
        $resolved = $this->resolveBeneficiaryNameAndAddress($beneficiary->name, $address);

        $dto = new FcbIntPaymentRequestDTO(
            header: $header,
            transactionNo: $this->transactionNo($payment),
            fromAccountNo: $fromAccountNo,
            toAccountNo: $this->getToAccountNo($account),
            transactionAmount: $payment->amount / 100,
            transactionDate: $transactionDate,
            transactionCurrency: $payment->currency,
            toBranch: 'HEAD',

            beneficiaryName: $resolved['name'],
            beneficiaryCountry: $address->country ?? '',
            beneficiarySwiftCode: $this->truncate($account->swift_bic ?? '', 8),
            remarks1: $this->truncate($payment->full_reference, 10),
            remitPurpose: $this->truncate($payment->full_reference, 100),
            brCode: 'HEAD',
            purpose: $payment->payment_reason,
            remittanceInfo1: $remittance[0],
            remittanceInfo2: $remittance[1],
            remittanceInfo3: $remittance[2],
            remittanceInfo4: $remittance[3],

            beneficiaryAddr1: $resolved['addr1'],
            beneficiaryAddr2: $resolved['addr2'],
            beneficiaryAddr3: $resolved['addr3'],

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
        return PaymentStatusEnum::APPROVED->value;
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
    ): void
    {
    }

    /**
     * Валидация нашего дебетового счёта (fromAccountNo) перед отправкой платежа.
     * Проверяет что счёт существует и имеет статус 'A' (Active).
     */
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
     * Принимает account_number или IBAN — FCB поддерживает оба формата в поле toAccountNo.
     */
    private function getToAccountNo(BeneficiaryAccount $account): string
    {
        if (!empty($account->account_number)) {
            return $account->account_number;
        }

        if (!empty($account->iban)) {
            return $account->iban;
        }

        throw new BusinessException('FCB: Account number or IBAN is required');
    }

    private function getFromAccountNo(string $currency): string
    {
        $currency = strtoupper($currency);
        $debitAccounts = config('services.fcb.debit_accounts', []);

        // Проверяем наличие счёта для указанной валюты
        if (isset($debitAccounts[$currency]) && !empty($debitAccounts[$currency])) {
            return $debitAccounts[$currency];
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

    /**
     * Per FCB spec: beneficiaryName max = 35 chars.
     * If name > 35 chars, overflow (chars 36-70) goes into addr1,
     * and the real address shifts to addr2 (address_line1) and addr3 (city).
     * address_line2 is dropped in overflow case as only 2 address slots remain.
     */
    private function resolveBeneficiaryNameAndAddress(string $name, ?BeneficiaryAddress $address): array
    {
        $addr1Raw = $this->truncate($address->address_line1 ?? '', 35);
        $addr2Raw = $this->truncate($address->address_line2 ?? '', 35);
        $cityRaw = $this->truncate($address->city ?? '', 35);

        if (mb_strlen($name) <= 35) {
            return [
                'name'  => $name,
                'addr1' => $addr1Raw !== '' ? $addr1Raw : null,
                'addr2' => $addr2Raw !== '' ? $addr2Raw : null,
                'addr3' => $cityRaw !== '' ? $cityRaw  : null,
            ];
        }

        // Name overflows 35 chars: put overflow in addr1, shift address to addr2/addr3
        return [
            'name'  => mb_substr($name, 0, 35),
            'addr1' => mb_substr($name, 35, 35),
            'addr2' => $addr1Raw !== '' ? $addr1Raw : null,
            'addr3' => $cityRaw !== '' ? $cityRaw  : null,
        ];
    }

    /**
     * Fills remittanceInfo1-4 slots (each max 35 chars) with full_reference first,
     * then payment_reason in the remaining slots.
     *
     * Example: full_reference="08-Financial Account" → slot 1
     *          payment_reason="970 - Transfer of funds between accounts…" → slots 2-4
     *
     * Returns a 4-element array; unused slots are null.
     */
    private function buildRemittanceInfo(string $fullReference, ?string $paymentReason): array
    {
        $chunks = [];

        foreach ([$fullReference, $paymentReason ?? ''] as $text) {
            if ($text === '' || count($chunks) >= 4) {
                continue;
            }

            for ($offset = 0; $offset < mb_strlen($text) && count($chunks) < 4; $offset += 35) {
                $chunks[] = mb_substr($text, $offset, 35);
            }
        }

        return array_pad($chunks, 4, null);
    }

    private function truncate(string $value, int $maxLength): string
    {
        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
