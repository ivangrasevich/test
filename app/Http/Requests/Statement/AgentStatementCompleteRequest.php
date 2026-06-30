<?php

declare(strict_types=1);

namespace App\Http\Requests\Statement;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AgentStatementCompleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:completed,failed'],
            'error_message' => ['required_if:status,failed', 'string'],

            'data' => ['required_if:status,completed', 'array'],
            'data.opening_balance' => ['nullable', 'integer'],
            'data.closing_balance' => ['nullable', 'integer'],
            'data.client_name' => ['nullable', 'string', 'max:512'],
            'data.account_name' => ['nullable', 'string', 'max:512'],
            'data.transactions' => ['required_if:status,completed', 'array', 'min:1'],
            'data.transactions.*.external_transaction_id' => ['required', 'string', 'max:255'],
            'data.transactions.*.transaction_date' => ['required', 'date_format:Y-m-d'],
            'data.transactions.*.value_date' => ['nullable', 'date_format:Y-m-d'],
            'data.transactions.*.doc_number' => ['nullable', 'string', 'max:100'],
            'data.transactions.*.amount' => ['required', 'integer', 'min:0'],
            'data.transactions.*.direction' => ['required', 'in:debit,credit'],
            'data.transactions.*.balance_after' => ['nullable', 'integer'],
            'data.transactions.*.counterparty_name' => ['nullable', 'string', 'max:255'],
            'data.transactions.*.counterparty_account' => ['nullable', 'string', 'max:100'],
            'data.transactions.*.counterparty_inn' => ['nullable', 'string', 'max:20'],
            'data.transactions.*.counterparty_bik' => ['nullable', 'string', 'max:20'],
            'data.transactions.*.purpose' => ['nullable', 'string'],
            'data.transactions.*.bank_ref' => ['nullable', 'string', 'max:255'],
        ];
    }
}
