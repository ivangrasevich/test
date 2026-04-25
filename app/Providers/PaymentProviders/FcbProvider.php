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
use App\DTOs\Payment\RemoteAccountData;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\RemoteBeneficiaryData;
use App\DTOs\Payment\PreparedPaymentContext;
use App\HttpRepositories\FCB\Requests\FcbHeaderDTO;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;

final readonly class FcbProvider implements PaymentProviderInterface
{
    /**
     * @param  array  $debitAccounts  Debit accounts by currency, e.g. ['ZAR' => '000...', 'EUR' => '000...'].
     *                                Loaded from client credentials — never hardcoded.
     */
    public function __construct(
        private FcbHttpRepositoryInterface $fcbRepository,
        private array $debitAccounts,
    ) {}

    public function getProvider(): BankEnum
    {
        return BankEnum::FCB;
    }

    /**
     * FCB has no real beneficiary API — beneficiaries are local UUIDs only.
     * Failures require admin review rather than an automatic retry,
     * so we use BANK_ERROR instead of FAILED.
     */
    public function getFailureStatus(): PaymentStatusEnum
    {
        return PaymentStatusEnum::BANK_ERROR;
    }

    public function searchBeneficiary(PreparedPaymentContext $ctx): ?RemoteBeneficiaryData
    {
        // FCB has no beneficiary search API — always let the caller create a local UUID.
        return null;
    }

    public function createBeneficiary(PreparedPaymentContext $ctx): string
    {
        return 'fcb_local_' . Str::uuid()->toString();
    }

    public function searchBeneficiaryAccount(
        ?string $externalBeneficiaryId,
        PreparedPaymentContext $ctx,
    ): ?RemoteAccountData {
        // FCB has no account search API — always let the caller create a local UUID.
        return null;
    }

    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): string {
        if (empty($ctx->accountNumber) && empty($ctx->iban)) {
            throw new BusinessException('FCB: Account number or IBAN is required');
        }

        return 'fcb_local_acc_' . Str::uuid()->toString();
    }

    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        $account = $payment->beneficiaryAccount;

        if ($account === null) {
            throw new BusinessException('Internal: Payment has no linked beneficiary account');
        }

        $beneficiary = $account->beneficiary;
        if ($beneficiary === null) {
            throw new BusinessException('Internal: Payment has no linked beneficiary');
        }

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
     * FCB has no payment status API.
     * After a successful createPayment(), the payment is considered APPROVED (terminal for FCB).
     * The SyncPaymentStatusesCommand will call this and receive APPROVED,
     * which mapBankStatusToLocal() maps to COMPLETED.
     */
    public function getPaymentStatus(string $externalPaymentId): string
    {
        return PaymentStatusEnum::APPROVED->value;
    }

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

    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void
    {
        // FCB has no beneficiary update API.
    }

    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload,
    ): void {
        // FCB has no account update API.
    }

    /**
     * Public wrapper for FCB account validation.
     * Used by RetryAccountValidationUseCase.
     *
     * @throws BusinessException
     */
    public function validateAccount(string $accountId): void
    {
        $this->validateAccountInFcb($accountId);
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

    /**
     * Returns the debit account for the given currency.
     * Accounts come from client credentials — never hardcoded.
     *
     * @throws BusinessException if currency is not configured
     */
    private function getFromAccountNo(string $currency): string
    {
        $currency = strtoupper($currency);

        if (isset($this->debitAccounts[$currency]) && !empty($this->debitAccounts[$currency])) {
            return $this->debitAccounts[$currency];
        }

        throw new BusinessException(
            "FCB: No debit account configured for currency {$currency}."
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

    private function resolveBeneficiaryNameAndAddress(string $name, ?BeneficiaryAddress $address): array
    {
        $addr1Raw = $this->truncate($address->address_line1 ?? '', 35);
        $addr2Raw = $this->truncate($address->address_line2 ?? '', 35);
        $cityRaw = $this->truncate($address->city ?? '', 35);

        if (mb_strlen($name) <= 35) {
            return [
                'name' => $name,
                'addr1' => $addr1Raw !== '' ? $addr1Raw : null,
                'addr2' => $addr2Raw !== '' ? $addr2Raw : null,
                'addr3' => $cityRaw !== '' ? $cityRaw : null,
            ];
        }

        return [
            'name' => mb_substr($name, 0, 35),
            'addr1' => mb_substr($name, 35, 35),
            'addr2' => $addr1Raw !== '' ? $addr1Raw : null,
            'addr3' => $cityRaw !== '' ? $cityRaw : null,
        ];
    }

    private function buildRemittanceInfo(string $fullReference, ?string $paymentReason): array
    {
        $parts = array_filter([$paymentReason, $fullReference], fn ($s) => $s !== null && $s !== '');
        $combined = mb_substr(implode(' ', $parts), 0, 140);

        $chunks = [];
        for ($offset = 0; $offset < mb_strlen($combined) && count($chunks) < 4; $offset += 35) {
            $chunk = trim(mb_substr($combined, $offset, 35));
            if ($chunk !== '') {
                $chunks[] = $chunk;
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
