<?php
declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // --- Основная информация о платеже ---
            'data.key'       => ['required', 'string'],
            'data.type'      => ['required', 'string'],
//            'data.bank'      => ['required', 'string'], // позже сверишь с Enum
            'data.amount'    => ['required', 'numeric'],
            'data.currency'  => ['required', 'string'],
            'data.vendor' => ['required', 'string'],
            'data.status' => ['required', 'string'],
            'data.wallet_id' => ['required', 'string'],

            'data.payment_execution_type' => ['nullable', 'string'],
            'data.beneficiary_id' => ['nullable', 'string'],
            'data.beneficiary_account_id' => ['nullable', 'string'],
            'data.payment_channel_type'   => ['nullable', 'string'],
            'data.is_own_funds_transfer'  => ['boolean'],
            'data.is_advance_transaction' => ['boolean'],
            'data.reference'              => ['nullable', 'string'],
            'data.full_reference'              => ['nullable', 'string'],
            'data.company_name'              => ['nullable', 'string'],
            'data.valued_at'    => ['nullable', 'date'],
            'data.created_at'   => ['nullable', 'date'],
            'data.completed_at' => ['nullable', 'date'],
            'data.customer_id'        => ['nullable', 'integer'],
            'data.business_profile_id'=> ['nullable', 'string', 'max:90'],

            // --- PAYER ---
            'data.payer.name'                 => ['required', 'string'],
            'data.payer.profile_type'         => ['nullable', 'string'],
            'data.payer.iban'                 => ['nullable', 'string'],
            'data.payer.wallet_id'            => ['nullable', 'string'],
            'data.payer.business_profile_id'  => ['nullable', 'string'],
            'data.payee.beneficiary_id' => ['nullable', 'string'],

            // payer.bank.*
            'data.payer.bank_name'            => ['nullable', 'string'],
            'data.payer.sort_code'    => ['nullable', 'string'],
            'data.payer.swift_code'      => ['nullable', 'string'],
            'data.payer.bank_country'            => ['nullable', 'string'],
            'data.payer.registration_number'        => ['nullable', 'string'],
            'data.payer.country_of_incorporation'        => ['nullable', 'string'],

            // payer.address.*
            'data.payer.address.city'         => ['nullable', 'string'],
            'data.payer.address.country' => ['nullable', 'string'],
            'data.payer.address.address_line1' => ['nullable', 'string'],
            'data.payer.address.address_line2' => ['nullable', 'string'],
            'data.payer.address.post_code'     => ['nullable', 'string'],

            // --- PAYEE ---
            'data.payee.name'            => ['required', 'string'],
            'data.payee.profile_type'    => ['required', 'string'],
            'data.payee.business_profile_id'    => ['nullable', 'string'],
            'data.payee.account_holder'  => ['required', 'string'],
            'data.payee.iban'            => ['required', 'string'],
            'data.payee.account_number'  => ['nullable', 'string'],

            // payee.address.*
            'data.payee.address.city'          => ['nullable', 'string'],
            'data.payee.address.country'       => ['nullable', 'string'],
            'data.payee.address.address_line1' => ['nullable', 'string'],
            'data.payee.address.address_line2' => ['nullable', 'string'],
            'data.payee.address.post_code'     => ['nullable', 'string'],

            // payee.bank.*
            'data.payee.bank_name'           => ['nullable', 'string'],
            'data.payee.sort_code'   => ['nullable', 'string'],
            'data.payee.wallet_id'     => ['nullable', 'string'],
            'data.payee.swift_code'           => ['nullable', 'string'],
            'data.payee.bank_country' => ['nullable', 'string'],
            'data.payee.correspondent_bank_swift'       => ['nullable', 'string'],
            'data.payee.correspondent_bank_name'       => ['nullable', 'string'],
            'data.payee.correspondent_bank_account'       => ['nullable', 'string'],
        ];
    }
}
