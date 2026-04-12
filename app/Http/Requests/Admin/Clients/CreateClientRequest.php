<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

class CreateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => 'required|string|max:191',
            'slug'      => 'required|string|max:64|unique:clients,slug|regex:/^[a-z0-9_-]+$/',
            'is_active' => 'nullable|boolean',
        ];
    }
}
