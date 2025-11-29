<?php
declare(strict_types=1);

namespace App\UseCases\Payments;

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
                ->where('external_key', $dto->key)
                ->exists();

            if ($exists) {
                throw new BusinessException('Payment with this external_key already exists');
            }

            $magma = new MagmaPaymentRequest();
            $magma->external_key = $dto->key;
            $magma->status = PaymentStatusEnum::NEW->value;
            $this->fillMagmaPaymentRequest($magma, $dto);
            $magma->save();

            $payment = new Payment();
            $payment->magma_payment_request_id = $magma->id;
            $payment->amount = $this->toMinorUnits($dto->amount);
            $payment->currency = $dto->currency;
            $payment->type = $dto->type;
            $payment->reference = $dto->reference;
            $payment->reference_2 = $dto->reference_2;
            $payment->status = PaymentStatusEnum::NEW->value;
            $payment->save();

            PreparePaymentJob::dispatch($payment->id);

            return $payment;
        });
    }

    /**
     * Заполняет/обновляет модель MagmaPaymentRequest из DTO.
     */
    private function fillMagmaPaymentRequest(MagmaPaymentRequest $magma, ClientPaymentRequestData $dto): void
    {
        // Основные поля
        $magma->external_type = $dto->type;
        $magma->external_status = $dto->status;
        $magma->amount = $this->toMinorUnits($dto->amount);
        $magma->currency = $dto->currency;
        $magma->wallet_id = $dto->wallet_id;
        $magma->payment_execution_type = $dto->payment_execution_type;
        $magma->payment_channel_type = $dto->payment_channel_type;
        $magma->vendor = $dto->vendor;
        $magma->company_name = $dto->company_name;
        $magma->reference = $dto->reference;
        $magma->reference_2 = $dto->reference_2;

        // Внешние идентификаторы
        $magma->external_beneficiary_id = $dto->beneficiary_id;
        $magma->external_beneficiary_account_id = $dto->beneficiary_account_id;

        // Флаги
        $magma->is_own_funds_transfer = $dto->is_own_funds_transfer;
        $magma->is_advance_transaction = $dto->is_advance_transaction;

        // Клиент / бизнес-профиль
        $magma->customer_id = $dto->customer_id;
        $magma->business_profile_id = $dto->business_profile_id;

        // Даты Magma
        $magma->valued_at = $this->parseDateTime($dto->valued_at);
        $magma->created_at_magma = $this->parseDateTime($dto->created_at);
        $magma->completed_at_magma = $this->parseDateTime($dto->completed_at);

        // --- PAYEE (бенефициар) ---
        if ($dto->payee !== null) {
            $magma->payee_name = $dto->payee->name;
            $magma->payee_firstName = $dto->payee->fistName;
            $magma->payee_lastName = $dto->payee->lastName;
            $magma->payee_iban = $dto->payee->iban;
            $magma->payee_bank_name = $dto->payee->bank_name;
            $magma->payee_bank_country = $dto->payee->bank_country;
            $magma->payee_swift_code = $dto->payee->swift_code;
            $magma->payee_profile_type = $dto->payee->profile_type;
            $magma->payee_account_holder = $dto->payee->account_holder;
            $magma->payee_account_number = $dto->payee->account_number;

            if ($dto->payee->address !== null) {
                $magma->payee_address_country = $dto->payee->address->country;
                $magma->payee_address_city = $dto->payee->address->city;
                $magma->payee_address_post_code = $dto->payee->address->post_code;
                $magma->payee_address_line1 = $dto->payee->address->address_line1;
                $magma->payee_address_line2 = $dto->payee->address->address_line2;
            }
        }

        // --- PAYER ---
        if ($dto->payer !== null) {
            $magma->payer_name = $dto->payer->name;
            $magma->payee_firstName = $dto->payer->firstName;
            $magma->payee_lastName = $dto->payer->lastName;
            $magma->payer_iban = $dto->payer->iban;
            $magma->payer_bank_name = $dto->payer->bank_name;
            $magma->payer_bank_country = $dto->payer->bank_country;
            $magma->payer_wallet_id = $dto->payer->wallet_id;
            $magma->payer_profile_type = $dto->payer->profile_type;

            if ($dto->payer->address !== null) {
                $magma->payer_address_country = $dto->payer->address->country;
                $magma->payer_address_city = $dto->payer->address->city;
                $magma->payer_address_post_code = $dto->payer->address->post_code;
                $magma->payer_address_line1 = $dto->payer->address->address_line1;
                $magma->payer_address_line2 = $dto->payer->address->address_line2;
            }
        }
    }

    /**
     * Конвертация суммы в минимальные единицы (для BIGINT в БД).
     */
    private function toMinorUnits(float $amount): int
    {
        return (int) round($amount * 100);
    }

    /**
     * Безопасный парсинг datetime-строк из Magma.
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
}
