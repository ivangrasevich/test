@php use App\Enums\PaymentStatusEnum; @endphp
@php
    @endphp

@extends('admin.layouts.master')

@push('styles')
    <style>
        .payments-table td,
        .payments-table th {
            vertical-align: middle;
        }

        .payments-table .text-nowrap {
            white-space: nowrap;
        }

        .payments-table .col-created {
            width: 130px;
        }

        .payments-table .col-type,
        .payments-table .col-status,
        .payments-table .col-ifx-status,
        .payments-table .col-currency {
            white-space: nowrap;
            width: 1%;
        }

        .payments-table .col-amount {
            width: 110px;
        }

        .payments-table .col-actions {
            width: 170px;
        }

        @media (max-width: 767.98px) {
            .payments-table td,
            .payments-table th {
                font-size: 12px;
                padding: .35rem .5rem;
            }

            .payments-table .col-provider {
                display: none;
            }

            .payments-table .col-iban {
                display: none;
            }
        }
    </style>
@endpush

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Payments</h1>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.payments.index') }}">
                <div class="row">
                    {{-- Status --}}
                    <div class="col-md-3 mb-2">
                        <label for="status" class="form-label">Status</label>
                        <select name="status"
                                id="status"
                                class="form-control">
                            <option value="">Any</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}"
                                    {{ ($filters['status'] ?? null) === $status->value ? 'selected' : '' }}>
                                    {{ $status->value }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Beneficiary name (точное совпадение) --}}
                    <div class="col-md-4 mb-2">
                        <label for="beneficiary_name" class="form-label">Beneficiary name</label>
                        <input type="text"
                               name="beneficiary_name"
                               id="beneficiary_name"
                               class="form-control"
                               placeholder="Exact beneficiary name"
                               value="{{ $filters['beneficiary_name'] ?? '' }}">
                    </div>

                    {{-- IBAN (точное совпадение) --}}
                    <div class="col-md-3 mb-2">
                        <label for="iban" class="form-label">IBAN</label>
                        <input type="text"
                               name="iban"
                               id="iban"
                               class="form-control"
                               placeholder="Exact IBAN"
                               value="{{ $filters['iban'] ?? '' }}">
                    </div>

                    <div class="col-md-2 mb-2 d-flex align-items-end justify-content-end">
                        <button type="submit" class="btn btn-primary mr-2">
                            Apply
                        </button>
                        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    @if($payments->isEmpty())
        <p>No outgoing payments.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-bordered mb-0 payments-table">
                <thead>
                <tr>
                    <th class="text-nowrap col-created">Created at</th>
                    <th class="col-type">Type</th>
                    <th class="col-status">Status</th>
                    <th class="text-nowrap col-ifx-status">IFX status</th>
                    <th class="text-right text-nowrap col-amount">Amount</th>
                    <th class="col-currency">Cur.</th>
                    <th>Beneficiary</th>
                    <th class="d-none d-md-table-cell col-provider">Provider</th>
                    <th class="d-none d-lg-table-cell text-nowrap col-iban">IBAN</th>
                    <th class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach($payments as $payment)
                    <tr>
                        <td class="text-nowrap col-created">
                            {{ $payment->created_at?->format('Y-m-d H:i') }}
                        </td>

                        <td class="col-type">{{ $payment->type }}</td>
                        <td class="col-status">{{ $payment->status }}</td>

                        <td class="col-ifx-status">
                            {{ $payment->ifx_status ?? '—' }}
                        </td>

                        {{-- amount in minor units, без переносов --}}
                        <td class="text-right text-nowrap col-amount">
                            {!! str_replace(
                                ' ',
                                '&nbsp;',
                                number_format($payment->amount / 100, 2, '.', ' ')
                            ) !!}
                        </td>

                        <td class="col-currency">{{ $payment->currency }}</td>

                        <td>
                            {{ optional($payment->beneficiaryAccount?->beneficiary)->name ?? '—' }}
                        </td>

                        <td class="d-none d-md-table-cell col-provider">
                            {{ optional($payment->beneficiaryAccount?->beneficiary)->provider ?? '—' }}
                        </td>

                        <td class="d-none d-lg-table-cell text-nowrap col-iban">
                            {{ $payment->beneficiaryAccount?->iban ?? '—' }}
                        </td>

                        <td class="col-actions">
                            <a href="{{ route('admin.payments.edit', $payment) }}"
                               class="btn btn-sm btn-primary mb-1">
                                Open
                            </a>

                            @if($payment->status === PaymentStatusEnum::ON_REVIEW->value)
                                <form action="{{ route('admin.payments.approve', $payment) }}"
                                      method="POST"
                                      class="d-inline">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-sm btn-success mb-1 ml-2"
                                            onclick="return confirm('Send payment to IFX?')">
                                        Approve
                                    </button>
                                </form>
                            @else
                                <button type="button"
                                        class="btn btn-sm btn-secondary mb-1 ml-2"
                                        disabled
                                        title="Payment cannot be sent to IFX in this status">
                                    Approve
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $payments->links() }}
        </div>
    @endif
@endsection
