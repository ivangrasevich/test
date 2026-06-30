<?php

declare(strict_types=1);

namespace App\Http\Requests\Payin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAgentPayinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_id' => ['required', 'string', 'max:255'],
            'external_transaction_id' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:32'],
            'account' => ['required', 'string', 'max:64'],
            'currency' => ['required', 'string', 'max:8'],
            'direction' => ['required', 'string', 'in:credit'],
            'amount' => ['required', 'integer', 'min:1'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'counterparty_name' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string'],
            'beneficiary_virtual_account' => ['nullable', 'string', 'max:32'],
        ];
    }
}
