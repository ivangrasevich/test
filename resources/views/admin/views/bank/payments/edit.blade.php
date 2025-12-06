@php
    use App\Enums\PaymentStatusEnum;
    /** @var \App\Models\Payment $payment */
    $magma              = $payment->magmaPaymentRequest;
    $beneficiaryAccount = $payment->beneficiaryAccount;
    $beneficiary        = $beneficiaryAccount?->beneficiary;
    $beneficiaryAddress = $beneficiary?->addresses->first();
@endphp

@extends('admin.layouts.master')

@push('css')
    <style>
        .sticky-sidebar {
            position: sticky;
            top: 1rem;
        }

        @media (max-width: 991.98px) {
            .sticky-sidebar {
                position: static;
            }
        }
    </style>
@endpush

@section('content')
    <div class="mb-3 mt-3">
        <a href="{{ route('admin.payments.index') }}" class="btn btn-secondary">
            ← Back to list
        </a>
    </div>

    <h1>Payment #{{ $payment->id }}</h1>

    <div class="row">
        {{-- LEFT COLUMN --}}
        <div class="col-md-7">

            {{-- Payment general info + inline form (full_reference + purpose_code) --}}
            <div class="card mb-4">
                <div class="card-header">
                    General information
                </div>
                <div class="card-body">
                    <p><strong>Status:</strong> {{ $payment->status }}</p>
                    <p><strong>STATUS (BANK):</strong> {{ $payment->ifx_status ?? '—' }}</p>

                    <p><strong>Type:</strong> {{ $payment->type }}</p>
                    <p><strong>Amount:</strong>
                        {{ number_format($payment->amount / 100, 2, '.', ' ') }} {{ $payment->currency }}
                    </p>

                    <p><strong>Send on:</strong> {{ $payment->send_on?->format('Y-m-d') ?? '—' }}</p>
                    <p><strong>Arrive by:</strong> {{ $payment->arrive_by?->format('Y-m-d') ?? '—' }}</p>

                    <p><strong>Payment method:</strong> {{ $payment->payment_method ?? '—' }}</p>

                    <p><strong>Magma Payment Request ID:</strong> {{ $payment->magma_payment_request_id }}</p>
                    <p><strong>IFX Payment ID:</strong> {{ $payment->ifx_payment_id ?? '—' }}</p>
                    <p><strong>IFX Batch ID:</strong> {{ $payment->ifx_batch_id ?? '—' }}</p>

                    @if($payment->approvedBy || $payment->approved_at)
                        <hr>
                        <p><strong>Approved by:</strong> {{ $payment->approvedBy?->name ?? '—' }}</p>
                        <p><strong>Approved at:</strong> {{ $payment->approved_at?->format('Y-m-d H:i') ?? '—' }}</p>
                    @endif

                    <hr>

                    {{-- Inline form: full_reference + purpose_code --}}
                    <form
                        action="{{ route('admin.payments.beneficiary_account.update', $payment) }}"
                        method="POST"
                        data-loading-form
                    >
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="full_reference" class="form-label">Payment reference</label>
                            <textarea id="full_reference"
                                      name="full_reference"
                                      class="form-control @error('full_reference') is-invalid @enderror"
                                      rows="2">{{ old('full_reference', $payment->full_reference) }}</textarea>
                            @error('full_reference')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="purpose_code" class="form-label">Purpose code</label>
                            <input type="text"
                                   id="purpose_code"
                                   name="purpose_code"
                                   class="form-control @error('purpose_code') is-invalid @enderror"
                                   value="{{ old('purpose_code', $payment->purpose_code) }}">
                            @error('purpose_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary"
                            data-loading-text="Updating..."
                        >
                            Update reference &amp; FX code
                        </button>
                    </form>
                </div>
            </div>

            {{-- Beneficiary info + inline form (name + address) --}}
            <div class="card mb-4">
                <div class="card-header">
                    Beneficiary
                </div>
                <div class="card-body">
                    {{-- Readonly часть --}}
                    <p><strong>Provider:</strong> {{ $beneficiary?->provider ?? '—' }}</p>
                    <p><strong>Type:</strong> {{ $beneficiary?->beneficiary_type ?? '—' }}</p>

                    <p><strong>Company name:</strong> {{ $beneficiary?->company_name ?? '—' }}</p>
                    <p><strong>First names:</strong> {{ $beneficiary?->first_names ?? '—' }}</p>
                    <p><strong>Last name:</strong> {{ $beneficiary?->last_name ?? '—' }}</p>

                    <p><strong>Unique reference:</strong> {{ $beneficiary?->unique_reference ?? '—' }}</p>
                    <p><strong>Phone:</strong> {{ $beneficiary?->phone ?? '—' }}</p>
                    <p><strong>Email:</strong> {{ $beneficiary?->email ?? '—' }}</p>

                    <hr>

                    {{-- Inline form: имя + адрес --}}
                    <form
                        action="{{ route('admin.payments.beneficiary.update', $payment) }}"
                        method="POST"
                        data-loading-form
                    >
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="beneficiary_name" class="form-label">Beneficiary name</label>
                            <input type="text"
                                   id="beneficiary_name"
                                   name="beneficiary_name"
                                   class="form-control @error('beneficiary_name') is-invalid @enderror"
                                   value="{{ old('beneficiary_name', $beneficiary?->name) }}">
                            @error('beneficiary_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @php
                            $addr = $beneficiaryAddress;
                        @endphp

                        <div class="mb-3">
                            <label for="beneficiary_address_line1" class="form-label">Address line 1</label>
                            <input type="text"
                                   id="beneficiary_address_line1"
                                   name="beneficiary_address_line1"
                                   class="form-control @error('beneficiary_address_line1') is-invalid @enderror"
                                   value="{{ old('beneficiary_address_line1', $addr?->address_line1) }}">
                            @error('beneficiary_address_line1')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="beneficiary_address_line2" class="form-label">Address line 2</label>
                            <input type="text"
                                   id="beneficiary_address_line2"
                                   name="beneficiary_address_line2"
                                   class="form-control @error('beneficiary_address_line2') is-invalid @enderror"
                                   value="{{ old('beneficiary_address_line2', $addr?->address_line2) }}">
                            @error('beneficiary_address_line2')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="beneficiary_city" class="form-label">City</label>
                            <input type="text"
                                   id="beneficiary_city"
                                   name="beneficiary_city"
                                   class="form-control @error('beneficiary_city') is-invalid @enderror"
                                   value="{{ old('beneficiary_city', $addr?->city) }}">
                            @error('beneficiary_city')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="beneficiary_postcode" class="form-label">Postcode</label>
                            <input type="text"
                                   id="beneficiary_postcode"
                                   name="beneficiary_postcode"
                                   class="form-control @error('beneficiary_postcode') is-invalid @enderror"
                                   value="{{ old('beneficiary_postcode', $addr?->postcode) }}">
                            @error('beneficiary_postcode')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="beneficiary_country" class="form-label">Country (ISO 2)</label>
                            <input type="text"
                                   id="beneficiary_country"
                                   name="beneficiary_country"
                                   class="form-control @error('beneficiary_country') is-invalid @enderror"
                                   value="{{ old('beneficiary_country', $addr?->country) }}">
                            @error('beneficiary_country')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary"
                            data-loading-text="Syncing...">
                            Update beneficiary &amp; sync IFX
                        </button>
                    </form>
                </div>
            </div>

            {{-- Beneficiary account info (полностью readonly) --}}
            <div class="card mb-4">
                <div class="card-header">
                    Beneficiary account
                </div>
                <div class="card-body">
                    <p><strong>Currency:</strong> {{ $beneficiaryAccount?->currency ?? '—' }}</p>
                    <p><strong>Account holder:</strong> {{ $beneficiaryAccount?->account_holder ?? '—' }}</p>
                    <p><strong>Nickname:</strong> {{ $beneficiaryAccount?->nickname ?? '—' }}</p>

                    <p><strong>Account number:</strong> {{ $beneficiaryAccount?->account_number ?? '—' }}</p>
                    <p><strong>IBAN:</strong> {{ $beneficiaryAccount?->iban ?? '—' }}</p>
                    <p><strong>Sort code:</strong> {{ $beneficiaryAccount?->sort_code ?? '—' }}</p>
                    <p><strong>SWIFT/BIC:</strong> {{ $beneficiaryAccount?->swift_bic ?? '—' }}</p>

                    <p><strong>Bank name:</strong> {{ $beneficiaryAccount?->bank_name ?? '—' }}</p>
                    <p><strong>Bank country:</strong> {{ $beneficiaryAccount?->bank_country ?? '—' }}</p>

                    <p><strong>Default reference:</strong> {{ $beneficiaryAccount?->default_reference ?? '—' }}</p>
                    <p><strong>Status:</strong> {{ $beneficiaryAccount?->status ?? '—' }}</p>
                </div>
            </div>

            {{-- Общий блок ошибок (на случай, если Laravel вернул всё в один bag) --}}
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>

        {{-- RIGHT COLUMN: Magma + Approve --}}
        {{-- RIGHT COLUMN: Magma + Approve --}}
        <div class="col-md-5">
            <div class="sticky-sidebar">
                @if($magma)
                    <div class="card mb-3">
                        <div class="card-header">
                            Magma payment request
                        </div>
                        <div class="card-body">
                            {{-- Tabs --}}
                            <ul class="nav nav-tabs mb-3" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" data-toggle="tab" href="#magma-general" role="tab">
                                        General
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#magma-payee" role="tab">
                                        Payee
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#magma-payer" role="tab">
                                        Payer
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#magma-registry" role="tab">
                                        Beneficiary registry
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content">
                                {{-- General --}}
                                <div class="tab-pane fade show active" id="magma-general" role="tabpanel">
                                    <p><strong>Transaction ID:</strong> {{ $magma->transaction_id }}</p>
                                    <p><strong>Unique reference:</strong> {{ $magma->unique_reference ?? '—' }}</p>
                                    <p><strong>Status:</strong> {{ $magma->status }}</p>

                                    <p><strong>Amount:</strong>
                                        {{ number_format($magma->amount / 100, 2, '.', ' ') }} {{ $magma->currency }}
                                    </p>

                                    <p><strong>Full reference (Magma):</strong> {{ $magma->full_reference ?? '—' }}</p>

                                    <p><strong>External beneficiary account ID:</strong>
                                        {{ $magma->external_beneficiary_account_id ?? '—' }}
                                    </p>
                                    <p><strong>External beneficiary ID:</strong>
                                        {{ $magma->external_beneficiary_id ?? '—' }}
                                    </p>

                                    <p><strong>Created at (Magma):</strong>
                                        {{ $magma->created_at_magma?->format('Y-m-d H:i') ?? '—' }}
                                    </p>
                                </div>

                                {{-- Payee --}}
                                <div class="tab-pane fade" id="magma-payee" role="tabpanel">
                                    <p><strong>INN:</strong> {{ $magma->payee_inn ?? '—' }}</p>
                                    <p><strong>Name:</strong> {{ $magma->payee_name ?? '—' }}</p>

                                    <p><strong>IBAN:</strong> {{ $magma->payee_iban ?? '—' }}</p>
                                    <p><strong>Account holder:</strong> {{ $magma->payee_account_holder ?? '—' }}</p>
                                    <p><strong>Account number:</strong> {{ $magma->payee_account_number ?? '—' }}</p>

                                    <p><strong>Bank name:</strong> {{ $magma->payee_bank_name ?? '—' }}</p>
                                    <p><strong>Bank country:</strong> {{ $magma->payee_bank_country ?? '—' }}</p>
                                    <p><strong>SWIFT code:</strong> {{ $magma->payee_swift_code ?? '—' }}</p>
                                    <p><strong>Profile type:</strong> {{ $magma->payee_profile_type ?? '—' }}</p>

                                    <hr>
                                    <p><strong>Code VO:</strong> {{ $magma->payee_code_vo ?? '—' }}</p>
                                    <p><strong>Business profile
                                            ID:</strong> {{ $magma->payee_business_profile_id ?? '—' }}</p>
                                    <p><strong>Registration
                                            number:</strong> {{ $magma->payee_registration_number ?? '—' }}</p>

                                    <hr>
                                    <p><strong>Address country:</strong> {{ $magma->payee_address_country ?? '—' }}</p>
                                    <p><strong>Address city:</strong> {{ $magma->payee_address_city ?? '—' }}</p>
                                    <p><strong>Post code:</strong> {{ $magma->payee_address_post_code ?? '—' }}</p>
                                    <p><strong>Address line 1:</strong> {{ $magma->payee_address_line1 ?? '—' }}</p>
                                    <p><strong>Address line 2:</strong> {{ $magma->payee_address_line2 ?? '—' }}</p>

                                    <hr>
                                    <p><strong>Correspondent bank name:</strong>
                                        {{ $magma->payee_correspondent_bank_name ?? '—' }}
                                    </p>
                                    <p><strong>Correspondent bank SWIFT:</strong>
                                        {{ $magma->payee_correspondent_bank_swift ?? '—' }}
                                    </p>
                                    <p><strong>Correspondent bank account:</strong>
                                        {{ $magma->payee_correspondent_bank_account ?? '—' }}
                                    </p>
                                </div>

                                {{-- Payer --}}
                                <div class="tab-pane fade" id="magma-payer" role="tabpanel">
                                    <p><strong>Name:</strong> {{ $magma->payer_name ?? '—' }}</p>

                                    <p><strong>IBAN:</strong> {{ $magma->payer_iban ?? '—' }}</p>
                                    <p><strong>Bank name:</strong> {{ $magma->payer_bank_name ?? '—' }}</p>
                                    <p><strong>Bank country:</strong> {{ $magma->payer_bank_country ?? '—' }}</p>
                                    <p><strong>Wallet ID:</strong> {{ $magma->payer_wallet_id ?? '—' }}</p>
                                    <p><strong>SWIFT code:</strong> {{ $magma->payer_swift_code ?? '—' }}</p>

                                    <p><strong>Profile type:</strong> {{ $magma->payer_profile_type ?? '—' }}</p>
                                    <p><strong>Business profile
                                            ID:</strong> {{ $magma->payer_business_profile_id ?? '—' }}</p>
                                    <p><strong>Registration
                                            number:</strong> {{ $magma->payer_registration_number ?? '—' }}</p>
                                    <p><strong>Country of incorporation:</strong>
                                        {{ $magma->payer_country_of_incorporation ?? '—' }}
                                    </p>

                                    <hr>
                                    <p><strong>Address country:</strong> {{ $magma->payer_address_country ?? '—' }}</p>
                                    <p><strong>Address city:</strong> {{ $magma->payer_address_city ?? '—' }}</p>
                                    <p><strong>Post code:</strong> {{ $magma->payer_address_post_code ?? '—' }}</p>
                                    <p><strong>Address line 1:</strong> {{ $magma->payer_address_line1 ?? '—' }}</p>
                                    <p><strong>Address line 2:</strong> {{ $magma->payer_address_line2 ?? '—' }}</p>
                                </div>

                                {{-- Beneficiary registry --}}
                                <div class="tab-pane fade" id="magma-registry" role="tabpanel">
                                    <p><strong>Registry ID:</strong> {{ $magma->beneficiary_registry_id ?? '—' }}</p>
                                    <p><strong>Type:</strong> {{ $magma->beneficiary_registry_type ?? '—' }}</p>
                                    <p><strong>Country:</strong> {{ $magma->beneficiary_registry_country ?? '—' }}</p>

                                    <p><strong>Canonical name:</strong>
                                        {{ $magma->beneficiary_registry_canonical_name ?? '—' }}
                                    </p>
                                    <p><strong>Company name:</strong>
                                        {{ $magma->beneficiary_registry_company_name ?? '—' }}
                                    </p>
                                    <p><strong>Registration number:</strong>
                                        {{ $magma->beneficiary_registry_registration_number ?? '—' }}
                                    </p>
                                    <p><strong>INN:</strong> {{ $magma->beneficiary_registry_inn ?? '—' }}</p>
                                    <p><strong>Country of incorporation:</strong>
                                        {{ $magma->beneficiary_registry_country_of_incorporation ?? '—' }}
                                    </p>

                                    <p><strong>Registry created at:</strong>
                                        {{ $magma->beneficiary_registry_created_at?->format('Y-m-d H:i') ?? '—' }}
                                    </p>
                                    <p><strong>Registry updated at:</strong>
                                        {{ $magma->beneficiary_registry_updated_at?->format('Y-m-d H:i') ?? '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="sticky-sidebar">
                        <div class="alert alert-warning">
                            Magma payment request is not attached to this payment.
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header">
                        Approve payment
                    </div>
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-0">
                                Current status: <strong>{{ $payment->status }}</strong>
                            </p>
                            <small class="text-muted">
                                Payment can be sent to IFX only in <strong>on_review</strong> statuses.
                            </small>
                        </div>

                        @if($payment->status === PaymentStatusEnum::ON_REVIEW->value)
                            <form
                                action="{{ route('admin.payments.approve', $payment) }}"
                                method="POST"
                                data-loading-form
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="btn btn-success"
                                    data-loading-text="Approving..."
                                >
                                    Approve
                                </button>
                            </form>
                        @else
                            <button type="button"
                                    class="btn btn-secondary"
                                    disabled
                                    title="Payment cannot be sent to IFX in this status">
                                Approve and send to IFX
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
