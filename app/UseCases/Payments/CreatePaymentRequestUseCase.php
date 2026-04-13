<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Enums\BankEnum;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Jobs\Payments\PreparePaymentJob;
use App\DTOs\Payment\ClientPaymentRequestData;

class CreatePaymentRequestUseCase
{
    public function execute(ClientPaymentRequestData $dto): Payment
    {
        return DB::transaction(function () use ($dto): Payment {
            $exists = MagmaPaymentRequest::query()
                ->where('transaction_id', $dto->transaction_id)
                ->exists();

            if ($exists) {
                throw new BusinessException('Payment with this transaction_id already exists');
            }

            $magma = new MagmaPaymentRequest();
            $magma->transaction_id = $dto->transaction_id;
            $magma->unique_reference = $dto->unique_reference;
            $magma->status = PaymentStatusEnum::NEW->value;
            $magma->origin = $dto->origin;
            $this->fillMagmaPaymentRequest($magma, $dto);
            $magma->save();

            $payment = new Payment();
            $payment->magma_payment_request_id = $magma->id;
            $payment->amount = $this->toMinorUnits($dto->amount);
            $payment->currency = $dto->currency;
            $payment->type = 'payout';
            $payment->provider = $dto->provider;
            $payment->full_reference = $dto->full_reference;
            $payment->payment_reason = $this->buildPaymentReason($dto);
            $payment->status = PaymentStatusEnum::NEW->value;
            $payment->save();

            PreparePaymentJob::dispatch($payment->id);

            return $payment;
        });
    }

    private function buildPaymentReason(ClientPaymentRequestData $dto): ?string
    {
        if ($dto->provider !== BankEnum::FCB->value) {
            return $dto->payment_purpose_code;
        }

        $parts = array_filter(
            [$dto->payment_purpose_code, $dto->payment_purpose_description],
            fn(?string $s) => $s !== null && $s !== '',
        );

        return $parts !== [] ? implode(' ', $parts) : null;
    }

    /**
     * Заполняет/обновляет модель MagmaPaymentRequest из DTO.
     */
    private function fillMagmaPaymentRequest(MagmaPaymentRequest $magma, ClientPaymentRequestData $dto): void
    {
        $magma->amount = $this->toMinorUnits($dto->amount);
        $magma->currency = $dto->currency;
        $magma->full_reference = $dto->full_reference;
        $magma->payment_purpose_description = $dto->payment_purpose_description;
        $magma->payment_purpose_code = $dto->payment_purpose_code;
        $magma->created_at_magma = $this->parseDateTime($dto->created_at);

        $magma->external_beneficiary_account_id = $dto->beneficiary_account_id;
        $magma->external_beneficiary_id = $dto->beneficiary_id;

        $payee = $dto->payee;

        $magma->payee_inn = $payee->inn;
        $magma->payee_iban = $payee->iban;
        $magma->payee_name = $payee->name;

        $payeeAddress = $payee->address;
        $magma->payee_address_city = $payeeAddress->city ?? '';
        $magma->payee_address_country = $payeeAddress->country ?? '';
        $magma->payee_address_post_code = $payeeAddress->post_code ?? '';
        $magma->payee_address_line1 = $payeeAddress->address_line1 ?? '';
        $magma->payee_address_line2 = $payeeAddress->address_line2;

        $magma->payee_code_vo = $payee->code_vo;
        $magma->payee_bank_name = $payee->bank_name;
        $magma->payee_sort_code = $payee->sort_code;
        $magma->payee_wallet_id = $payee->wallet_id;
        $magma->payee_swift_code = $payee->swift_code;
        $magma->payee_second_name = $payee->second_name;
        $magma->payee_bank_country = $payee->bank_country;
        $magma->payee_profile_type = $payee->profile_type;
        $magma->payee_account_holder = $payee->name; //name тк от магмы холдер идет не полный
        $magma->payee_account_number = $payee->account_number;
        $magma->payee_beneficiary_id = $payee->beneficiary_id;
        $magma->payee_account_holder_2 = $payee->account_holder_2;
        $magma->payee_business_profile_id = $payee->business_profile_id;
        $magma->payee_registration_number = $payee->registration_number;
        $magma->payee_correspondent_bank_name = $payee->correspondent_bank_name;
        $magma->payee_correspondent_bank_swift = $payee->correspondent_bank_swift;
        $magma->payee_country_of_incorporation = $payee->country_of_incorporation;
        $magma->payee_correspondent_bank_account = $payee->correspondent_bank_account;

        // --- PAYER ---
        $payer = $dto->payer;

        $magma->payer_iban = $payer->iban;
        $magma->payer_name = $payer->name;
        $magma->payer_bank_name = $payer->bank_name;
        $magma->payer_sort_code = $payer->sort_code;
        $magma->payer_wallet_id = $payer->wallet_id;
        $magma->payer_swift_code = $payer->swift_code;
        $magma->payer_bank_country = $payer->bank_country;
        $magma->payer_profile_type = $payer->profile_type;
        $magma->payer_business_profile_id = $payer->business_profile_id;
        $magma->payer_registration_number = $payer->registration_number;
        $magma->payer_country_of_incorporation = $payer->country_of_incorporation;

        $payerAddress = $payer->address;
        $magma->payer_address_city = $payerAddress->city;
        $magma->payer_address_country = $payerAddress->country;
        $magma->payer_address_post_code = $payerAddress->post_code;
        $magma->payer_address_line1 = $payerAddress->address_line1;
        $magma->payer_address_line2 = $payerAddress->address_line2;
        $magma->payer_address_street = $this->makeStreet($magma->payer_address_line1);

        $registry = $dto->beneficiary_registry_data;

        $magma->beneficiary_registry_id = $registry->_id;
        $magma->beneficiary_registry_type = $registry->type;
        $magma->beneficiary_registry_country = $registry->country;
        $magma->beneficiary_registry_canonical_name = $registry->canonical_name;
        $magma->beneficiary_registry_company_name = $registry->company_name;
        $magma->beneficiary_registry_registration_number = $registry->registration_number;
        $magma->beneficiary_registry_inn = $registry->inn;
        $magma->beneficiary_registry_country_of_incorporation = $registry->country_of_incorporation;

        $magma->beneficiary_registry_created_at = Carbon::parse($registry->created_at);
        $magma->beneficiary_registry_updated_at = Carbon::parse($registry->updated_at);
    }

    /**
     * Конвертация суммы в минимальные единицы (для BIGINT в БД).
     */
    private function toMinorUnits(float $amount): int
    {
        return (int) round($amount * 100);
    }

    /**
     * Безопасный парсинг datetime-строк из Magma (для nullable-полей).
     */
    private function parseDateTime(?string $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function makeStreet(string $addressLine1): string
    {
        $street = trim($addressLine1);

        // remove symbols not allowed
        $street = preg_replace(
            '/[^0-9\p{L} \/\-?:().,\'+!#$%&*=^_`{|}~";<>@\[\]\\\\]/u',
            '',
            $street
        ) ?? $street;

        $street = preg_replace('/\s+/u', ' ', trim($street)) ?? trim($street);

        // if too long: remove comma-separated parts from the end
        while (mb_strlen($street) > 33 && str_contains($street, ',')) {
            $pos = mb_strrpos($street, ',');
            if (!$pos) {
                break;
            }
            $street = trim(mb_substr($street, 0, $pos));
            $street = preg_replace('/\s+/u', ' ', $street) ?? $street;
        }

        // last resort
        if (mb_strlen($street) > 33) {
            $street = mb_substr($street, 0, 33);
        }

        return trim($street);
    }
}
