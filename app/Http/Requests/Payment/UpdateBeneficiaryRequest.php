<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBeneficiaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Латиница + цифры + базовая пунктуация, без кириллицы
        $latinTextRegex = '/^[0-9A-Za-z\/\-?:().,\'+ ]*$/u';

        return [
            'beneficiary_name' => [
                'required',
                'string',
                'max:140',
                'regex:' . $latinTextRegex,
            ],

            'beneficiary_address_line1' => [
                'required',
                'string',
                'max:140',
                'regex:' . $latinTextRegex,
            ],

            'beneficiary_address_line2' => [
                'nullable',
                'string',
                'max:140',
                'regex:' . $latinTextRegex,
            ],

            'beneficiary_city' => [
                'required',
                'string',
                'max:70',
                'regex:' . $latinTextRegex,
            ],

            'beneficiary_postcode' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9\s\-]*$/',
            ],

            'beneficiary_country' => [
                'required',
                'string',
                'size:2',
                'regex:/^[A-Z]{2}$/',
            ],
        ];
    }
}
