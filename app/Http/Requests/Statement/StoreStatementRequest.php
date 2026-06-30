<?php

declare(strict_types=1);

namespace App\Http\Requests\Statement;

use App\Enums\BankEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStatementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_id' => ['required', 'string', 'max:255'],
            'provider' => ['required', Rule::enum(BankEnum::class)],
            'account' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'period_from' => ['required', 'date_format:Y-m-d'],
            'period_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_from'],
            'auto_send_to_magma' => ['sometimes', 'boolean'],
            'delivery_email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
