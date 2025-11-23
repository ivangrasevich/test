<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Enums\PaymentStatusEnum;
use App\Enums\SyncStatusEnum;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesAccountsRequestDTO;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;
use App\Models\Beneficiary;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PreparePaymentUseCase
{
    public function __construct(
        private readonly IbanqHttpRepositoryInterface $ibanq,
    ) {
    }

    public function execute(int $paymentId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with('magmaPaymentRequest', 'beneficiaryAccount')
            ->find($paymentId);

        if ($payment === null) {
            Log::warning('PreparePaymentUseCase: payment not found', ['payment_id' => $paymentId]);
            return;
        }

        if (!in_array($payment->status, [
            PaymentStatusEnum::NEW->value,
            PaymentStatusEnum::FAILED->value,
        ], true)) {
            // уже обрабатывается или завершён — выходим
            return;
        }

        /** @var MagmaPaymentRequest|null $magma */
        $magma = $payment->magmaPaymentRequest;
        if ($magma === null) {
            Log::error('PreparePaymentUseCase: magmaPaymentRequest not found', ['payment_id' => $payment->id]);
            return;
        }

        // 1. Переводим Payment в PREPARING
        $payment->status = PaymentStatusEnum::PREPARING->value;
        $payment->save();

        // 2. Собираем контекст
        $ctx = $this->buildContext($payment, $magma);

        // 3. Обеспечиваем Beneficiary
        $beneficiary = $this->ensureBeneficiary($ctx);

        // 4. Обеспечиваем BeneficiaryAccount
        $beneficiaryAccount = $this->ensureBeneficiaryAccount($beneficiary, $ctx);

        // 5. Валидации
        $this->validateBeforePayment($payment, $beneficiaryAccount, $ctx);

        // 6. Создаём платёж в Ibanq
        $this->createRemotePayment($payment, $magma, $beneficiaryAccount, $ctx);
    }

    // -------------------------------------------------
    // Контекст
    // -------------------------------------------------

    private function buildContext(Payment $payment, MagmaPaymentRequest $magma): PreparedPaymentContext
    {
        // profile_type: individual / corporate
        $profileType = $magma->payee_profile_type ?? 'individual';

        return new PreparedPaymentContext(
            paymentId: $payment->id,
            // если у Payment есть client_id — подставь, иначе можно убрать из DTO
            clientId: $payment->client_id ?? 0,
            profileType: $profileType,
            payeeName: (string) $magma->payee_name,
            payeeCountry: (string) ($magma->payee_address_country ?? $magma->payee_bank_country),
            payeeRegistrationNumber: null,        // в Magma сейчас нет
            payeeEmail: null,                     // в Magma сейчас нет
            payeePhone: null,                     // в Magma сейчас нет
            iban: (string) $magma->payee_iban,
            swiftBic: $magma->payee_swift_code,
            bankCountry: $magma->payee_bank_country,
            currency: $payment->currency,
            amountMinor: $payment->amount,
            reference: $payment->reference ?? $magma->reference ?? '',
            sendOn: $payment->send_on?->toDateString(),
            uniqueReference: $this->generateUniqueReference($magma),
            address: new PreparedPayeeAddress(
                buildingNumber: null,
                buildingName: null,
                streetName: $magma->payee_address_line1,
                city: $magma->payee_address_city,
                postCode: $magma->payee_address_post_code,
                country: $magma->payee_address_country,
            ),
        );
    }

    private function generateUniqueReference(MagmaPaymentRequest $magma): string
    {
        $raw = $magma->external_key . '|' . ($magma->payee_iban ?? '') . '|' . ($magma->payee_name ?? '');
        return substr(md5($raw), 0, 16);
    }

    // -------------------------------------------------
    // Beneficiary
    // -------------------------------------------------

    private function ensureBeneficiary(PreparedPaymentContext $ctx): Beneficiary
    {
        /** @var Beneficiary|null $beneficiary */
        $beneficiary = Beneficiary::query()
            ->where('profile_type', $ctx->profileType)
            ->where('name', $ctx->payeeName)
            ->where('country', $ctx->payeeCountry)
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
            // кейс B: есть в IFX
            return DB::transaction(function () use ($beneficiary, $remote): Beneficiary {
                $beneficiary->ifx_beneficiary_id = $remote['id'];
                $beneficiary->status = SyncStatusEnum::SYNCED->value;
                $beneficiary->save();

                return $beneficiary;
            });
        }

        // кейс C: создаём в IFX из локального
        return $this->createBeneficiaryInIbanqFromLocal($beneficiary, $ctx);
    }

    private function resolveBeneficiaryViaIbanq(PreparedPaymentContext $ctx): Beneficiary
    {
        $remote = $this->searchBeneficiaryInIbanq($ctx);

        if ($remote !== null) {
            // кейс B: есть в IFX, но не было локально
            return DB::transaction(function () use ($remote, $ctx): Beneficiary {
                $beneficiary = new Beneficiary();
                $beneficiary->profile_type     = $ctx->profileType;
                $beneficiary->name             = $ctx->payeeName;
                $beneficiary->country          = $ctx->payeeCountry;
                $beneficiary->unique_reference = $ctx->uniqueReference;
                $beneficiary->ifx_beneficiary_id = $remote['id'];
                $beneficiary->status           = SyncStatusEnum::SYNCED->value;
                $beneficiary->save();

                return $beneficiary;
            });
        }

        // кейс C: нет нигде
        return $this->createBeneficiaryCompletelyNew($ctx);
    }

    /**
     * Ищем бенефициара в Ibanq по фильтрам.
     *
     * @return array|null  ['id' => '...', ...]
     */
    private function searchBeneficiaryInIbanq(PreparedPaymentContext $ctx): ?array
    {
        $filters = new ListBeneficiariesRequestDTO(
            uniqueReference: $ctx->uniqueReference,
            country: $ctx->payeeCountry,
            type: $ctx->profileType,
            name: $ctx->payeeName,
        );

        $response = $this->ibanq->listBeneficiaries($filters); // ожидаем array

        $items = $response['data'] ?? $response ?? [];

        $item = collect($items)->first(function (array $item) use ($ctx) {
            if (!empty($ctx->uniqueReference) && ($item['uniqueReference'] ?? null) === $ctx->uniqueReference) {
                return true;
            }

            $name = $item['name'] ?? trim(($item['firstName'] ?? '') . ' ' . ($item['lastName'] ?? ''));
            return $name === $ctx->payeeName && ($item['country'] ?? null) === $ctx->payeeCountry;
        });

        return $item ?: null;
    }

    private function createBeneficiaryCompletelyNew(PreparedPaymentContext $ctx): Beneficiary
    {
        return DB::transaction(function () use ($ctx): Beneficiary {
            $beneficiary = new Beneficiary();
            $beneficiary->profile_type     = $ctx->profileType;
            $beneficiary->name             = $ctx->payeeName;
            $beneficiary->country          = $ctx->payeeCountry;
            $beneficiary->unique_reference = $ctx->uniqueReference;
            $beneficiary->status           = SyncStatusEnum::LOCAL_ONLY->value;
            $beneficiary->save();

            try {
                $ibanqId = $this->createBeneficiaryInIbanq($ctx);

                $beneficiary->ifx_beneficiary_id = $ibanqId;
                $beneficiary->status             = SyncStatusEnum::SYNCED->value;
                $beneficiary->save();
            } catch (\Throwable $e) {
                $beneficiary->status = SyncStatusEnum::SYNC_FAILED->value;
                $beneficiary->save();

                Log::error('Failed to sync beneficiary to Ibanq', [
                    'beneficiary_id' => $beneficiary->id,
                    'error'          => $e->getMessage(),
                ]);

                throw $e;
            }

            return $beneficiary;
        });
    }

    private function createBeneficiaryInIbanqFromLocal(Beneficiary $beneficiary, PreparedPaymentContext $ctx): Beneficiary
    {
        try {
            $ibanqId = $this->createBeneficiaryInIbanq($ctx);

            return DB::transaction(function () use ($beneficiary, $ibanqId): Beneficiary {
                $beneficiary->ifx_beneficiary_id = $ibanqId;
                $beneficiary->status             = SyncStatusEnum::SYNCED->value;
                $beneficiary->save();

                return $beneficiary;
            });
        } catch (\Throwable $e) {
            DB::transaction(function () use ($beneficiary, $e): void {
                $beneficiary->status = SyncStatusEnum::SYNC_FAILED->value;
                $beneficiary->save();

                Log::error('Failed to sync existing beneficiary to Ibanq', [
                    'beneficiary_id' => $beneficiary->id,
                    'error'          => $e->getMessage(),
                ]);
            });

            throw $e;
        }
    }

    private function createBeneficiaryInIbanq(PreparedPaymentContext $ctx): string
    {
        // один DTO на оба типа (individual/corporate)
        if ($ctx->profileType === 'individual') {
            [$firstName, $lastName] = $this->splitName($ctx->payeeName);

            $request = new CreateBeneficiariesRequestDTO(
                firstName: $firstName,
                lastName: $lastName,
                name: null,
                country: $ctx->payeeCountry,
                email: $ctx->payeeEmail,
                phone: $ctx->payeePhone,
                uniqueReference: $ctx->uniqueReference,
                address: new IbanqAddressDTO(
                    buildingNumber: $ctx->address->buildingNumber,
                    buildingName: $ctx->address->buildingName,
                    streetName: $ctx->address->streetName,
                    city: $ctx->address->city,
                    postCode: $ctx->address->postCode,
                    country: $ctx->address->country,
                )
            );

            // интерфейс возвращает string id
            return $this->ibanq->createBeneficiary($request);
        }

        // corporate
        $request = new CreateBeneficiariesRequestDTO(
            firstName: null,
            lastName: null,
            name: $ctx->payeeName,
            country: $ctx->payeeCountry,
            email: $ctx->payeeEmail,
            phone: $ctx->payeePhone,
            uniqueReference: $ctx->uniqueReference,
            address: new IbanqAddressDTO(
                buildingNumber: $ctx->address->buildingNumber,
                buildingName: $ctx->address->buildingName,
                streetName: $ctx->address->streetName,
                city: $ctx->address->city,
                postCode: $ctx->address->postCode,
                country: $ctx->address->country,
            )
        );

        return $this->ibanq->createBeneficiary($request);
    }

    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);
        return [$parts[0] ?? $fullName, $parts[1] ?? ''];
    }

    // -------------------------------------------------
    // BeneficiaryAccount
    // -------------------------------------------------

    private function ensureBeneficiaryAccount(Beneficiary $beneficiary, PreparedPaymentContext $ctx): BeneficiaryAccount
    {
        /** @var BeneficiaryAccount|null $account */
        $account = BeneficiaryAccount::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('iban', $ctx->iban)
            ->where('currency', $ctx->currency)
            ->where('bank_country', $ctx->bankCountry)
            ->first();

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
                return DB::transaction(function () use ($account, $remote): BeneficiaryAccount {
                    $account->ifx_account_id = $remote['id'];
                    $account->status         = SyncStatusEnum::SYNCED->value;
                    $account->save();

                    return $account;
                });
            }

            return $this->createNewAccountAndSync($beneficiary, $ctx, $account);
        } catch (\Throwable $e) {
            DB::transaction(function () use ($account, $e): void {
                $account->status = SyncStatusEnum::SYNC_FAILED->value;
                $account->save();

                Log::error('Failed to sync beneficiary account to Ibanq', [
                    'beneficiary_account_id' => $account->id,
                    'error'                  => $e->getMessage(),
                ]);
            });

            throw $e;
        }
    }

    private function createNewAccountAndSync(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx,
        ?BeneficiaryAccount $existing = null,
    ): BeneficiaryAccount {
        return DB::transaction(function () use ($beneficiary, $ctx, $existing): BeneficiaryAccount {
            $account = $existing ?? new BeneficiaryAccount();

            $account->beneficiary_id = $beneficiary->id;
            $account->iban           = $ctx->iban;
            $account->currency       = $ctx->currency;
            $account->swift_bic      = $ctx->swiftBic;
            $account->bank_country   = $ctx->bankCountry;
            $account->status         = SyncStatusEnum::LOCAL_ONLY->value;
            $account->save();

            try {
                $dto = new CreateBeneficiaryAccountRequestDTO(
                    currency: $ctx->currency,
                    accountHolder: $ctx->payeeName,
                    nickname: $ctx->payeeName,
                    defaultReference: $ctx->reference,
                    iban: $ctx->iban,
                    swiftBic: $ctx->swiftBic,
                );

                $ibanqAccountId = $this->ibanq->addBeneficiaryAccount(
                    $beneficiary->ifx_beneficiary_id,
                    $dto
                );

                $account->ifx_account_id = $ibanqAccountId;
                $account->status         = SyncStatusEnum::SYNCED->value;
                $account->save();

                return $account;
            } catch (\Throwable $e) {
                $account->status = SyncStatusEnum::SYNC_FAILED->value;
                $account->save();

                Log::error('Failed to create beneficiary account in Ibanq', [
                    'beneficiary_id'         => $beneficiary->id,
                    'beneficiary_account_id' => $account->id,
                    'error'                  => $e->getMessage(),
                ]);

                throw $e;
            }
        });
    }

    private function findAccountInIbanq(Beneficiary $beneficiary, PreparedPaymentContext $ctx): ?array
    {
        $filters  = new ListBeneficiariesAccountsRequestDTO();
        $response = $this->ibanq->listBeneficiaryAccounts($beneficiary->ifx_beneficiary_id, $filters);

        $items = $response['data'] ?? $response ?? [];

        $item = collect($items)->first(function (array $acc) use ($ctx) {
            return ($acc['iban'] ?? null) === $ctx->iban
                && ($acc['currency'] ?? null) === $ctx->currency;
        });

        return $item ?: null;
    }

    // -------------------------------------------------
    // Валидации и создание платежа
    // -------------------------------------------------

    private function validateBeforePayment(
        Payment $payment,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): void {
        if ($account->status !== SyncStatusEnum::SYNCED->value || empty($account->ifx_account_id)) {
            throw new RuntimeException('Beneficiary account is not synced with Ibanq');
        }

        if ($payment->status !== PaymentStatusEnum::PREPARING->value) {
            throw new RuntimeException('Payment is in invalid status for sending');
        }

        if ($ctx->amountMinor <= 0) {
            throw new RuntimeException('Payment amount must be positive');
        }

        // сюда можно добавить лимиты/санкции/разрешённые страны и т.п.
    }

    private function createRemotePayment(
        Payment $payment,
        MagmaPaymentRequest $magma,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): void {
        // amount в нормальном виде (если у тебя amount уже в "целой" валюте — просто используй его)
        $amount = $ctx->amountMinor / 100;

        $requestDto = new CreatePaymentRequestDTO(
            beneficiaryAccountId: $account->ifx_account_id,
            amount: $amount,
            currency: $ctx->currency,
            reference: $ctx->reference,
            sendOn: $payment->send_on?->toDateString(),
            arriveBy: $payment->arrive_by?->toDateString(),
            paymentMethod: $payment->payment_method,
            purposeCode: $payment->purpose_code,
            invoiceNumber: $payment->invoice_number,
            invoiceDate: $payment->invoice_date?->toDateString(),
            charityNumber: $payment->charity_number,
        );

        try {
            $ifxPaymentId = $this->ibanq->createPayment($requestDto);

            $payment->ifx_payment_id = $ifxPaymentId;
            $payment->status         = PaymentStatusEnum::CREATED_ON_IFX->value;
            $payment->save();

            $magma->status = 'completed';
            $magma->save();
        } catch (\Throwable $e) {
            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->error_code = $e->getMessage();
            $payment->save();

            $magma->status = 'failed';
            $magma->save();

            Log::error('Failed to create payment in Ibanq', [
                'payment_id' => $payment->id,
                'error'      => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
