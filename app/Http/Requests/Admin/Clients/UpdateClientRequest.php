<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $client = $this->route('client');
        $clientId = $client instanceof Client ? $client->id : null;

        return [
            'name'                  => 'required|string|max:191',
            'slug'                  => "required|string|max:64|unique:clients,slug,{$clientId},id|regex:/^[a-z0-9_-]+$/",
            'is_active'             => 'nullable|boolean',
            'webhook_path'          => 'nullable|string|max:500',
            'webhook_access_token'  => 'nullable|string|max:500',
        ];
    }
}
