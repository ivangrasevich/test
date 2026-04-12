@extends('admin.layouts.master')

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <form action="{{ route('admin.clients.configs.store', $client) }}"
                  method="POST">
                @csrf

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
                        Add Provider Config — {{ $client->name }}
                        @if(config('app.env') === 'local') @dump($errors) @endif
                    </div>
                    <div class="card-body">

                        @include('admin.helpers.elements.select', [
                            'label'   => 'Provider',
                            'name'    => 'provider',
                            'current' => old('provider'),
                            'options' => collect($providers)->mapWithKeys(fn($p) => [$p->value => strtoupper($p->value)])->toArray(),
                        ])

                        @include('admin.helpers.elements.select', [
                            'label'   => 'Environment',
                            'name'    => 'environment',
                            'current' => old('environment', 'production'),
                            'options' => ['sandbox' => 'Sandbox', 'production' => 'Production'],
                        ])

                        @include('admin.helpers.elements.select', [
                            'label'   => 'Active',
                            'name'    => 'is_active',
                            'current' => old('is_active', 1),
                            'options' => [1 => 'Yes', 0 => 'No'],
                        ])

                        {{-- IBANQ fields --}}
                        <div id="ibanq-fields" style="display:none">
                            <hr><h6>IBANQ Credentials</h6>
                            @include('admin.helpers.elements.text', ['label' => 'API Domain', 'name' => 'domain_api', 'value' => old('domain_api')])
                            @include('admin.helpers.elements.text', ['label' => 'Username', 'name' => 'username', 'value' => old('username')])
                            @include('admin.helpers.elements.text', ['label' => 'Password', 'name' => 'password', 'value' => old('password'), 'type' => 'password'])
                            @include('admin.helpers.elements.text', ['label' => 'OAuth Client ID', 'name' => 'oauth_client_id', 'value' => old('oauth_client_id')])
                            @include('admin.helpers.elements.text', ['label' => 'OAuth Client Secret', 'name' => 'oauth_client_secret', 'value' => old('oauth_client_secret'), 'type' => 'password'])
                        </div>

                        {{-- FCB fields --}}
                        <div id="fcb-fields" style="display:none">
                            <hr><h6>FCB Credentials</h6>
                            @include('admin.helpers.elements.text', ['label' => 'Base URL', 'name' => 'base_url', 'value' => old('base_url')])
                            <hr><small class="text-muted">Debit Accounts (leave empty if not used)</small>
                            @foreach(['ZAR','EUR','USD','GBP','USD_ALT','EUR_ALT'] as $currency)
                                @include('admin.helpers.elements.text', ['label' => 'Debit ' . $currency, 'name' => 'debit_' . $currency, 'value' => old('debit_' . $currency)])
                            @endforeach
                        </div>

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

@push('js')
<script>
    function toggleProviderFields() {
        const provider = document.querySelector('select[name="provider"]').value;
        document.getElementById('ibanq-fields').style.display = provider === 'ibanq' ? 'block' : 'none';
        document.getElementById('fcb-fields').style.display   = provider === 'fcb'   ? 'block' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const select = document.querySelector('select[name="provider"]');
        if (select) {
            select.addEventListener('change', toggleProviderFields);
            toggleProviderFields(); // show fields for pre-selected value (old input)
        }
    });
</script>
@endpush
