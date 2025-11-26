<?php
declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount'         => ['nullable', 'numeric', 'min:0.01'],
            'currency'       => ['nullable', 'string', 'size:3'],
            'reference'      => ['nullable', 'string', 'max:255'],
            'full_reference' => ['nullable', 'string', 'max:1024'],
        ];
    }
}
