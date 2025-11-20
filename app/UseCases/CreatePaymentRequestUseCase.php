<?php

declare(strict_types=1);

namespace App\UseCases;

use App\Models\Payment;
use Illuminate\Support\Carbon;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\Models\MagmaPaymentRequest;
use App\DTOs\Payment\ClientPaymentRequestData;

final class CreatePaymentRequestUseCase
{
    public function execute(ClientPaymentRequestData $dto): Payment
    {
        return DB::transaction(function () use ($dto): Payment {
            // 1. Идемпотентно создаём/обновляем MagmaPaymentRequest
            $magma = MagmaPaymentRequest::query()->where('external_key', $dto->key)->first();

            if ($magma === null) {
                $magma = new MagmaPaymentRequest();
                $magma->external_key = $dto->key;
                $magma->status = PaymentStatusEnum::NEW->value; // первый раз увидели этот платёж
            }

            $this->fillMagmaPaymentRequest($magma, $dto);
            $magma->save();

            // 2. Идемпотентность: если payment уже есть – возвращаем его
            $payment = $magma->payment;

            if ($payment !== null) {
                return $payment;
            }

            // 3. Создаём новый Payment в статусе NEW
            $payment = new Payment();
            $payment->magma_payment_request_id = $magma->id;
            $payment->amount = $this->toMinorUnits($dto->amount);
            $payment->currency = $dto->currency;
            $payment->reference = $dto->reference;
            $payment->full_reference = $dto->full_reference;
            $payment->status = PaymentStatusEnum::NEW->value;
            $payment->save();

            // 4. Здесь позже можно задиспатчить фоновые задачи (PreparePaymentTask и т.п.)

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
        $magma->full_reference = $dto->full_reference;
        $magma->reference = $dto->reference;
        $magma->external_beneficiary_id = $dto->beneficiary_id;
        $magma->external_beneficiary_account_id = $dto->beneficiary_account_id;
        $magma->is_own_funds_transfer = $dto->is_own_funds_transfer;
        $magma->is_advance_transaction = $dto->is_advance_transaction;
        $magma->customer_id = $dto->customer_id;
        $magma->business_profile_id = $dto->business_profile_id;

        $magma->valued_at = $this->parseDateTime($dto->valued_at);
        $magma->created_at_magma = $this->parseDateTime($dto->created_at);
        $magma->completed_at_magma = $this->parseDateTime($dto->completed_at);

        // Денормализованные данные по PAYEE (бенефициар)
        if ($dto->payee !== null) {
            $magma->payee_name = $dto->payee->name;
            $magma->payee_iban = $dto->payee->iban;
            $magma->payee_bank_name = $dto->payee->bank_name;
            $magma->payee_bank_country = $dto->payee->bank_country;
            $magma->payee_swift_code = $dto->payee->swift_code;
            $magma->payee_profile_type = $dto->payee->profile_type;

            if ($dto->payee->address !== null) {
                $magma->payee_address_country = $dto->payee->address->country;
                $magma->payee_address_city = $dto->payee->address->city;
                $magma->payee_address_post_code = $dto->payee->address->post_code;
                $magma->payee_address_line1 = $dto->payee->address->address_line1;
                $magma->payee_address_line2 = $dto->payee->address->address_line2;
            }
        }

        // Денормализованные данные по PAYER
        if ($dto->payer !== null) {
            $magma->payer_name = $dto->payer->name;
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
        // Минимальная версия: умножаем на 100.
        return (int) round($amount * 100);
    }

    /**
     * Безопасный парсинг datetime-строк из Magma.
     */
    private function parseDateTime(?string $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
