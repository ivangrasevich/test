@extends('adminlte::page')

@section('title', __('Two Factor Authentication'))

@section('content_header')
    <h1>{{ __('Two Factor Authentication') }}</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">

                @if ($mandatory && ! $confirmed)
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        {{ __('Two factor authentication is mandatory. You must set it up before you can access the admin panel.') }}
                    </div>
                @endif

                @if (session('status') === 'two-factor-authentication-disabled')
                    <div class="alert alert-success">{{ __('Two factor authentication has been disabled.') }}</div>
                @endif

                @error('2fa')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror

                {{-- 2FA is NOT enabled --}}
                @if (! $enabled)
                    <h5>{{ __('You have not enabled two factor authentication.') }}</h5>
                    <p>{{ __('When two factor authentication is enabled, you will be prompted for a secure, random token during authentication. You may retrieve this token from your phone\'s Google Authenticator application.') }}</p>

                    <form method="POST" action="{{ route('admin.two-factor.enable') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">{{ __('Enable') }}</button>
                    </form>
                @endif

                {{-- 2FA enabled but NOT yet confirmed --}}
                @if ($enabled && ! $confirmed)
                    <h5>{{ __('Finish enabling two factor authentication.') }}</h5>
                    <p>{{ __('To finish enabling two factor authentication, scan the following QR code using your phone\'s authenticator application or enter the setup key and provide the generated OTP code.') }}</p>

                    <div class="mb-3 text-center">
                        {!! $user->twoFactorQrCodeSvg() !!}
                    </div>

                    <p class="text-center">
                        <strong>{{ __('Setup Key') }}:</strong>
                        <code>{{ decrypt($user->two_factor_secret) }}</code>
                    </p>

                    @if (session('status') === 'two-factor-authentication-enabled')
                        <div class="alert alert-info">{{ __('Two factor authentication has been enabled. Please confirm with a code from your authenticator app.') }}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.two-factor.confirm') }}">
                        @csrf
                        <div class="form-group">
                            <label for="code">{{ __('Code') }}</label>
                            <input type="text" name="code" id="code"
                                   class="form-control @error('code') is-invalid @enderror"
                                   inputmode="numeric" pattern="[0-9]*" maxlength="6" autofocus required>
                            @error('code')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-success">{{ __('Confirm') }}</button>
                    </form>
                @endif

                {{-- 2FA fully confirmed --}}
                @if ($confirmed)
                    <h5 class="text-success"><i class="fas fa-check-circle"></i> {{ __('Two factor authentication is enabled.') }}</h5>

                    @if (session('status') === 'two-factor-authentication-confirmed')
                        <div class="alert alert-success">{{ __('Two factor authentication confirmed and enabled successfully.') }}</div>
                    @endif

                    @if (session('status') === 'recovery-codes-generated')
                        <div class="alert alert-info">{{ __('Recovery codes have been regenerated.') }}</div>
                    @endif

                    {{-- Recovery Codes --}}
                    <div class="card card-outline card-warning mt-3">
                        <div class="card-header">
                            <h3 class="card-title">{{ __('Recovery Codes') }}</h3>
                        </div>
                        <div class="card-body">
                            <p>{{ __('Store these recovery codes in a secure password manager. They can be used to recover access to your account if your two factor authentication device is lost.') }}</p>
                            <div class="bg-light p-3 rounded mb-3">
                                @foreach (json_decode(decrypt($user->two_factor_recovery_codes), true) as $code)
                                    <code class="d-block mb-1">{{ $code }}</code>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('admin.two-factor.recovery-codes') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-sm">{{ __('Regenerate Recovery Codes') }}</button>
                            </form>
                        </div>
                    </div>

                    {{-- Disable (only when NOT mandatory) --}}
                    @if (! $mandatory)
                        <form method="POST" action="{{ route('admin.two-factor.disable') }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger"
                                    onclick="return confirm('{{ __('Are you sure you want to disable two factor authentication?') }}')">
                                {{ __('Disable Two Factor Authentication') }}
                            </button>
                        </form>
                    @else
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i>
                            {{ __('Two factor authentication is mandatory and cannot be disabled.') }}
                        </div>
                    @endif
                @endif

            </div>
        </div>
    </div>
</div>
@stop
