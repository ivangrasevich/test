<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\ClientProviderConfigs;

use App\Enums\BankEnum;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class CreateClientProviderConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $provider = $this->input('provider');
        $rules = [
            'provider'    => ['required', 'string', Rule::in(array_column(BankEnum::cases(), 'value'))],
            'environment' => ['required', 'string', Rule::in(['sandbox', 'production'])],
            'is_active'   => 'nullable|boolean',
        ];

        if ($provider === BankEnum::IBANQ->value) {
            $rules += [
                'domain_api'         => 'required|string|url',
                'username'           => 'required|string|max:191',
                'password'           => 'required|string|max:191',
                'oauth_client_id'    => 'required|string|max:191',
                'oauth_client_secret'=> 'required|string|max:191',
            ];
        }

        if ($provider === BankEnum::FCB->value) {
            $rules += [
                'base_url'     => 'required|string|url',
                'debit_ZAR'    => 'nullable|string|max:64',
                'debit_EUR'    => 'nullable|string|max:64',
                'debit_USD'    => 'nullable|string|max:64',
                'debit_GBP'    => 'nullable|string|max:64',
                'debit_USD_ALT'=> 'nullable|string|max:64',
                'debit_EUR_ALT'=> 'nullable|string|max:64',
            ];
        }

        return $rules;
    }
}
