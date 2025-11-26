@php use App\Enums\PaymentStatusEnum; @endphp
@extends('admin.layouts.master')

@section('content')
    <div class="mb-3, mt-3">
        <a href="{{ route('admin.payments.index') }}" class="btn btn-secondary">
            ← Back to list
        </a>
    </div>

    <h1>Payment #{{ $payment->id }}</h1>

    {{-- Read-only payment information --}}
    <div class="card mb-4">
        <div class="card-header">
            General information
        </div>
        <div class="card-body">
            <p><strong>Status:</strong> {{ $payment->status }}</p>
            <p><strong>Magma Payment Request ID:</strong> {{ $payment->magma_payment_request_id }}</p>
            <p><strong>IFX Payment ID:</strong> {{ $payment->ifx_payment_id ?? '—' }}</p>
            <p><strong>IFX Batch ID:</strong> {{ $payment->ifx_batch_id ?? '—' }}</p>

            <p><strong>Beneficiary:</strong>
                {{ optional($payment->beneficiaryAccount?->beneficiary)->name ?? '—' }}
            </p>
            <p><strong>Beneficiary account:</strong>
                {{ $payment->beneficiaryAccount?->account_number ?? '—' }}
            </p>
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
            <form action="{{ route('admin.payments.update', $payment) }}"
                  method="POST">
                @csrf
                @method('PUT')

                {{-- amount (major units) --}}
                <div class="mb-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="text"
                           id="amount"
                           name="amount"
                           class="form-control @error('amount') is-invalid @enderror"
                           value="{{ old('amount', $payment->amount !== null ? $payment->amount / 100 : null) }}"
                    >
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
                           maxlength="3"
                    >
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
                           value="{{ old('reference', $payment->reference) }}"
                    >
                    @error('reference')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- full_reference --}}
                <div class="mb-3">
                    <label for="full_reference" class="form-label">Full reference</label>
                    <textarea id="full_reference"
                              name="full_reference"
                              class="form-control @error('full_reference') is-invalid @enderror"
                              rows="3">{{ old('full_reference', $payment->full_reference) }}</textarea>
                    @error('full_reference')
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

    {{-- Approve block (separate form, so no nested forms) --}}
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
                    Payment can be sent to IFX only in <strong>{{ 'on_review' }}</strong>  statuses.
                </small>
            </div>

            @if(
                $payment->status === PaymentStatusEnum::ON_REVIEW->value
                || $payment->status === PaymentStatusEnum::FAILED->value
            )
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
@endsection
