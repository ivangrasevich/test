@php
    use App\Enums\PaymentStatusEnum;use App\Models\Payment;

    /** @var Payment $payment */
    $magma              = $payment->magmaPaymentRequest;
    $beneficiaryAccount = $payment->beneficiaryAccount;
    $beneficiary        = $beneficiaryAccount?->beneficiary;
    $beneficiaryAddress = $beneficiary?->addresses->first();

    $canApprove = auth()->user()->can('payments_approve');

    $amountForBank = number_format($payment->amount / 100, 2, '.', ' ');

    $confirmAmount      = number_format($payment->amount / 100, 2, '.', ' ') . ' ' . $payment->currency;
    $confirmBeneficiary = '—';
    if ($beneficiary) {
        $confirmBeneficiary = $beneficiary->beneficiary_type === 'corporate'
            ? ($beneficiary->name ?? '—')
            : (trim(($beneficiary->first_names ?? '') . ' ' . ($beneficiary->last_name ?? '')) ?: '—');
    }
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

        .kv td {
            padding: .2rem 0;
            vertical-align: top;
        }

        .kv td:first-child {
            width: 38%;
            color: #6c757d;
        }

        .bank-payload .k {
            font-size: .90rem;
            color: #6c757d;
            margin-bottom: .2rem;
        }

        .bank-payload .v {
            font-size: clamp(1.05rem, 1vw + 0.85rem, 1rem);
            font-weight: 600;
            line-height: 1.25;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .bank-payload .item {
            margin-bottom: 0.7rem;
        }

        .bank-payload .item:last-child {
            margin-bottom: 0;
        }

        @media (max-width: 576px) {
            .bank-payload .v {
                font-size: 1.05rem;
            }
        }

    </style>
@endpush

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {

        function submitWithLoading(formEl, triggerBtn, loadingText) {
            triggerBtn.disabled = true;
            triggerBtn.innerHTML =
                '<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>' +
                (loadingText || 'Loading...');
            formEl.querySelectorAll('button').forEach(function (btn) { btn.disabled = true; });
            formEl.submit();
        }

        function showConfirm(options) {
            document.getElementById('action-confirm-title').textContent = options.title;
            document.getElementById('action-confirm-body').innerHTML    = options.body;

            const okBtn   = document.getElementById('action-confirm-ok');
            const baseText = options.okText || 'Yes, confirm';

            okBtn.className   = 'btn ' + (options.okClass || 'btn-danger');
            okBtn.textContent = baseText;
            okBtn.disabled    = false;
            okBtn.onclick = function () {
                $('#action-confirm-modal').modal('hide');
                options.onConfirm();
            };

            if (options.countdown) {
                let remaining = options.countdown;
                okBtn.disabled = true;

                const tick = function () {
                    okBtn.textContent = baseText + ' (' + remaining + ')';
                    remaining--;
                };

                tick();

                const timer = setInterval(function () {
                    if (remaining > 0) {
                        tick();
                    } else {
                        clearInterval(timer);
                        okBtn.disabled    = false;
                        okBtn.textContent = baseText;
                    }
                }, 1000);

                $('#action-confirm-modal').one('hidden.bs.modal', function () {
                    clearInterval(timer);
                });
            }

            $('#action-confirm-modal').modal('show');
        }

        // Update payment data
        const btnUpdate = document.getElementById('btn-update-payment');
        const formUpdate = btnUpdate ? btnUpdate.closest('form') : null;
        if (btnUpdate && formUpdate) {
            btnUpdate.addEventListener('click', function () {
                showConfirm({
                    title: 'Update Payment Data',
                    body:  '<p class="mb-1"><strong>Are you sure you want to update the payment reference and reason?</strong></p>' +
                           '<p class="text-warning mb-0">Make sure the updated values are correct before sending to bank.</p>',
                    okClass:   'btn-primary',
                    okText:    'Yes, update',
                    countdown: 3,
                    onConfirm: function () { submitWithLoading(formUpdate, btnUpdate, 'Updating...'); },
                });
            });
        }

        // Approve payment
        const btnApprove = document.getElementById('btn-approve');
        const formApprove = document.getElementById('form-approve');
        if (btnApprove && formApprove) {
            btnApprove.addEventListener('click', function () {
                showConfirm({
                    title: 'Approve Payment',
                    body:  '<p class="mb-2"><strong>Are you sure you want to approve and send this payment to the bank?</strong></p>' +
                           '<div class="alert alert-light border mb-2 py-2 px-3">' +
                               '<div><span class="text-muted">Amount:</span> <strong>{{ e($confirmAmount) }}</strong></div>' +
                               '<div><span class="text-muted">Beneficiary:</span> <strong>{{ e($confirmBeneficiary) }}</strong></div>' +
                           '</div>' +
                           '<p class="text-danger mb-0 small">This action will immediately submit the payment to the bank and cannot be undone.</p>',
                    okClass:   'btn-success',
                    okText:    'Yes, approve',
                    countdown: 3,
                    onConfirm: function () { submitWithLoading(formApprove, btnApprove, 'Approving...'); },
                });
            });
        }

        // Cancel payment
        const btnCancel = document.getElementById('btn-cancel-payment');
        const formCancel = document.getElementById('form-cancel-payment');
        if (btnCancel && formCancel) {
            btnCancel.addEventListener('click', function () {
                showConfirm({
                    title: 'Cancel Payment',
                    body:  '<p class="mb-1"><strong>Are you sure you want to cancel this payment?</strong></p>' +
                           '<p class="text-danger mb-0">This action cannot be undone. The payment will be permanently cancelled.</p>',
                    okClass:   'btn-danger',
                    okText:    'Yes, cancel payment',
                    countdown: 3,
                    onConfirm: function () { submitWithLoading(formCancel, btnCancel, 'Cancelling...'); },
                });
            });
        }

        // Mark as failed
        const btnFail = document.getElementById('btn-mark-failed');
        const formFail = document.getElementById('form-mark-failed');
        if (btnFail && formFail) {
            btnFail.addEventListener('click', function () {
                showConfirm({
                    title: 'Mark Payment as Failed',
                    body:  '<p class="mb-1"><strong>Are you sure you want to mark this payment as failed?</strong></p>' +
                           '<p class="text-danger mb-0">This action cannot be undone. The payment will be permanently blocked.</p>',
                    okClass:   'btn-danger',
                    okText:    'Yes, mark as failed',
                    countdown: 5,
                    onConfirm: function () { submitWithLoading(formFail, btnFail, 'Processing...'); },
                });
            });
        }
    });
</script>
@endpush

@section('content')

    @if(session('general_success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss="4000">
            {{ session('general_success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    {{-- Shared confirmation modal --}}
    <div class="modal fade" id="action-confirm-modal" tabindex="-1" role="dialog" aria-labelledby="action-confirm-title" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title" id="action-confirm-title">Confirm</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="action-confirm-body"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">No, go back</button>
                    <button type="button" class="btn btn-danger" id="action-confirm-ok">Yes, confirm</button>
                </div>
            </div>
        </div>
    </div>
    <div class="mb-3 mt-3">
        <a href="{{ route('admin.payments.index', ['group' => request('group', 'review')]) }}" class="btn btn-secondary">
            ← Back to list
        </a>
    </div>

    <h1>Payment #{{ $payment->id }}</h1>

    <div class="row">
        {{-- LEFT COLUMN --}}
        <div class="col-md-7">

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>General information</span>

                    @if($payment->status === PaymentStatusEnum::ON_REVIEW->value)
                        @can('payments_cancel')
                            <form id="form-cancel-payment" action="{{ route('admin.payments.bulkCancel') }}" method="POST" data-loading-form class="ml-auto">
                                @csrf
                                <input type="hidden" name="payment_ids[]" value="{{ $payment->id }}">
                                <button type="button" class="btn btn-sm btn-danger" id="btn-cancel-payment">
                                    Cancel payment
                                </button>
                            </form>
                        @endcan
                    @endif
                </div>

                <div class="card-body">
                    @php
                        $amount = number_format($payment->amount / 100, 2, '.', ' ');

                        $beneficiaryAccountId = $beneficiaryAccount?->account_id ?? '—';
                        $currency  = $payment->currency ?? '—';

                        $debtorName    = $magma?->payer_name ?? '—';
                        $payerIban     = $magma?->payer_iban ?? '—';
                        $debtorStreet  = $magma?->payer_address_street ?? '—';
                        $debtorCity    = $magma?->payer_address_city ?? '—';
                        $debtorPost    = $magma?->payer_address_post_code ?? '—';
                        $debtorCountry = $magma?->payer_address_country ?? '—';
                    @endphp

                    <div class="border rounded p-3 bank-payload">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="item">
                                    <div class="k">BeneficiaryAccountId</div>
                                    <div class="v">{{ $beneficiaryAccountId }}</div>
                                </div>

                                <div class="item">
                                    <div class="k">Amount / Currency</div>
                                    <div class="v">{{ $amount }} {{ $currency }}</div>
                                </div>

                                <div class="item">
                                    <div class="k">DebtorStreetName</div>
                                    <div class="v">{{ $debtorStreet }}</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="item">
                                    <div class="k">DebtorName</div>
                                    <div class="v">{{ $debtorName }}</div>
                                </div>

                                <div class="item">
                                    <div class="k">DebtorIdentificationNumber</div>
                                    <div class="v">{{ $payerIban }}</div>
                                </div>

                                <div class="item">
                                    <div class="k">DebtorCity / PostCode / Country</div>
                                    <div class="v">
                                        {{ $debtorCity }} <span class="mx-1">·</span> {{ $debtorPost }} <span
                                            class="mx-1">·</span> {{ $debtorCountry }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="mt-4">
                        <form
                            action="{{ route('admin.payments.payment.update', $payment) }}"
                            method="POST"
                            data-loading-form
                        >
                            @csrf
                            @method('PUT')

                            {{-- Reference + Reason --}}
                            <div class="row g-2 mb-2">
                                {{-- Payment reference --}}
                                <div class="col-md-8">
                                    <label class="form-label mb-1">
                                        <strong>Payment reference</strong>
                                    </label>

                                    <input
                                        type="text"
                                        name="full_reference"
                                        class="form-control @error('full_reference') is-invalid @enderror"
                                        value="{{ old('full_reference', $payment->full_reference) }}"
                                    >

                                    @error('full_reference')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Payment reason --}}
                                <div class="col-md-4">
                                    <label class="form-label mb-1">
                                        <strong>Payment reason</strong>
                                    </label>

                                    <input
                                        type="text"
                                        name="payment_reason"
                                        class="form-control @error('payment_reason') is-invalid @enderror"
                                        placeholder="e.g. GDE"
                                        value="{{ old('payment_reason', $payment->payment_reason) }}"
                                    >

                                    @error('payment_reason')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Status + Submit --}}
                            @php
                                $canEditPayment = in_array($payment->status, [
                                    \App\Enums\PaymentStatusEnum::ON_REVIEW->value,
                                    \App\Enums\PaymentStatusEnum::BANK_ERROR->value,
                                ], true);
                            @endphp
                            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-muted">Payment status:</span>
                                    <span style="font-size: 1.2rem;">
                    @include('admin.views.bank.payments.partials._status_badge', ['status' => $payment->status])
                </span>
                                </div>

                                @if($canEditPayment)
                                    <button type="button"
                                            class="btn btn-primary px-4"
                                            id="btn-update-payment"
                                            data-loading-text="Updating...">
                                        Update
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>{{-- /mt-4 --}}

                    <hr class="my-3">
                    <div class="d-flex justify-content-between text-muted">
                        <div>Actioned by: <strong class="text-body">{{ $payment->approvedBy?->name ?? '—' }}</strong></div>
                        <div>Actioned at: <strong class="text-body">{{ $payment->approved_at?->format('Y-m-d H:i') ?? '—' }}</strong></div>
                    </div>
                </div>
            </div>

            {{-- Beneficiary info + inline form --}}
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Beneficiary</span>

                    @if(PaymentStatusEnum::from($payment->status)->isMarkableAsFailed())
                        @can('payments_cancel')
                            <form id="form-mark-failed" action="{{ route('admin.payments.markAsFailed', $payment) }}" method="POST" class="ml-auto">
                                @csrf
                                <button type="button" class="btn btn-sm btn-danger" id="btn-mark-failed">
                                    Mark as failed
                                </button>
                            </form>
                        @endcan
                    @endif
                </div>
                <div class="card-body">
                    <p><strong>Provider:</strong> {{ $beneficiary?->provider ?? '—' }}</p>
                    <p><strong>Type:</strong> {{ $beneficiary?->beneficiary_type ?? '—' }}</p>

                    @if($beneficiary?->beneficiary_type === 'corporate')
                        <p><strong>Beneficiary name:</strong> {{ $beneficiary->name }}</p>
                    @elseif($beneficiary?->beneficiary_type === 'individual')
                        <p><strong>First names:</strong> {{ $beneficiary->first_names }}</p>
                        <p><strong>Last name:</strong> {{ $beneficiary->last_name }}</p>
                    @endif

                    <p><strong>Unique reference:</strong> {{ $beneficiary?->unique_reference ?? '—' }}</p>
                    <p><strong>Status:</strong> {{ $beneficiary?->status ?? '—' }}</p>
                </div>
            </div>

            {{-- Beneficiary account info (readonly) --}}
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
        </div>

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
                                        Beneficiary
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
                    @include('admin.views.bank.payments.partials._errors', ['magma' => $magma])
                @else
                    <div class="sticky-sidebar">
                        <div class="alert alert-warning">
                            Magma payment request is not attached to this payment.
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header">
                        Actions
                    </div>
                    <div class="card-body">
                        <p class="mb-0">
                            Current status: <strong>{{ $payment->status }}</strong>
                        </p>
                        <small class="text-muted">
                            Payment can be approved or cancelled only in <strong>on_review</strong> status.
                        </small>

                        @if($payment->status === PaymentStatusEnum::ON_REVIEW->value)
                            <div class="mt-3 d-flex justify-content-end">
                                <form id="form-approve" action="{{ route('admin.payments.bulkApprove') }}" method="POST" data-loading-form>
                                    @csrf
                                    <input type="hidden" name="payment_ids[]" value="{{ $payment->id }}">
                                    <input type="hidden" name="redirect_back" value="1">

                                    <button type="button"
                                            class="btn btn-success"
                                            id="btn-approve"
                                            @disabled(!$canApprove)>
                                        Approve
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="mt-3 d-flex justify-content-end">
                                <button type="button" class="btn btn-secondary btn-sm" disabled>
                                    Approve
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
