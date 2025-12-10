<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use RuntimeException;
use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\BeneficiaryAddress;
use App\Models\MagmaPaymentRequest;
use App\DTOs\Payment\PreparedPayeeAddress;
use App\DTOs\Payment\PreparedPaymentContext;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountResponse;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;

readonly class PreparePaymentUseCase
{
    public function __construct(
        private IbanqHttpRepositoryInterface $ibanq,
    ) {
    }

    public function execute(int $paymentId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with('magmaPaymentRequest', 'beneficiaryAccount')
            ->find($paymentId);

        if ($payment === null) {
            return;
        }

        // Обрабатываем только NEW / FAILED
        if (!in_array($payment->status, [
            PaymentStatusEnum::NEW->value,
            PaymentStatusEnum::FAILED->value,
        ], true)) {
            return;
        }

        // Если уже есть ifx_payment_id — считаем, что платёж уже создан
        if (!empty($payment->ifx_payment_id)) {
            return;
        }

        /** @var MagmaPaymentRequest|null $magma */
        $magma = $payment->magmaPaymentRequest;
        if ($magma === null) {
            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->save();

            return;
        }

        // Переводим Payment в PREPARING
        $payment->status = PaymentStatusEnum::PREPARING->value;
        $payment->save();

        try {
            try {
                $ctx = $this->buildContext($payment, $magma);
            } catch (Throwable $e) {
                $this->logMagmaError($magma, 'build_context', $e);
                throw $e;
            }

            try {
                $beneficiary = $this->ensureBeneficiary($ctx);
            } catch (Throwable $e) {
                $this->logMagmaError($magma, 'ensure_beneficiary', $e);
                throw $e;
            }

            try {
                $beneficiaryAccount = $this->ensureBeneficiaryAccount($beneficiary, $ctx);
            } catch (Throwable $e) {
                $this->logMagmaError($magma, 'ensure_beneficiary_account', $e);
                throw $e;
            }

            // 4. Перевод оплаты на статус ON_REVIEW чтобы дальше решал админ
            $payment->beneficiary_account_id = $beneficiaryAccount->id;
            $payment->status = PaymentStatusEnum::ON_REVIEW->value;
            $payment->save();

        } catch (Throwable $e) {
            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->save();

            $magma->status = PaymentStatusEnum::FAILED->value;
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
            profileType: $profileType,
            payeeName: $fullName,
            payeeFirstName: $firstName,
            payeeLastName: $lastName,
            payeeCountry: $magma->payee_address_country,
            payeeRegistrationNumber: $magma->payee_registration_number ?? null,
            payeeEmail: null,
            payeePhone: null,
            iban: $magma->payee_iban,
            swiftBic: $magma->payee_swift_code,
            bankCountry: $magma->payee_bank_country,
            currency: $payment->currency,
            amountMinor: $payment->amount,
            full_reference: substr($magma->full_reference, 0, 35),
            sendOn: $payment->send_on?->toDateString(),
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

    private function ensureBeneficiary(PreparedPaymentContext $ctx): Beneficiary
    {
        $beneficiary = Beneficiary::query()
            ->where('unique_reference', $ctx->uniqueReference)
            ->first();

        if ($beneficiary !== null) {
            return $this->syncExistingBeneficiaryIfNeeded($beneficiary, $ctx);
        }

        return $this->resolveBeneficiaryViaIbanq($ctx);
    }

    private function syncExistingBeneficiaryIfNeeded(Beneficiary $beneficiary, PreparedPaymentContext $ctx): Beneficiary
    {
        if ($beneficiary->status === SyncStatusEnum::SYNCED->value && $beneficiary->ifx_beneficiary_id) {
            return $beneficiary;
        }

        $remote = $this->searchBeneficiaryInIbanq($ctx);

        if ($remote !== null) {
            $beneficiary->ifx_beneficiary_id = $remote['id'];
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        }

        return $this->createBeneficiaryInIbanqFromLocal($beneficiary, $ctx);
    }

    private function resolveBeneficiaryViaIbanq(PreparedPaymentContext $ctx): Beneficiary
    {
        $remote = $this->searchBeneficiaryInIbanq($ctx);

        if ($remote !== null) {
            // если уже есть локальный с этим ifx_beneficiary_id — используем его
            $existing = Beneficiary::query()
                ->where('ifx_beneficiary_id', $remote['id'])
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $beneficiary = new Beneficiary();
            $beneficiary->beneficiary_type = $ctx->profileType;
            $beneficiary->provider = BankEnum::IBANQ->value;
            $beneficiary->first_names = $ctx->payeeFirstName;
            $beneficiary->last_name = $ctx->payeeLastName;
            $beneficiary->name = (string) $ctx->payeeName;
            $beneficiary->unique_reference = $ctx->uniqueReference;
            $beneficiary->email = $ctx->payeeEmail;
            $beneficiary->phone = $ctx->payeePhone;
            $beneficiary->ifx_beneficiary_id = $remote['id'];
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

        return $this->createBeneficiaryCompletelyNew($ctx);
    }

    /**
     * Ищем бенефициара в Ibanq по uniqueReference.
     */
    private function searchBeneficiaryInIbanq(PreparedPaymentContext $ctx): ?array
    {
        $response = $this->ibanq->listBeneficiaries($ctx->uniqueReference);

        foreach ($response->data ?? [] as $item) {
            $id = $item->id ?? null;
            if ($id === null) {
                continue;
            }

            // 1) по uniqueReference
            if (($item->uniqueReference ?? null) === $ctx->uniqueReference) {
                return ['id' => $id];
            }

            $type = $ctx->profileType;

            if ($type === 'corporate') {
                if (trim(($item->name ?? '')) === trim((string) $ctx->payeeName)) {
                    return ['id' => $id];
                }
            }

            if ($type === 'individual') {
                $ctxFirst = $ctx->payeeFirstName ?? null;
                $ctxLast = $ctx->payeeLastName ?? null;

                if (!empty($ctxFirst) && !empty($ctxLast)) {
                    if (
                        ($item->firstName ?? null) === $ctxFirst
                        && ($item->lastName ?? null) === $ctxLast
                    ) {
                        return ['id' => $id];
                    }
                }
            }
        }

        return null;
    }

    private function createBeneficiaryCompletelyNew(PreparedPaymentContext $ctx): Beneficiary
    {
        $beneficiary = new Beneficiary();
        $beneficiary->beneficiary_type = $ctx->profileType;
        $beneficiary->provider = BankEnum::IBANQ->value;
        $beneficiary->first_names = $ctx->payeeFirstName;
        $beneficiary->last_name = $ctx->payeeLastName;
        $beneficiary->name = (string) $ctx->payeeName;
        $beneficiary->unique_reference = $ctx->uniqueReference;
        $beneficiary->email = $ctx->payeeEmail;
        $beneficiary->phone = $ctx->payeePhone;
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
            $ibanqId = $this->createBeneficiaryInIbanq($ctx);

            $beneficiary->ifx_beneficiary_id = $ibanqId;
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        } catch (Throwable $e) {
            $beneficiary->status = SyncStatusEnum::SYNC_FAILED->value;
            $beneficiary->save();

            throw $e;
        }
    }

    private function createBeneficiaryInIbanqFromLocal(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): Beneficiary {
        try {
            $ibanqId = $this->createBeneficiaryInIbanq($ctx);

            $beneficiary->ifx_beneficiary_id = $ibanqId;
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        } catch (Throwable $e) {
            $beneficiary->status = SyncStatusEnum::SYNC_FAILED->value;
            $beneficiary->save();

            throw $e;
        }
    }

    private function createBeneficiaryInIbanq(PreparedPaymentContext $ctx): string
    {
        $addressDto = new IbanqAddressDTO(
            addressLine1: $ctx->address->addressLine1,
            addressLine2: $ctx->address->addressLine2,
            city: $ctx->address->city ?? '',
            postCode: $ctx->address->postCode,
            country: $ctx->address->country ?? '',
        );

        $request = new CreateBeneficiariesRequestDTO(
            type: $ctx->profileType,
            address: $addressDto,
            firstName: $ctx->payeeFirstName,
            lastName: $ctx->payeeLastName,
            name: $ctx->payeeName,
            customerReference: $ctx->payeeCountry,
            uniqueReference: $ctx->uniqueReference,
        );

        return $this->ibanq->createBeneficiary($request);
    }

    // -------------------------------------------------
    // BeneficiaryAccount
    // -------------------------------------------------

    private function ensureBeneficiaryAccount(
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
            return $this->syncExistingAccountIfNeeded($beneficiary, $account, $ctx);
        }

        return $this->createNewAccountAndSync($beneficiary, $ctx);
    }

    private function syncExistingAccountIfNeeded(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): BeneficiaryAccount {
        if ($account->status === SyncStatusEnum::SYNCED->value && $account->ifx_account_id) {
            return $account;
        }

        try {
            $remote = $this->findAccountInIbanq($beneficiary, $ctx);

            if ($remote !== null) {
                $account->ifx_account_id = $remote->id;
                $account->status = SyncStatusEnum::SYNCED->value;
                $account->save();

                return $account;
            }

            return $this->createNewAccountAndSync($beneficiary, $ctx, $account);
        } catch (Throwable $e) {
            $account->status = SyncStatusEnum::SYNC_FAILED->value;
            $account->save();

            throw $e;
        }
    }

    private function createNewAccountAndSync(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx,
        ?BeneficiaryAccount $existing = null,
    ): BeneficiaryAccount {
        $account = $existing ?? new BeneficiaryAccount();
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
            $dto = new CreateBeneficiaryAccountRequestDTO(
                currency: $account->currency,
                accountHolder: $account->account_holder,
                nickname: $account->nickname,
                defaultReference: $account->default_reference,
                accountNumber: $account->account_number,
                iban: $account->iban,
                swiftBic: $account->swift_bic,
            );

            $beneficiaryId = $beneficiary->ifx_beneficiary_id;
            if ($beneficiaryId === null) {
                throw new RuntimeException('Beneficiary is not synced with Ibanq');
            }

            $ibanqAccountId = $this->ibanq->addBeneficiaryAccount(
                $beneficiaryId,
                $dto
            );

            $account->ifx_account_id = $ibanqAccountId;
            $account->status = SyncStatusEnum::SYNCED->value;
            $account->save();

            return $account;
        } catch (Throwable $e) {
            $account->status = SyncStatusEnum::SYNC_FAILED->value;
            $account->save();

            throw $e;
        }
    }

    private function findAccountInIbanq(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): ?IbanqBeneficiaryAccountResponse {
        $beneficiaryId = $beneficiary->ifx_beneficiary_id;
        if ($beneficiaryId === null) {
            return null;
        }

        $response = $this->ibanq->listBeneficiaryAccounts($beneficiaryId);

        foreach ($response->data ?? [] as $item) {
            $sameCurrency = ($item->currency ?? null) === $ctx->currency;

            if (!empty($ctx->iban)) {
                if ($sameCurrency && ($item->iban ?? null) === $ctx->iban) {
                    return $item;
                }
            } elseif (!empty($ctx->accountNumber)) {
                if ($sameCurrency && ($item->accountNumber ?? null) === $ctx->accountNumber) {
                    return $item;
                }
            }
        }

        return null;
    }
}
