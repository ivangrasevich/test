<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class AgentPaymentCompleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:completed,failed'],
            'external_payment_id' => ['nullable', 'string', 'max:255'],
            'error_message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
