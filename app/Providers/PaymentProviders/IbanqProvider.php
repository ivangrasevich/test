<?php

declare(strict_types=1);

namespace App\Providers\PaymentProviders;

use RuntimeException;
use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\DTOs\Payment\RemoteAccountData;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\RemoteBeneficiaryData;
use App\DTOs\Payment\PreparedPaymentContext;
use App\Exceptions\IbanqBeneficiaryDeletedException;
use App\Exceptions\BeneficiaryNoLongerExistsException;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\Requests\PurposeOfPaymentDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateThirdPartyPaymentRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;

final readonly class IbanqProvider implements PaymentProviderInterface
{
    public function __construct(
        private IbanqHttpRepositoryInterface $ibanq,
    ) {}

    public function getProvider(): BankEnum
    {
        return BankEnum::IBANQ;
    }

    public function getFailureStatus(): PaymentStatusEnum
    {
        return PaymentStatusEnum::FAILED;
    }

    public function searchBeneficiary(PreparedPaymentContext $ctx): ?RemoteBeneficiaryData
    {
        $response = $this->ibanq->listBeneficiaries($ctx->uniqueReference);

        foreach ($response->data ?? [] as $item) {
            $id = $item->id ?? null;
            if ($id === null) {
                continue;
            }

            if (($item->uniqueReference ?? null) === $ctx->uniqueReference) {
                return new RemoteBeneficiaryData($id);
            }

            $type = $ctx->profileType;

            if ($type === 'corporate') {
                if (trim(($item->name ?? '')) === trim((string) $ctx->payeeName)) {
                    return new RemoteBeneficiaryData($id);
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
                        return new RemoteBeneficiaryData($id);
                    }
                }
            }
        }

        return null;
    }

    public function createBeneficiary(PreparedPaymentContext $ctx): string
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
            firstNames: $ctx->payeeFirstName,
            lastName: $ctx->payeeLastName,
            name: $ctx->payeeName,
            customerReference: $ctx->payeeCountry,
            uniqueReference: $ctx->uniqueReference,
        );

        return $this->ibanq->createBeneficiary($request);
    }

    /**
     * @throws BeneficiaryNoLongerExistsException when IBANQ reports the beneficiary was deleted (HTTP 410).
     */
    public function searchBeneficiaryAccount(
        ?string $externalBeneficiaryId,
        PreparedPaymentContext $ctx,
    ): ?RemoteAccountData {
        if ($externalBeneficiaryId === null) {
            return null;
        }

        try {
            $response = $this->ibanq->listBeneficiaryAccounts($externalBeneficiaryId);
        } catch (IbanqBeneficiaryDeletedException $e) {
            // Convert the IBANQ-specific exception into a domain exception so that
            // the UseCase does not need to know about IBANQ internals.
            throw new BeneficiaryNoLongerExistsException($e->getMessage(), 0, $e);
        }

        foreach ($response->data ?? [] as $item) {
            $sameCurrency = ($item->currency ?? null) === $ctx->currency;

            if (!empty($ctx->iban)) {
                if ($sameCurrency && ($item->iban ?? null) === $ctx->iban) {
                    return new RemoteAccountData((string) $item->id);
                }
            } elseif (!empty($ctx->accountNumber)) {
                if ($sameCurrency && ($item->accountNumber ?? null) === $ctx->accountNumber) {
                    return new RemoteAccountData((string) $item->id);
                }
            }
        }

        return null;
    }

    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): string {
        $beneficiaryId = $beneficiary->beneficiary_id;
        if ($beneficiaryId === null) {
            throw new RuntimeException('Beneficiary is not synced with Ibanq');
        }

        $dto = new CreateBeneficiaryAccountRequestDTO(
            currency: $account->currency,
            accountHolder: $account->account_holder,
            nickname: $account->nickname,
            defaultReference: $account->default_reference,
            accountNumber: $account->account_number,
            iban: $account->iban,
            swiftBic: $account->swift_bic,
        );

        return $this->ibanq->addBeneficiaryAccount($beneficiaryId, $dto);
    }

    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        $account = $payment->beneficiaryAccount;
        if ($account === null || $account->account_id === null) {
            throw new RuntimeException('Beneficiary account is not attached to payment.');
        }
        $beneficiaryCountry = $account->bank_country;

        if ($beneficiaryCountry
            && in_array($beneficiaryCountry, config('payments.countries_requiring_payment_reason', []), true)
            && empty($payment->payment_reason)
        ) {
            throw new BusinessException('Payment reason is required for payments to ' . $beneficiaryCountry);
        }

        $amountForIfx = $payment->amount / 100;
        $purposeOfPayment = null;

        if (!empty($payment->payment_reason)) {
            $purposeOfPayment = new PurposeOfPaymentDTO(
                purposeCode: $payment->payment_reason
            );
        }

        $dto = new CreateThirdPartyPaymentRequestDTO(
            beneficiaryAccountId: $account->account_id,
            amount: $amountForIfx,
            currency: $payment->currency,
            reference: $payment->full_reference,
            purposeOfPayment: $purposeOfPayment,
            ultimateDebtorName: $magma->payer_name,
            ultimateDebtorStreetName: $magma->payer_address_street,
            ultimateDebtorCity: $magma->payer_address_city,
            ultimateDebtorCountry: $magma->payer_address_country,
            ultimateDebtorPostCode: $magma->payer_address_post_code,
            ultimateDebtorIdentificationNumber: $magma->payer_iban,
        );

        return $this->ibanq->createThirdPartyPayment($dto);
    }

    public function getPaymentStatus(string $externalPaymentId): string
    {
        $ibanqPayment = $this->ibanq->viewPayment($externalPaymentId);

        return $ibanqPayment->status;
    }

    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string
    {
        $bankStatus = strtolower($bankStatus);

        return match ($bankStatus) {
            'completed', 'executed', 'approved', 'sent' => PaymentStatusEnum::COMPLETED->value,
            'failed', 'rejected' => PaymentStatusEnum::FAILED->value,
            'cancelled' => PaymentStatusEnum::CANCELLED->value,
            default => $currentLocalStatus,
        };
    }

    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void
    {
        $this->ibanq->updateBeneficiary($externalBeneficiaryId, $payload);
    }

    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload,
    ): void {
        $this->ibanq->updateBeneficiaryAccount($externalBeneficiaryId, $externalAccountId, $payload);
    }
}
