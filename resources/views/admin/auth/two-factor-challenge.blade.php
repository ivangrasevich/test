@extends('adminlte::auth.auth-page', ['auth_type' => 'login'])

@section('adminlte_css_pre')
    <style>
        .toggle-link { cursor: pointer; color: #007bff; text-decoration: underline; }
        .toggle-link:hover { color: #0056b3; }
    </style>
@stop

@section('auth_header', __('Two Factor Authentication'))

@section('auth_body')
    <div id="totp-form">
        <p class="login-box-msg">{{ __('Please enter the authentication code from your authenticator app.') }}</p>

        <form action="{{ route('admin.two-factor.challenge.store') }}" method="POST">
            @csrf

            <div class="input-group mb-3">
                <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
                       placeholder="{{ __('Authentication Code') }}" autofocus autocomplete="one-time-code"
                       inputmode="numeric" pattern="[0-9]*" maxlength="6">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-key"></span>
                    </div>
                </div>
                @error('code')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="row">
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-block">{{ __('Verify') }}</button>
                </div>
            </div>
        </form>

        <p class="mt-3 mb-0">
            <span class="toggle-link" onclick="document.getElementById('totp-form').style.display='none';document.getElementById('recovery-form').style.display='block';">
                {{ __('Use a recovery code') }}
            </span>
        </p>
    </div>

    <div id="recovery-form" style="display: none;">
        <p class="login-box-msg">{{ __('Please enter one of your emergency recovery codes.') }}</p>

        <form action="{{ route('admin.two-factor.challenge.store') }}" method="POST">
            @csrf

            <div class="input-group mb-3">
                <input type="text" name="recovery_code" class="form-control @error('code') is-invalid @enderror"
                       placeholder="{{ __('Recovery Code') }}" autocomplete="one-time-code">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-shield-alt"></span>
                    </div>
                </div>
                @error('code')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="row">
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-block">{{ __('Verify') }}</button>
                </div>
            </div>
        </form>

        <p class="mt-3 mb-0">
            <span class="toggle-link" onclick="document.getElementById('recovery-form').style.display='none';document.getElementById('totp-form').style.display='block';">
                {{ __('Use an authentication code') }}
            </span>
        </p>
    </div>
@stop
