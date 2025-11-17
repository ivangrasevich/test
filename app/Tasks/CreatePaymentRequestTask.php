<?php
declare(strict_types=1);

namespace App\Tasks;

use App\DTOs\ClientPaymentRequestData;
use App\Enums\BankEnum;
use App\Enums\PaymentStatusEnum;

class CreatePaymentRequestTask
{
    public function run(ClientPaymentRequestData $dto): PaymentRequest
    {
        return PaymentRequest::create([
            'external_key' => $dto->key,
            'type'         => $dto->type,
            'bank'         => BankEnum::from($dto->bank),
            'amount'       => $dto->amount,
            'currency'     => $dto->currency,
            'wallet_id'    => $dto->wallet_id,

            'payer_name'                => $dto->payer['name'],
            'payer_business_profile_id' => $dto->payer['business_profile_id'],
            // и т.д.

            'payee_name'             => $dto->payee['name'] ,
            'payee_profile_type'     => $dto->payee['profile_type'] ,
            'payee_account_holder'   => $dto->payee['account_holder'] ,
            'payee_iban'             => $dto->payee['iban'] ,
            'payee_account_currency' => $dto->payee['account_currency'] ,
            'payee_country_iso2'     => $dto->payee['country_iso2'] ,
            'payee_city'             => $dto->payee['city'] ,
            'payee_address_line_1'   => $dto->payee['address_line_1'] ,
            'payee_postcode'         => $dto->payee['postcode'] ,

            'payee_bank_name'           => $dto->payee['bank']['name'] ,
            'payee_bank_country_iso2'   => $dto->payee['bank']['country_iso2'] ,
            'payee_bank_city'           => $dto->payee['bank']['city'] ,
            'payee_bank_address_line_1' => $dto->payee['bank']['address_line_1'] ,
            'payee_bank_postcode'       => $dto->payee['bank']['postcode'] ,
            'payee_bank_swift_code'     => $dto->payee['bank']['swift_code'] ,

            'payment_execution_type'  => $dto->payment_execution_type,
            'payment_channel_type'    => $dto->payment_channel_type,
            'is_own_funds_transfer'   => $dto->is_own_funds_transfer,
            'is_advance_transaction'  => $dto->is_advance_transaction,
            'reference'               => $dto->reference,

            'status'                  => PaymentStatusEnum::NEW->value,
        ]);
    }
}
