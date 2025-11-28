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
            'data.key'      => ['required', 'string', 'max:64'],
            'data.type'     => ['required', 'string', 'max:32'],
            'data.amount'   => ['required', 'numeric'],
            'data.currency' => ['required', 'string', 'max:32'],
            'data.vendor'   => ['required', 'string', 'max:32'],
            'data.status'   => ['required', 'string', 'max:32'],
            'data.wallet_id'=> ['required', 'string', 'max:64'],

            'data.payment_execution_type' => ['nullable', 'string', 'max:32'],
            'data.payment_channel_type'   => ['nullable', 'string', 'max:32'],

            'data.beneficiary_id'         => ['nullable', 'string', 'max:90'],
            'data.beneficiary_account_id' => ['nullable', 'string', 'max:90'],

            // Флаги из Magma
            'data.is_own_funds_transfer'  => ['required', 'boolean'],
            'data.is_advance_transaction' => ['required', 'boolean'],

            // Референсы и даты
            'data.reference'   => ['nullable', 'string', 'max:255'],
            'data.reference_2' => ['nullable', 'string', 'max:255'],
            // full_reference нам в БД не нужен, но можно принять и проигнорировать при сохранении
            'data.full_reference' => ['nullable', 'string', 'max:255'],

            'data.company_name'    => ['nullable', 'string', 'max:255'],
            'data.valued_at'       => ['nullable', 'date'],
            'data.created_at'      => ['nullable', 'date'],
            'data.completed_at'    => ['nullable', 'date'],

            'data.customer_id'         => ['nullable', 'integer'],
            'data.business_profile_id' => ['nullable', 'string', 'max:90'],

            // --- PAYER ---
            'data.payer'                  => ['required', 'array'],
            'data.payer.name'             => ['required', 'string', 'max:255'],

            // В разных примерах есть либо profile_type, либо type
            'data.payer.profile_type'     => ['nullable', 'string', 'max:64'],
            'data.payer.type'             => ['nullable', 'string', 'max:64'],

            'data.payer.iban'             => ['nullable', 'string', 'max:34'],
            'data.payer.wallet_id'        => ['nullable', 'string', 'max:90'],
            'data.payer.business_profile_id' => ['nullable', 'string', 'max:90'],

            'data.payer.bank_name'            => ['nullable', 'string', 'max:255'],
            'data.payer.sort_code'            => ['nullable', 'string', 'max:64'],
            'data.payer.swift_code'           => ['nullable', 'string', 'max:64'],
            'data.payer.bank_country'         => ['nullable', 'string', 'max:10'],
            'data.payer.registration_number'  => ['nullable', 'string', 'max:128'],
            'data.payer.country_of_incorporation' => ['nullable', 'string', 'max:10'],

            // payer.address.*
            'data.payer.address'              => ['nullable', 'array'],
            'data.payer.address.city'         => ['nullable', 'string', 'max:128'],
            'data.payer.address.country'      => ['nullable', 'string', 'max:10'],
            'data.payer.address.address_line1'=> ['nullable', 'string', 'max:255'],
            'data.payer.address.address_line2'=> ['nullable', 'string', 'max:255'],
            'data.payer.address.post_code'    => ['nullable', 'string', 'max:64'],

            // --- PAYEE ---
            'data.payee'                 => ['required', 'array'],
            'data.payee.name'            => ['required', 'string', 'max:255'],
            'data.payee.profile_type'    => ['required', 'string', 'max:64'],
            'data.payee.business_profile_id' => ['nullable', 'string', 'max:90'],
            'data.payee.account_holder'  => ['required', 'string', 'max:255'],

            // В одном из примеров payee.iban = null, поэтому делаем nullable
            'data.payee.iban'            => ['nullable', 'string', 'max:128'],
            'data.payee.account_number'  => ['nullable', 'string', 'max:255'],

            'data.payee.beneficiary_id'  => ['nullable', 'string', 'max:90'],

            // payee.address.*
            'data.payee.address'              => ['nullable', 'array'],
            'data.payee.address.city'         => ['nullable', 'string', 'max:128'],
            'data.payee.address.country'      => ['nullable', 'string', 'max:10'],
            'data.payee.address.address_line1'=> ['nullable', 'string', 'max:255'],
            'data.payee.address.address_line2'=> ['nullable', 'string', 'max:255'],
            'data.payee.address.post_code'    => ['nullable', 'string', 'max:64'],

            // payee.bank.*
            'data.payee.bank_name'              => ['nullable', 'string', 'max:255'],
            'data.payee.sort_code'              => ['nullable', 'string', 'max:64'],
            'data.payee.wallet_id'              => ['nullable', 'string', 'max:90'],
            'data.payee.swift_code'             => ['nullable', 'string', 'max:64'],
            'data.payee.bank_country'           => ['nullable', 'string', 'max:10'],
            'data.payee.correspondent_bank_swift'   => ['nullable', 'string', 'max:64'],
            'data.payee.correspondent_bank_name'    => ['nullable', 'string', 'max:255'],
            'data.payee.correspondent_bank_account' => ['nullable', 'string', 'max:255'],
        ];
    }
}
