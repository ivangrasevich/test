<?php
declare(strict_types=1);

namespace App\Http\Requests\Payment;

use App\Rules\Auth\HasVerifyEmailRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // или логика авторизации
    }

    public function rules(): array
    {
        return [
            'key'       => ['required', 'string'],
            'type'      => ['required', 'string'],
            'bank'      => ['required', 'string'], // потом сверишь с BankEnum
            'amount'    => ['required', 'numeric', 'gt:0'],
            'currency'  => ['required', 'string', 'size:3'],
            'wallet_id' => ['required', 'string'],

            // payer.*
            'payer.name'                   => ['required', 'string'],
            'payer.business_profile_id'    => ['nullable', 'string'],
            // + все нужные поля

            // payee.*
            'payee.name'                   => ['required', 'string'],
            'payee.profile_type'           => ['required', 'string'], // individual/business
            'payee.account_holder'         => ['required', 'string'],
            'payee.iban'                   => ['required', 'string'],
            'payee.account_currency'       => ['required', 'string', 'size:3'],
            'payee.country_iso2'           => ['required', 'string', 'size:2'],
            'payee.city'                   => ['required', 'string'],
            'payee.address_line_1'         => ['required', 'string'],
            'payee.postcode'               => ['nullable', 'string'],

            'payee.bank.name'              => ['required', 'string'],
            'payee.bank.country_iso2'      => ['required', 'string', 'size:2'],
            'payee.bank.city'              => ['nullable', 'string'],
            'payee.bank.address_line_1'    => ['nullable', 'string'],
            'payee.bank.postcode'          => ['nullable', 'string'],
            'payee.bank.swift_code'        => ['required', 'string'],

            'payment_execution_type'       => ['nullable', 'string'],
            'payment_channel_type'         => ['nullable', 'string'],
            'is_own_funds_transfer'        => ['boolean'],
            'is_advance_transaction'       => ['boolean'],
            'reference'                    => ['nullable', 'string'],
        ];
    }
}
