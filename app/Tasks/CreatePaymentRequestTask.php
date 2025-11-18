<?php
declare(strict_types=1);

namespace App\Tasks;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use App\DTOs\Payment\ClientPaymentRequestData;

class CreatePaymentRequestTask
{
    public function run(ClientPaymentRequestData $dto): Payment
    {
        $payer = $dto->payer;
        $payee = $dto->payee;
        $payeeBank = $payee['bank'] ?? [];

        // Адреса кладём в json
        $payerAddress = $payer['address'] ?? null;
        $payeeAddress = [
            'city'          => $payee['city'] ?? null,
            'country'       => $payee['country_iso2'] ?? null,
            'address_line1' => $payee['address_line_1'] ?? null,
            'postcode'      => $payee['postcode'] ?? null,
        ];

        return Payment::create([
            // --- Идентификаторы и статусы в Magma/нашем API ---
            'external_key'    => $dto->key,
            'external_type'   => $dto->type,
            'external_status' => null, // если захочешь, можешь добавить в DTO

            // --- Основные параметры платежа ---
            // amount: в БД bigInteger — пока пишем как есть (если нужно в центах — тут конвертнёшь)
            'amount'                 => (int) round($dto->amount),
            'currency'               => $dto->currency,
            'magma_wallet_id'        => $dto->wallet_id,
            'payment_execution_type' => $dto->payment_execution_type,
            'payment_channel_type'   => $dto->payment_channel_type,
            'vendor'                 => null,           // сейчас нет в DTO
            'transport_type'         => null,           // сейчас нет в DTO

            // reference: из DTO reference, full_reference пока такой же
            'full_reference' => $dto->reference,
            'reference'      => $dto->reference,

            'created_at_external'   => null,
            'completed_at_external' => null,
            'valued_at'             => null,

            // --- PAYER ---
            'payer_name'                 => $payer['name'] ?? null,
            'payer_profile_type'         => $payer['profile_type'] ?? null,
            'payer_iban'                 => $payer['iban'] ?? null,
            'payer_bank_name'            => $payer['bank']['name'] ?? null,
            'payer_bank_country'         => $payer['bank']['country_iso2'] ?? null,
            'payer_wallet_id'            => $payer['wallet_id'] ?? null,
            'payer_business_profile_id'  => $payer['business_profile_id'] ?? null,
            'payer_address_json'         => $payerAddress,

            // --- PAYEE ---
            'payee_name'           => $payee['name'] ?? null,
            'payee_profile_type'   => $payee['profile_type'] ?? null,
            'payee_iban'           => $payee['iban'] ?? null,
            'payee_account_number' => $payee['account_number'] ?? null,
            'payee_account_holder' => $payee['account_holder'] ?? null,
            'payee_bank_name'      => $payeeBank['name'] ?? null,
            'payee_bank_country'   => $payeeBank['country_iso2'] ?? null,
            'payee_swift_code'     => $payeeBank['swift_code'] ?? null,
            'payee_address_json'   => $payeeAddress,

            // --- Бизнес-контекст (пока ничего не приходит — оставляем пустым) ---
            'customer_id'        => null,
            'company_name'       => null,
            'business_profile_id'=> $payer['business_profile_id'] ?? null,
            'profile_type'       => $payee['profile_type'] ?? null,
            'market_id'          => null,
            'market_name'        => null,
            'bank_institution_name' => $dto->bank, // твой BankEnum → в этот столбец

            // --- Поля интеграции с ibanq (пока пустые) ---
            'ibanq_wallet_id'              => null,
            'ibanq_beneficiary_id'         => null,
            'ibanq_beneficiary_account_id' => null,
            'ibanq_payment_id'             => null,

            // Внутренний статус процесса
            'status'        => PaymentStatusEnum::NEW->value,
            'error_message' => null,
        ]);
    }
}
