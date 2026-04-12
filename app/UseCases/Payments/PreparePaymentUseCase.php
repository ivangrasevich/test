<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use Illuminate\Support\Str;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\BeneficiaryAddress;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Services\PaymentProviderFactory;
use App\DTOs\Payment\PreparedPayeeAddress;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\PreparedPaymentContext;
use App\Exceptions\IbanqBeneficiaryDeletedException;

readonly class PreparePaymentUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {}

    public function execute(int $paymentId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with('magmaPaymentRequest', 'beneficiaryAccount', 'client')
            ->find($paymentId);

        if ($payment === null) {
            return;
        }

        if (!in_array($payment->status, [
            PaymentStatusEnum::NEW->value,
            PaymentStatusEnum::FAILED->value,
        ], true)) {
            return;
        }

        if (!empty($payment->external_payment_id)) {
            return;
        }

        /** @var MagmaPaymentRequest|null $magma */
        $magma = $payment->magmaPaymentRequest;
        if ($magma === null) {
            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->save();

            return;
        }

        if ($payment->client === null) {
            throw new BusinessException("Payment [{$payment->id}] has no associated client.");
        }

        // Провайдер создаётся с credentials конкретного клиента
        $provider = $this->providerFactory->forClient($payment->client, $payment->provider);

        $payment->status = PaymentStatusEnum::PREPARING->value;
        $payment->save();

        $ctx = null;
        $beneficiary = null;
        $beneficiaryAccount = null;

        try {
            try {
                $ctx = $this->buildContext($payment, $magma);
            } catch (Throwable $e) {
                $this->logMagmaError($magma, 'build_context', $e);
                throw $e;
            }

            try {
                $beneficiary = $this->ensureBeneficiary($provider, $ctx);
            } catch (Throwable $e) {
                $this->logMagmaError($magma, 'ensure_beneficiary', $e);
                throw $e;
            }

            try {
                $beneficiaryAccount = $this->ensureBeneficiaryAccount($provider, $beneficiary, $ctx);
            } catch (Throwable $e) {
                $this->logMagmaError($magma, 'ensure_beneficiary_account', $e);
                throw $e;
            }

            $payment->beneficiary_account_id = $beneficiaryAccount->id;
            $payment->status = PaymentStatusEnum::ON_REVIEW->value;
            $payment->save();

        } catch (Throwable $e) {
            $isBankError = $payment->provider === BankEnum::FCB->value;

            $status = $isBankError
                ? PaymentStatusEnum::BANK_ERROR
                : PaymentStatusEnum::FAILED;

            if ($beneficiaryAccount === null && $beneficiary !== null && $ctx !== null) {
                $beneficiaryAccount = $this->findBeneficiaryAccount($beneficiary, $ctx);
            }

            if ($beneficiaryAccount !== null) {
                $payment->beneficiary_account_id = $beneficiaryAccount->id;

                if ($isBankError && empty($beneficiaryAccount->account_id)) {
                    $beneficiaryAccount->account_id = 'fcb_local_acc_' . Str::uuid()->toString();
                    $beneficiaryAccount->save();
                }
            }

            $payment->status = $status->value;
            $payment->save();

            $magma->status = $status->value;
            $magma->save();

            throw $e;
        }
    }

    private function logMagmaError(MagmaPaymentRequest $magma, string $stage, Throwable $e): void
    {
        $errors = $magma->errors ?? [];

        $errors[] = [
            'stage' => $stage,
            'error' => $e->getMessage(),
        ];

        $magma->errors = $errors;
        $magma->save();
    }

    private function buildContext(Payment $payment, MagmaPaymentRequest $magma): PreparedPaymentContext
    {
        $address = new PreparedPayeeAddress(
            addressLine1: $magma->payee_address_line1,
            addressLine2: $magma->payee_address_line2,
            city: $magma->payee_address_city,
            postCode: $magma->payee_address_post_code,
            country: $magma->payee_address_country,
        );

        $profileType = $this->normalizeProfileType($magma->payee_profile_type);

        $fullName = $magma->payee_name;

        if ($profileType === 'individual') {
            [$firstName, $lastName] = $this->splitPersonName($fullName);
        } else {
            $firstName = null;
            $lastName = null;
        }

        return new PreparedPaymentContext(
            paymentId: $payment->id,
            clientId: $payment->client_id ?? throw new BusinessException("Payment [{$payment->id}] has no client_id."),
            profileType: $profileType,
            payeeName: $fullName,
            payeeFirstName: $firstName,
            payeeLastName: $lastName,
            payeeCountry: $magma->payee_address_country,
            payeeRegistrationNumber: $magma->payee_registration_number ?? null,
            iban: $magma->payee_iban,
            swiftBic: $magma->payee_swift_code,
            bankCountry: $magma->payee_bank_country,
            currency: $payment->currency,
            amountMinor: $payment->amount,
            full_reference: substr($magma->full_reference, 0, 35),
            uniqueReference: $magma->unique_reference,
            accountHolder: $magma->payee_account_holder,
            address: $address,
            accountNumber: $magma->payee_account_number,
            bankName: $magma->payee_bank_name,
        );
    }

    private function splitPersonName(string $rawName): array
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $rawName));
        if ($name === '') {
            return [null, null];
        }

        $parts = explode(' ', $name);

        if (count($parts) === 1) {
            return [$parts[0], null];
        }

        if (count($parts) === 2) {
            return [$parts[0], $parts[1]];
        }

        $firstName = array_shift($parts);
        $lastName = implode(' ', $parts);

        return [$firstName, $lastName];
    }

    private function normalizeProfileType(string $raw): string
    {
        $value = strtolower($raw);

        return match ($value) {
            'individual', 'person' => 'individual',
            default => 'corporate',
        };
    }

    private function ensureBeneficiary(
        PaymentProviderInterface $provider,
        PreparedPaymentContext $ctx
    ): Beneficiary {
        // Поиск строго по клиенту — исключает смешение данных между клиентами
        $beneficiary = Beneficiary::query()
            ->where('client_id', $ctx->clientId)
            ->where('unique_reference', $ctx->uniqueReference)
            ->where('provider', $provider->getProvider()->value)
            ->first();

        if ($beneficiary !== null) {
            return $this->syncExistingBeneficiaryIfNeeded($provider, $beneficiary, $ctx);
        }

        return $this->resolveBeneficiaryViaProvider($provider, $ctx);
    }

    private function syncExistingBeneficiaryIfNeeded(
        PaymentProviderInterface $provider,
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): Beneficiary {
        if ($beneficiary->status === SyncStatusEnum::SYNCED->value && $beneficiary->beneficiary_id) {
            return $beneficiary;
        }

        $remote = $provider->searchBeneficiary($ctx);

        if ($remote !== null) {
            $beneficiary->beneficiary_id = $remote['id'];
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        }

        return $this->createBeneficiaryInBankFromLocal($provider, $beneficiary, $ctx);
    }

    private function resolveBeneficiaryViaProvider(
        PaymentProviderInterface $provider,
        PreparedPaymentContext $ctx
    ): Beneficiary {
        $remote = $provider->searchBeneficiary($ctx);

        if ($remote !== null) {
            // Проверяем существующего по beneficiary_id строго в рамках клиента
            $existing = Beneficiary::query()
                ->where('client_id', $ctx->clientId)
                ->where('beneficiary_id', $remote['id'])
                ->where('provider', $provider->getProvider()->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $beneficiary = new Beneficiary();
            $beneficiary->client_id = $ctx->clientId;
            $beneficiary->beneficiary_type = $ctx->profileType;
            $beneficiary->provider = $provider->getProvider()->value;
            $beneficiary->first_names = $ctx->payeeFirstName;
            $beneficiary->last_name = $ctx->payeeLastName;
            $beneficiary->name = (string) $ctx->payeeName;
            $beneficiary->unique_reference = $ctx->uniqueReference;
            $beneficiary->beneficiary_id = $remote['id'];
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            $address = $ctx->address;
            $beneficiaryAddress = new BeneficiaryAddress();
            $beneficiaryAddress->beneficiary_id = $beneficiary->id;
            $beneficiaryAddress->address_line1 = $address->addressLine1;
            $beneficiaryAddress->address_line2 = $address->addressLine2;
            $beneficiaryAddress->city = $address->city;
            $beneficiaryAddress->postcode = $address->postCode;
            $beneficiaryAddress->country = $address->country;
            $beneficiaryAddress->save();

            return $beneficiary;
        }

        return $this->createBeneficiaryCompletelyNew($provider, $ctx);
    }

    private function createBeneficiaryCompletelyNew(
        PaymentProviderInterface $provider,
        PreparedPaymentContext $ctx
    ): Beneficiary {
        $beneficiary = new Beneficiary();
        $beneficiary->client_id = $ctx->clientId;
        $beneficiary->beneficiary_type = $ctx->profileType;
        $beneficiary->provider = $provider->getProvider()->value;
        $beneficiary->first_names = $ctx->payeeFirstName;
        $beneficiary->last_name = $ctx->payeeLastName;
        $beneficiary->name = (string) $ctx->payeeName;
        $beneficiary->unique_reference = $ctx->uniqueReference;
        $beneficiary->status = SyncStatusEnum::LOCAL_ONLY->value;
        $beneficiary->save();

        $address = $ctx->address;
        $beneficiaryAddress = new BeneficiaryAddress();
        $beneficiaryAddress->beneficiary_id = $beneficiary->id;
        $beneficiaryAddress->address_line1 = $address->addressLine1;
        $beneficiaryAddress->address_line2 = $address->addressLine2;
        $beneficiaryAddress->city = $address->city;
        $beneficiaryAddress->postcode = $address->postCode;
        $beneficiaryAddress->country = $address->country;
        $beneficiaryAddress->save();

        try {
            $externalId = $provider->createBeneficiary($ctx);

            $beneficiary->beneficiary_id = $externalId;
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        } catch (Throwable $e) {
            $beneficiary->status = SyncStatusEnum::SYNC_FAILED->value;
            $beneficiary->save();

            throw $e;
        }
    }

    private function createBeneficiaryInBankFromLocal(
        PaymentProviderInterface $provider,
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): Beneficiary {
        try {
            $externalId = $provider->createBeneficiary($ctx);

            $beneficiary->beneficiary_id = $externalId;
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        } catch (Throwable $e) {
            $beneficiary->status = SyncStatusEnum::SYNC_FAILED->value;
            $beneficiary->save();

            throw $e;
        }
    }

    // -------------------------------------------------
    // BeneficiaryAccount
    // -------------------------------------------------

    private function findBeneficiaryAccount(Beneficiary $beneficiary, PreparedPaymentContext $ctx): ?BeneficiaryAccount
    {
        $query = BeneficiaryAccount::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('currency', $ctx->currency);

        if (!empty($ctx->iban)) {
            $query->where('iban', $ctx->iban);
        } else {
            $query->where('account_number', $ctx->accountNumber);
        }

        return $query->first();
    }

    private function ensureBeneficiaryAccount(
        PaymentProviderInterface $provider,
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): BeneficiaryAccount {
        $query = BeneficiaryAccount::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('currency', $ctx->currency);

        if (!empty($ctx->iban)) {
            $query->where('iban', $ctx->iban);
        } else {
            $query->where('account_number', $ctx->accountNumber);
        }

        $account = $query->first();

        if ($account !== null) {
            return $this->syncExistingAccountIfNeeded($provider, $beneficiary, $account, $ctx);
        }

        return $this->createNewAccountAndSync($provider, $beneficiary, $ctx);
    }

    private function syncExistingAccountIfNeeded(
        PaymentProviderInterface $provider,
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): BeneficiaryAccount {
        if ($account->status === SyncStatusEnum::SYNCED->value && $account->account_id) {
            return $account;
        }

        try {
            $remote = $provider->searchBeneficiaryAccount($beneficiary, $ctx);

            if ($remote !== null) {
                $account->account_id = $remote['id'];
                $account->status = SyncStatusEnum::SYNCED->value;
                $account->save();

                return $account;
            }

            return $this->createNewAccountAndSync($provider, $beneficiary, $ctx, $account);
        } catch (IbanqBeneficiaryDeletedException) {
            $beneficiary->beneficiary_id = null;
            $beneficiary->status = SyncStatusEnum::LOCAL_ONLY->value;
            $beneficiary->save();

            $account->account_id = null;
            $account->status = SyncStatusEnum::LOCAL_ONLY->value;
            $account->save();

            $this->createBeneficiaryInBankFromLocal($provider, $beneficiary, $ctx);

            return $this->createNewAccountAndSync($provider, $beneficiary, $ctx, $account);
        } catch (Throwable $e) {
            $account->status = SyncStatusEnum::SYNC_FAILED->value;
            $account->save();

            throw $e;
        }
    }

    private function createNewAccountAndSync(
        PaymentProviderInterface $provider,
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx,
        ?BeneficiaryAccount $existing = null,
    ): BeneficiaryAccount {
        $account = $existing ?? new BeneficiaryAccount;
        $isIndividual = $ctx->profileType === 'individual';

        if ($isIndividual) {
            $first = trim((string) $ctx->payeeFirstName);
            $last = trim((string) $ctx->payeeLastName);

            $holder = trim($first . ' ' . $last);
        } else {
            $holder = (string) $ctx->payeeName;
        }

        $account->beneficiary_id = $beneficiary->id;
        $account->iban = $ctx->iban;
        $account->currency = $ctx->currency;
        $account->swift_bic = $ctx->swiftBic;
        $account->bank_country = $ctx->bankCountry;
        $account->account_holder = $ctx->accountHolder;
        $account->nickname = $holder;
        $account->default_reference = $ctx->full_reference;
        $account->status = SyncStatusEnum::LOCAL_ONLY->value;
        $account->account_number = $ctx->accountNumber;
        $account->save();

        try {
            $externalAccountId = $provider->createBeneficiaryAccount($beneficiary, $account, $ctx);

            $account->account_id = $externalAccountId;
            $account->status = SyncStatusEnum::SYNCED->value;
            $account->save();

            return $account;
        } catch (Throwable $e) {
            $account->status = SyncStatusEnum::SYNC_FAILED->value;
            $account->save();

            throw $e;
        }
    }
}
