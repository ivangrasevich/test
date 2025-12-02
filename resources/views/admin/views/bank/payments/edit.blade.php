@php
    use App\Enums\PaymentStatusEnum;
    /** @var \App\Models\Payment $payment */
    $magma = $payment->magmaPaymentRequest;
    $beneficiaryAccount = $payment->beneficiaryAccount;
    $beneficiary = $beneficiaryAccount?->beneficiary;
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
        {{-- LEFT COLUMN: Payment + Beneficiary + Edit form --}}
        <div class="col-md-7">

            {{-- Payment general info --}}
            <div class="card mb-4">
                <div class="card-header">
                    General information
                </div>
                <div class="card-body">
                    <p><strong>Status:</strong> {{ $payment->status }}</p>
                    <p><strong>IFX status:</strong> {{ $payment->ifx_status ?? '—' }}</p>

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

                    @if($payment->reference || $payment->reference_2)
                        <hr>
                        <p><strong>Reference:</strong> {{ $payment->reference ?? '—' }}</p>
                        <p><strong>Reference 2:</strong> {{ $payment->reference_2 ?? '—' }}</p>
                    @endif
                </div>
            </div>

            {{-- Beneficiary info --}}
            <div class="card mb-4">
                <div class="card-header">
                    Beneficiary
                </div>
                <div class="card-body">
                    <p><strong>Name:</strong> {{ $beneficiary?->name ?? '—' }}</p>
                    <p><strong>Provider:</strong> {{ $beneficiary?->provider ?? '—' }}</p>
                    <p><strong>Type:</strong> {{ $beneficiary?->beneficiary_type ?? '—' }}</p>

                    <p><strong>Company name:</strong> {{ $beneficiary?->company_name ?? '—' }}</p>
                    <p><strong>First names:</strong> {{ $beneficiary?->first_names ?? '—' }}</p>
                    <p><strong>Last name:</strong> {{ $beneficiary?->last_name ?? '—' }}</p>

                    <p><strong>Unique reference:</strong> {{ $beneficiary?->unique_reference ?? '—' }}</p>
                    <p><strong>Phone:</strong> {{ $beneficiary?->phone ?? '—' }}</p>
                    <p><strong>Email:</strong> {{ $beneficiary?->email ?? '—' }}</p>
                </div>
            </div>

            {{-- Beneficiary account info --}}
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

            {{-- Validation errors --}}
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Edit payment data --}}
            <div class="card mb-3">
                <div class="card-header">
                    Edit payment parameters
                </div>

                <div class="card-body">
                    <form action="{{ route('admin.payments.update', $payment) }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- amount (major units) --}}
                        <div class="mb-3">
                            <label for="amount" class="form-label">Amount</label>
                            <input type="text"
                                   id="amount"
                                   name="amount"
                                   class="form-control @error('amount') is-invalid @enderror"
                                   value="{{ old('amount', $payment->amount !== null ? $payment->amount / 100 : null) }}">
                            @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- currency --}}
                        <div class="mb-3">
                            <label for="currency" class="form-label">Currency</label>
                            <input type="text"
                                   id="currency"
                                   name="currency"
                                   class="form-control @error('currency') is-invalid @enderror"
                                   value="{{ old('currency', $payment->currency) }}"
                                   maxlength="3">
                            @error('currency')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- reference --}}
                        <div class="mb-3">
                            <label for="reference" class="form-label">Reference</label>
                            <input type="text"
                                   id="reference"
                                   name="reference"
                                   class="form-control @error('reference') is-invalid @enderror"
                                   value="{{ old('reference', $payment->reference) }}">
                            @error('reference')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- reference_2 --}}
                        <div class="mb-3">
                            <label for="reference_2" class="form-label">Reference 2</label>
                            <textarea id="reference_2"
                                      name="reference_2"
                                      class="form-control @error('reference_2') is-invalid @enderror"
                                      rows="3">{{ old('reference_2', $payment->reference_2) }}</textarea>
                            @error('reference_2')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">
                                Save changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN: MagmaPaymentRequest + Approve --}}
        <div class="col-md-5">
            <div class="sticky-sidebar">
                @if($magma)
                    <div class="card mb-3">
                        <div class="card-header">
                            Magma payment request
                        </div>
                        <div class="card-body">
                            {{-- Tabs inside the card --}}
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
                            </ul>

                            <div class="tab-content">
                                {{-- General --}}
                                <div class="tab-pane fade show active" id="magma-general" role="tabpanel">
                                    <p><strong>External key:</strong> {{ $magma->external_key }}</p>
                                    <p><strong>Type:</strong> {{ $magma->external_type }}</p>
                                    <p><strong>Status:</strong> {{ $magma->external_status }}</p>

                                    <p><strong>Amount:</strong>
                                        {{ number_format($magma->amount / 100, 2, '.', ' ') }} {{ $magma->currency }}
                                    </p>

                                    <p><strong>Wallet ID:</strong> {{ $magma->wallet_id ?? '—' }}</p>
                                    <p><strong>Vendor:</strong> {{ $magma->vendor ?? '—' }}</p>
                                    <p><strong>Execution type:</strong> {{ $magma->payment_execution_type ?? '—' }}</p>
                                    <p><strong>Channel type:</strong> {{ $magma->payment_channel_type ?? '—' }}</p>

                                    <p><strong>Created at (Magma):</strong>
                                        {{ $magma->created_at_magma?->format('Y-m-d H:i') ?? '—' }}
                                    </p>
                                    <p><strong>Completed at (Magma):</strong>
                                        {{ $magma->completed_at_magma?->format('Y-m-d H:i') ?? '—' }}
                                    </p>

                                    <p><strong>Customer ID:</strong> {{ $magma->customer_id ?? '—' }}</p>
                                    <p><strong>Business profile ID:</strong> {{ $magma->business_profile_id ?? '—' }}</p>

                                    <hr>
                                    <p><strong>Reference:</strong> {{ $magma->reference ?? '—' }}</p>
                                    <p><strong>Reference 2:</strong> {{ $magma->reference_2 ?? '—' }}</p>
                                </div>

                                {{-- Payee --}}
                                <div class="tab-pane fade" id="magma-payee" role="tabpanel">
                                    <p><strong>Name:</strong> {{ $magma->payee_name ?? '—' }}</p>
                                    <p><strong>First name:</strong> {{ $magma->payee_firstName ?? '—' }}</p>
                                    <p><strong>Last name:</strong> {{ $magma->payee_lastName ?? '—' }}</p>

                                    <p><strong>IBAN:</strong> {{ $magma->payee_iban ?? '—' }}</p>
                                    <p><strong>Account holder:</strong> {{ $magma->payee_account_holder ?? '—' }}</p>
                                    <p><strong>Account number:</strong> {{ $magma->payee_account_number ?? '—' }}</p>

                                    <p><strong>Bank name:</strong> {{ $magma->payee_bank_name ?? '—' }}</p>
                                    <p><strong>Bank country:</strong> {{ $magma->payee_bank_country ?? '—' }}</p>
                                    <p><strong>SWIFT code:</strong> {{ $magma->payee_swift_code ?? '—' }}</p>
                                    <p><strong>Profile type:</strong> {{ $magma->payee_profile_type ?? '—' }}</p>

                                    <hr>
                                    <p><strong>Address country:</strong> {{ $magma->payee_address_country ?? '—' }}</p>
                                    <p><strong>Address city:</strong> {{ $magma->payee_address_city ?? '—' }}</p>
                                    <p><strong>Post code:</strong> {{ $magma->payee_address_post_code ?? '—' }}</p>
                                    <p><strong>Address line 1:</strong> {{ $magma->payee_address_line1 ?? '—' }}</p>
                                    <p><strong>Address line 2:</strong> {{ $magma->payee_address_line2 ?? '—' }}</p>
                                </div>

                                {{-- Payer --}}
                                <div class="tab-pane fade" id="magma-payer" role="tabpanel">
                                    <p><strong>Name:</strong> {{ $magma->payer_name ?? '—' }}</p>
                                    <p><strong>First name:</strong> {{ $magma->payer_firstName ?? '—' }}</p>
                                    <p><strong>Last name:</strong> {{ $magma->payer_lastName ?? '—' }}</p>

                                    <p><strong>IBAN:</strong> {{ $magma->payer_iban ?? '—' }}</p>
                                    <p><strong>Bank name:</strong> {{ $magma->payer_bank_name ?? '—' }}</p>
                                    <p><strong>Bank country:</strong> {{ $magma->payer_bank_country ?? '—' }}</p>
                                    <p><strong>Wallet ID:</strong> {{ $magma->payer_wallet_id ?? '—' }}</p>
                                    <p><strong>Profile type:</strong> {{ $magma->payer_profile_type ?? '—' }}</p>

                                    <hr>
                                    <p><strong>Address country:</strong> {{ $magma->payer_address_country ?? '—' }}</p>
                                    <p><strong>Address city:</strong> {{ $magma->payer_address_city ?? '—' }}</p>
                                    <p><strong>Post code:</strong> {{ $magma->payer_address_post_code ?? '—' }}</p>
                                    <p><strong>Address line 1:</strong> {{ $magma->payer_address_line1 ?? '—' }}</p>
                                    <p><strong>Address line 2:</strong> {{ $magma->payer_address_line2 ?? '—' }}</p>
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

                        @if( $payment->status === PaymentStatusEnum::ON_REVIEW->value )
                            <form action="{{ route('admin.payments.approve', $payment) }}"
                                  method="POST"
                                  onsubmit="return confirm('Send payment to IFX?')">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    Approve and send to IFX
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
