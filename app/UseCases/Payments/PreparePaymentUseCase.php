<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use RuntimeException;
use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\DTOs\Payment\PreparedPayeeAddress;
use App\DTOs\Payment\PreparedPaymentContext;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesAccountsRequestDTO;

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
            // 1. Собираем контекст
            $ctx = $this->buildContext($payment, $magma);

            // 2. Обеспечиваем Beneficiary
            $beneficiary = $this->ensureBeneficiary($ctx);

            // 3. Обеспечиваем BeneficiaryAccount
            $beneficiaryAccount = $this->ensureBeneficiaryAccount($beneficiary, $ctx);

            // 4. Перевод оплаты на статус ON_REVIEW чтобы дальше решал админ
            $payment->beneficiary_account_id = $beneficiaryAccount->id;
            $payment->status = PaymentStatusEnum::ON_REVIEW->value;
            $payment->save();

        } catch (\Throwable $e) {
            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->save();

            $magma->status = PaymentStatusEnum::FAILED->value;
            $magma->save();

            throw $e;
        }
    }

    // -------------------------------------------------
    // Контекст
    // -------------------------------------------------

    private function buildContext(Payment $payment, MagmaPaymentRequest $magma): PreparedPaymentContext
    {
        $address = new PreparedPayeeAddress(
            addressLine1: $magma->payee_address_line1,
            addressLine2: $magma->payee_address_line2,
            city: $magma->payee_address_city,
            postCode: $magma->payee_address_post_code,
            country: $magma->payee_address_country,
        );

        $uniqueReference = $this->generateUniqueReference($magma);

        return new PreparedPaymentContext(
            paymentId: $payment->id,
            profileType: $magma->payee_profile_type ?? 'individual',
            payeeName: $magma->payee_name,
            payeeFirstName: $magma->payee_firstName,
            payeeLastName: $magma->payee_lastName,
            payeeCountry: $magma->payee_address_country,
            payeeRegistrationNumber: null,
            payeeEmail: null,
            payeePhone: null,
            iban: $magma->payee_iban ?? '',
            swiftBic: $magma->payee_swift_code,
            bankCountry: $magma->payee_bank_country,
            currency: $payment->currency,
            amountMinor: $payment->amount,
            reference: substr($magma->reference, 0, 35),
            reference_2: $magma->reference_2,
            sendOn: $payment->send_on?->toDateString(),
            uniqueReference: $uniqueReference,
            address: $address,
            isOwnFundsTransfer: $magma->is_own_funds_transfer,
            isAdvanceTransaction: $magma->is_advance_transaction,
            accountNumber: $magma->payee_account_number,
            bankName: $magma->payee_bank_name,
        );
    }

    private function generateUniqueReference(MagmaPaymentRequest $magma): string
    {
        $base = sprintf(
            '%s|%s',
            $magma->payee_iban,
            $magma->payee_name,
        );

        return substr(md5($base), 0, 16);
    }

    // -------------------------------------------------
    // Beneficiary
    // -------------------------------------------------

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
                // при желании можно тут обновить unique_reference/email/phone
                return $existing;
            }

            $beneficiary = new Beneficiary();
            $beneficiary->beneficiary_type = $ctx->profileType;
            $beneficiary->provider = BankEnum::IBANQ->value;
            $beneficiary->first_names = $ctx->payeeFirstName;
            $beneficiary->last_name = $ctx->payeeLastName;
            $beneficiary->name = $ctx->payeeName;
            $beneficiary->unique_reference = $ctx->uniqueReference;
            $beneficiary->email = $ctx->payeeEmail;
            $beneficiary->phone = $ctx->payeePhone;
            $beneficiary->ifx_beneficiary_id = $remote['id'];
            $beneficiary->status = SyncStatusEnum::SYNCED->value;
            $beneficiary->save();

            return $beneficiary;
        }

        return $this->createBeneficiaryCompletelyNew($ctx);
    }

    /**
     * Ищем бенефициара в Ibanq по uniqueReference.
     */
    private function searchBeneficiaryInIbanq(PreparedPaymentContext $ctx): ?array
    {
//        $filters = new ListBeneficiariesRequestDTO(
//            uniqueReference: $ctx->uniqueReference,
//            country: $ctx->payeeCountry,
//            type: $ctx->profileType,
//            name: null,
//            workflowStatus: null,
//            canApprove: null,
//            offset: 0,
//            limit: 1,
//        );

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

            $type = $item->type ?? null;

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
            $beneficiary->name = $ctx->payeeName;
            $beneficiary->unique_reference = $ctx->uniqueReference;
            $beneficiary->email = $ctx->payeeEmail;
            $beneficiary->phone = $ctx->payeePhone;
            $beneficiary->status = SyncStatusEnum::LOCAL_ONLY->value;
            $beneficiary->save();

            try {
                $ibanqId = $this->createBeneficiaryInIbanq($ctx);

                $beneficiary->ifx_beneficiary_id = $ibanqId;
                $beneficiary->status = SyncStatusEnum::SYNCED->value;
                $beneficiary->save();

                return $beneficiary;
            } catch (\Throwable $e) {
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
        } catch (\Throwable $e) {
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
            city:        $ctx->address->city,
            postCode:    $ctx->address->postCode,
            country:     $ctx->address->country,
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
        $account = BeneficiaryAccount::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('iban', $ctx->iban)
            ->where('currency', $ctx->currency)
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
                $account->ifx_account_id = $remote['id'];
                $account->status = SyncStatusEnum::SYNCED->value;
                $account->account_holder = $ctx->payeeName;
                $account->nickname = $ctx->payeeName;
                $account->default_reference = $ctx->reference;
                $account->bank_country = $ctx->bankCountry;

                // подтягиваем локальные данные, если они есть
                $account->account_number = $ctx->accountNumber ?? $account->account_number;
                $account->bank_name = $ctx->bankName ?? $account->bank_name;

                $account->save();

                return $account;
            }

            return $this->createNewAccountAndSync($beneficiary, $ctx, $account);
        } catch (\Throwable $e) {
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

            $account->beneficiary_id = $beneficiary->id;
            $account->iban = $ctx->iban;
            $account->currency = $ctx->currency;
            $account->swift_bic = $ctx->swiftBic;
            $account->bank_country = $ctx->bankCountry;

            $account->account_holder = $ctx->payeeName;
            $account->nickname = $ctx->payeeName;
            $account->default_reference = $ctx->reference;
            $account->status = SyncStatusEnum::LOCAL_ONLY->value;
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
            } catch (\Throwable $e) {
                $account->status = SyncStatusEnum::SYNC_FAILED->value;
                $account->save();

                throw $e;
            }
    }

    private function findAccountInIbanq(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): ?array {
        $beneficiaryId = $beneficiary->ifx_beneficiary_id;
        if ($beneficiaryId === null) {
            return null;
        }

        $filters = new ListBeneficiariesAccountsRequestDTO();
        $response = $this->ibanq->listBeneficiaryAccounts($beneficiaryId, $filters);

        $items = [];

        if (isset($response['data']) && is_array($response['data'])) {
            $items = $response['data'];
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            if (($item['iban'] ?? null) === $ctx->iban
                && ($item['currency'] ?? null) === $ctx->currency) {
                return $item;
            }
        }

        return null;
    }

//    // -------------------------------------------------
//    // Валидация (на будущее, если вынесешь createRemotePayment в отдельный UseCase)
//    // -------------------------------------------------
//
//    private function validateBeforePayment(
//        Payment $payment,
//        BeneficiaryAccount $account,
//        PreparedPaymentContext $ctx,
//    ): void {
//        if ($account->status !== SyncStatusEnum::SYNCED->value || empty($account->ifx_account_id)) {
//            throw new RuntimeException('Beneficiary account is not synced with Ibanq');
//        }
//
//        if ($payment->status !== PaymentStatusEnum::PREPARING->value) {
//            throw new RuntimeException('Payment is in invalid status for sending');
//        }
//
//        if ($ctx->amountMinor <= 0) {
//            throw new RuntimeException('Payment amount must be positive');
//        }
//
//        if ($payment->currency !== $account->currency) {
//            throw new RuntimeException('Payment currency does not match beneficiary account currency');
//        }
//    }
}
