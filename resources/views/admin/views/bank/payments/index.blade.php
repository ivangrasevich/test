@php
    use App\Models\Payment;
    use Illuminate\Pagination\Paginator;

    /** @var Paginator|Payment[] $payments */
    $currentGroup = $group ?? 'review';

    $canApprove = auth()->user()->can('payments_approve');
    $canCancel  = auth()->user()->can('payments_cancel');
@endphp

@extends('admin.layouts.master')

@push('css')
    <style>
        .payments-page .table td, .payments-page .table th {
            vertical-align: middle;
        }

        .payments-page .table thead th {
            font-size: .78rem;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #6c757d;
        }

        .payments-page .table-responsive {
            overflow-x: auto;
        }

        .payments-page .sticky-head thead th {
            position: sticky;
            top: 0;
            background: #fff;
            z-index: 2;
        }
    </style>
@endpush

@push('js')
    <script>
        (() => {
            const form = document.getElementById('bulk-actions');
            if (!form) return;

            const approveBtn = document.getElementById('btn-bulk-approve');
            const cancelBtn  = document.getElementById('btn-bulk-cancel');
            const countEl    = document.getElementById('selected-count');
            const selectAll  = document.getElementById('select-all');

            const boxes = () => Array.from(document.querySelectorAll('.js-payment-checkbox'));
            const canApprove = approveBtn?.dataset?.can === '1';
            const canCancel  = cancelBtn?.dataset?.can === '1';

            const setEnabled = () => {
                const active = boxes().filter(cb => !cb.disabled);
                const selected = active.filter(cb => cb.checked).length;

                countEl.textContent = selected;

                const enable = selected > 0;
                if (approveBtn) approveBtn.disabled = !(enable && canApprove);
                if (cancelBtn)  cancelBtn.disabled  = !(enable && canCancel);

                if (!selectAll) return;
                if (active.length === 0) { selectAll.checked = false; selectAll.indeterminate = false; return; }

                selectAll.indeterminate = selected > 0 && selected < active.length;
                selectAll.checked = selected === active.length;
            };

            const setLoading = (btn, text) => {
                btn.dataset.originalHtml ??= btn.innerHTML;
                btn.innerHTML =
                    `<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>${text}`;

                if (approveBtn) approveBtn.disabled = true;
                if (cancelBtn)  cancelBtn.disabled  = true;
                if (selectAll)  selectAll.disabled  = true;
            };

            document.addEventListener('change', (e) => {
                if (e.target?.classList?.contains('js-payment-checkbox')) setEnabled();

                if (e.target === selectAll) {
                    boxes().forEach(cb => { if (!cb.disabled) cb.checked = selectAll.checked; });
                    setEnabled();
                }
            });

            let cancelConfirmed = false;

            form.addEventListener('submit', (e) => {
                const submitter = e.submitter;

                if (submitter?.id === 'btn-bulk-cancel' && !cancelConfirmed) {
                    e.preventDefault();
                    $('#bulk-cancel-modal').modal('show');
                    return;
                }

                const btn = (submitter && (submitter.id === 'btn-bulk-cancel'))
                    ? submitter
                    : (approveBtn || cancelBtn);

                if (btn) setLoading(btn, btn.dataset.loadingText || 'Loading...');
            });

            const cancelConfirmOk = document.getElementById('cancel-confirm-ok');

            $('#bulk-cancel-modal').on('show.bs.modal', function () {
                if (!cancelConfirmOk) return;
                const baseText = 'Yes, cancel payments';
                let remaining = 3;
                cancelConfirmOk.disabled = true;
                cancelConfirmOk.textContent = baseText + ' (' + remaining + ')';
                remaining--;

                const timer = setInterval(function () {
                    if (remaining > 0) {
                        cancelConfirmOk.textContent = baseText + ' (' + remaining + ')';
                        remaining--;
                    } else {
                        clearInterval(timer);
                        cancelConfirmOk.disabled = false;
                        cancelConfirmOk.textContent = baseText;
                    }
                }, 1000);

                $('#bulk-cancel-modal').one('hidden.bs.modal', function () {
                    clearInterval(timer);
                    cancelConfirmOk.disabled = false;
                    cancelConfirmOk.textContent = baseText;
                });
            });

            cancelConfirmOk?.addEventListener('click', () => {
                cancelConfirmed = true;
                $('#bulk-cancel-modal').modal('hide');
                cancelBtn?.click();
            });

            setEnabled();
        })();
    </script>

@endpush


@section('content')
    <div class="payments-page">

        @include('admin.views.bank.payments.partials.flash') {{-- вынеси success/error в один partial, если хочешь --}}

        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h1 class="mb-1">Payments</h1>
                <div class="text-muted">Review and manage outgoing payments</div>
            </div>
        </div>

        @include('admin.views.bank.payments.partials._tabs', ['currentGroup' => $currentGroup])
        @include('admin.views.bank.payments.partials._filters', [
            'currentGroup' => $currentGroup,
            'filters' => $filters,
            'groupStatuses' => $groupStatuses,
        ])

        @if($currentGroup !== 'processed')
        {{-- Bulk cancel confirmation modal --}}
        <div class="modal fade" id="bulk-cancel-modal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Cancel Payments</h5>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-1"><strong>Are you sure you want to cancel the selected payments?</strong></p>
                        <p class="text-danger mb-0">This action cannot be undone. The selected payments will be permanently cancelled and the customers will be notified.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">No, go back</button>
                        <button type="button" class="btn btn-danger" id="cancel-confirm-ok">Yes, cancel payments</button>
                    </div>
                </div>
            </div>
        </div>

        <form id="bulk-actions" method="POST" class="mb-3">
            @csrf
            <input type="hidden" name="group" value="{{ $currentGroup }}">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
            <input type="hidden" name="beneficiary_name" value="{{ $filters['beneficiary_name'] ?? '' }}">
            <input type="hidden" name="iban" value="{{ $filters['iban'] ?? '' }}">
            <input type="hidden" name="account_number" value="{{ $filters['account_number'] ?? '' }}">
            <input type="hidden" name="transaction_id" value="{{ $filters['transaction_id'] ?? '' }}">

            <div class="card">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                    <div class="d-flex flex-wrap align-items-center">
                        <div class="mr-3 text-muted">
                            Selected: <span id="selected-count">0</span>
                        </div>

                        {{-- Approve from list disabled: approve only inside the payment --}}
                        {{-- <button type="submit"
                                class="btn btn-sm btn-success mr-2"
                                id="btn-bulk-approve"
                                formaction="{{ route('admin.payments.bulkApprove') }}"
                                data-loading-text="Approving..."
                                data-can="{{ $canApprove ? 1 : 0 }}"
                                @unless($canApprove) disabled @endunless>
                            Approve
                        </button> --}}

                        <button type="submit"
                                class="btn btn-sm btn-outline-danger"
                                id="btn-bulk-cancel"
                                formaction="{{ route('admin.payments.bulkCancel') }}"
                                data-loading-text="Cancelling..."
                                data-can="{{ $canCancel ? 1 : 0 }}"
                                @unless($canCancel) disabled @endunless>
                            Cancel
                        </button>

                    </div>

                    <div class="text-muted fw-medium">
                        Select payments in the table
                    </div>
                </div>
            </div>
        </form>
        @endif

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0 sticky-head">
                        <thead>
                        <tr class="text-nowrap">
                            @if($currentGroup !== 'processed')
                            <th style="width: 36px;">
                                <input type="checkbox" id="select-all">
                            </th>
                            @endif
                            <th style="width: 140px;">Created</th>
                            <th>Transaction ID</th>
                            <th style="width: 140px;">Status</th>
                            <th class="d-none d-xl-table-cell" style="width: 160px;">Bank status</th>
                            <th class="text-end" style="width: 120px;">Amount</th>
                            <th style="width: 70px;">Cur.</th>
                            <th class="d-none d-lg-table-cell">Beneficiary</th>
                            <th class="d-none d-xl-table-cell" style="width: 120px;">Provider</th>
                            <th class="text-nowrap">IBAN</th>
                            <th class="d-none d-xl-table-cell text-nowrap">Acc. #</th>
                            <th class="text-end" style="width: 90px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($payments as $payment)
                            @include('admin.views.bank.payments.partials._row', ['payment' => $payment, 'currentGroup' => $currentGroup])
                        @empty
                            <tr>
                                <td colspan="{{ $currentGroup === 'processed' ? 11 : 12 }}" class="text-center text-muted py-4">No payments found.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($payments->hasPages())
                <div class="card-footer">
                    <nav class="d-flex justify-content-center">
                        {{ $payments->links('pagination::simple-bootstrap-5') }}
                    </nav>
                </div>
            @endif
        </div>
    </div>
@endsection
