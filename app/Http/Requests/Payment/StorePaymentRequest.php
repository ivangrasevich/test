<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.transaction_id' => ['required', 'string', 'max:64'],
            'data.unique_reference' => ['required', 'string', 'max:16'],
            'data.amount' => ['required', 'numeric'],
            'data.currency' => ['required', 'string', 'max:32'],
            'data.provider' => ['required', 'string', 'in:ibanq,fcb'],

            'data.full_reference' => ['required', 'string', 'max:1024'],
            'data.payment_purpose_code' => ['nullable', 'string'],
            'data.payment_purpose_description' => ['nullable', 'string', 'max:200'],
            'data.created_at' => ['nullable', 'date'],

            'data.beneficiary_account_id' => ['nullable', 'string', 'max:90'],
            'data.beneficiary_id' => ['nullable', 'string', 'max:90'],

            'data.payer' => ['required', 'array'],
            'data.payer.iban' => ['required', 'string', 'max:34'],
            'data.payer.name' => ['required', 'string', 'max:255'],
            'data.payer.bank_name' => ['nullable', 'string', 'max:255'],
            'data.payer.sort_code' => ['nullable', 'string', 'max:64'],
            'data.payer.wallet_id' => ['nullable', 'string', 'max:90'],
            'data.payer.swift_code' => ['nullable', 'string', 'max:64'],
            'data.payer.bank_country' => ['required', 'string', 'max:10'],
            'data.payer.profile_type' => ['required', 'string', 'max:64'],
            'data.payer.business_profile_id' => ['required', 'string', 'max:34'],
            'data.payer.registration_number' => ['nullable', 'string', 'max:128'],
            'data.payer.country_of_incorporation' => ['nullable', 'string', 'max:10'],

            'data.payer.address' => ['required', 'array'],
            'data.payer.address.city' => ['required', 'string', 'max:25'],
            'data.payer.address.country' => ['required', 'string', 'max:2'],
            'data.payer.address.post_code' => ['required', 'string', 'max:10'],
            'data.payer.address.address_line1' => ['required', 'string', 'max:255'],
            'data.payer.address.address_line2' => ['nullable', 'string', 'max:255'],

            'data.payee' => ['required', 'array'],
            'data.payee.inn' => ['nullable', 'string', 'max:32'],
            'data.payee.iban' => ['nullable', 'string', 'max:34', 'required_without:data.payee.account_number', 'regex:/^[A-Z]{2}\d{2}[A-Za-z0-9]{1,30}$/', ],
            'data.payee.account_number' => [
                'nullable',
                'string',
                'max:255',
                'required_without:data.payee.iban',
            ],

            'data.payee.name' => ['required', 'string', 'max:255', ],

            'data.payee.address' => ['required', 'array'],
            'data.payee.address.city' => ['required', 'string', 'max:128'],
            'data.payee.address.country' => ['required', 'string', 'max:10'],
            'data.payee.address.post_code' => ['required', 'string', 'max:64'],
            'data.payee.address.address_line1' => ['required', 'string', 'max:255'],
            'data.payee.address.address_line2' => ['nullable', 'string', 'max:255'],

            'data.payee.code_vo' => ['nullable', 'string', 'max:64'],
            'data.payee.bank_name' => ['nullable', 'string', 'max:255'],
            'data.payee.sort_code' => ['nullable', 'string', 'max:64'],
            'data.payee.wallet_id' => ['nullable', 'string', 'max:90'],
            'data.payee.swift_code' => ['nullable', 'string', 'max:64'],
            'data.payee.second_name' => ['nullable', 'string', 'max:255'],
            'data.payee.bank_country' => ['nullable', 'string', 'max:10'],
            'data.payee.profile_type' => ['required', 'string', 'max:64'],
            'data.payee.account_holder' => ['required', 'string', 'max:255'],
            'data.payee.beneficiary_id' => ['required', 'string', 'max:90'],
            'data.payee.account_holder_2' => ['nullable', 'string', 'max:255'],
            'data.payee.business_profile_id' => ['nullable', 'string', 'max:90'],
            'data.payee.registration_number' => ['nullable', 'string', 'max:128'],
            'data.payee.correspondent_bank_name' => ['nullable', 'string', 'max:255'],
            'data.payee.correspondent_bank_swift' => ['nullable', 'string', 'max:64'],
            'data.payee.country_of_incorporation' => ['nullable', 'string', 'max:10'],
            'data.payee.correspondent_bank_account' => ['nullable', 'string', 'max:255'],

            'data.beneficiary_registry_data' => ['nullable', 'array'],
            'data.beneficiary_registry_data._id' => ['required', 'string', 'max:128'],
            'data.beneficiary_registry_data.type' => ['nullable', 'string', 'max:64'],
            'data.beneficiary_registry_data.country' => ['nullable', 'string', 'max:128'],
            'data.beneficiary_registry_data.canonical_name' => ['nullable', 'string', 'max:255'],
            'data.beneficiary_registry_data.company_name' => ['nullable', 'string', 'max:255'],
            'data.beneficiary_registry_data.registration_number' => ['nullable', 'string', 'max:128'],
            'data.beneficiary_registry_data.inn' => ['nullable', 'string', 'max:32'],
            'data.beneficiary_registry_data.country_of_incorporation' => ['nullable', 'string', 'max:10'],
            'data.beneficiary_registry_data.created_at' => ['nullable', 'date'],
            'data.beneficiary_registry_data.updated_at' => ['nullable', 'date'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->all();

        throw new HttpResponseException(
            response()->json([
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 422)
        );
    }

    public function messages(): array
    {
        return [
            'data.*.iban.regex' => 'Invalid IBAN format. IBAN must start with 2 uppercase letters, followed by 2 digits and then 1 to 30 letters or digits. Example: GB82WEST12345698765432.',
            'data.payee.iban.required_without' => 'Either IBAN or Account Number must be provided for the payee.',
            'data.payee.account_number.required_without' => 'Either Account Number or IBAN must be provided for the payee.',
            'data.payee.iban.string' => 'IBAN must be a valid string.',
            'data.payee.account_number.string' => 'Account Number must be a valid string.',
        ];
    }
}
