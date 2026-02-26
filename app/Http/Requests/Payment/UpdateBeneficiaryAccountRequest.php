<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBeneficiaryAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $latinTextRegex = '/^[0-9A-Za-z\/\-?:().,\'+ ]*$/u';

        return [
            'full_reference' => [
                'required',
                'string',
                'max:170',
                'regex:' . $latinTextRegex,
            ],
            'payment_reason' => [
                'nullable',
                'string',
                'max:170',
                'regex:' . $latinTextRegex,
            ],
        ];
    }
}
