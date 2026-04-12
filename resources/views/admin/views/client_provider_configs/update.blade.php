@extends('admin.layouts.master')

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <form action="{{ route('admin.clients.configs.update', [$client, $model]) }}"
                  method="POST">
                @csrf
                @method('PUT')

                <div class="row box-footer buttons-top mt-3 mb-3">
                    <div class="col-md-6">
                        <a href="{{ route('admin.clients.edit', $client) }}" class="btn btn-secondary">
                            {{ __('buttons.back') }}
                        </a>
                    </div>
                    <div class="col-md-6 justify-content-end text-right">
                        <button class="btn btn-success btn-flat">{{ __('buttons.save') }}</button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        Edit Provider Config — {{ $client->name }} / {{ strtoupper($model->provider) }}
                        @if(config('app.env') === 'local') @dump($errors) @endif
                    </div>
                    <div class="card-body">

                        @include('admin.helpers.elements.text', [
                            'label'    => 'Provider',
                            'name'     => 'provider_display',
                            'value'    => strtoupper($model->provider),
                            'readonly' => true,
                        ])

                        @include('admin.helpers.elements.select', [
                            'label'   => 'Environment',
                            'name'    => 'environment',
                            'current' => old('environment', $model->environment),
                            'options' => ['sandbox' => 'Sandbox', 'production' => 'Production'],
                        ])

                        @include('admin.helpers.elements.select', [
                            'label'   => 'Active',
                            'name'    => 'is_active',
                            'current' => old('is_active', (int) $model->is_active),
                            'options' => [1 => 'Yes', 0 => 'No'],
                        ])

                        {{-- IBANQ credentials --}}
                        @if($model->provider === 'ibanq')
                            <hr><h6>IBANQ Credentials</h6>
                            @include('admin.helpers.elements.text', ['label' => 'API Domain', 'name' => 'domain_api', 'value' => old('domain_api', $credentials['domain_api'] ?? '')])
                            @include('admin.helpers.elements.text', ['label' => 'Username', 'name' => 'username', 'value' => old('username', $credentials['username'] ?? '')])
                            @include('admin.helpers.elements.text', ['label' => 'Password', 'name' => 'password', 'value' => old('password', $credentials['password'] ?? ''), 'type' => 'password'])
                            @include('admin.helpers.elements.text', ['label' => 'OAuth Client ID', 'name' => 'oauth_client_id', 'value' => old('oauth_client_id', $credentials['client_id'] ?? '')])
                            @include('admin.helpers.elements.text', ['label' => 'OAuth Client Secret', 'name' => 'oauth_client_secret', 'value' => old('oauth_client_secret', $credentials['client_secret'] ?? ''), 'type' => 'password'])
                        @endif

                        {{-- FCB credentials --}}
                        @if($model->provider === 'fcb')
                            <hr><h6>FCB Credentials</h6>
                            @include('admin.helpers.elements.text', ['label' => 'Base URL', 'name' => 'base_url', 'value' => old('base_url', $credentials['base_url'] ?? '')])
                            <hr><small class="text-muted">Debit Accounts</small>
                            @foreach(['ZAR','EUR','USD','GBP','USD_ALT','EUR_ALT'] as $currency)
                                @include('admin.helpers.elements.text', [
                                    'label' => 'Debit ' . $currency,
                                    'name'  => 'debit_' . $currency,
                                    'value' => old('debit_' . $currency, $credentials['debit_accounts'][$currency] ?? ''),
                                ])
                            @endforeach
                        @endif

                    </div>
                </div>

                <div class="row box-footer mt-3 mb-3">
                    <div class="col-md-6">
                        <a href="{{ route('admin.clients.edit', $client) }}" class="btn btn-secondary">
                            {{ __('buttons.back') }}
                        </a>
                    </div>
                    <div class="col-md-6 justify-content-end text-right">
                        <button class="btn btn-success btn-flat">{{ __('buttons.save') }}</button>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection
