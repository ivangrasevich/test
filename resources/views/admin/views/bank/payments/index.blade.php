@php
    use App\Enums\PaymentStatusEnum;
    use App\Models\Payment;
    use Illuminate\Pagination\Paginator;

    /** @var Paginator|Payment[] $payments */
    /** @var array<string, mixed> $filters */
    /** @var string $group */
    /** @var PaymentStatusEnum[] $groupStatuses */

    $currentGroup = $group ?? 'review';
@endphp

@extends('admin.layouts.master')

@push('css')
    <style>
        .payments-header {
            margin-top: 1.5rem;
            margin-bottom: 1rem;
        }

        .payments-tabs {
            border: none;
            margin-bottom: 1.25rem;
        }

        .payments-tabs .nav-link {
            border-radius: 999px;
            padding: 0.35rem 1.1rem;
            margin-right: 0.4rem;
            border: 1px solid transparent;
            background-color: #f5f5f5;
            color: #555;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.15s ease-in-out;
        }

        .payments-tabs .nav-link:hover {
            background-color: #e9ecef;
            color: #333;
            text-decoration: none;
        }

        .payments-tabs .nav-link:focus {
            outline: none;
            box-shadow: 0 0 0 0.12rem rgba(13, 110, 253, 0.25);
        }

        .payments-filters-card .card-body {
            padding: 0.75rem 1rem;
        }

        .payments-filters-label {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6c757d;
        }

        .payments-filters-row .form-group {
            margin-bottom: 0.5rem;
        }

        .payments-filters-row .form-label {
            font-size: 0.8rem;
            margin-bottom: 0.1rem;
        }

        .payments-table thead th {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6c757d;
            border-top: none;
        }

        .payments-table tbody td {
            vertical-align: middle;
            font-size: 0.88rem;
        }

        .payments-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.35rem; /* расстояние между кнопками */
        }
    </style>
@endpush

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center payments-header">
        <div>
            <h1 class="mb-0">Payments</h1>
            <small class="text-muted">
                Review and manage outgoing payments
            </small>
        </div>
    </div>

    {{-- Tabs: review / processed --}}
    <ul class="nav nav-pills payments-tabs">
        <li class="nav-item">
            <a class="nav-link {{ $currentGroup === 'review' ? 'active' : '' }}"
               href="{{ route('admin.payments.index', array_merge(request()->except('page'), ['group' => 'review'])) }}">
                To review / Failed
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $currentGroup === 'processed' ? 'active' : '' }}"
               href="{{ route('admin.payments.index', array_merge(request()->except('page'), ['group' => 'processed'])) }}">
                Processed
            </a>
        </li>
    </ul>

    {{-- Filters (компактные) --}}
    <div class="card mb-3 payments-filters-card">
        <div class="card-body">
            <div class="payments-filters-label mb-2">
                Filters
            </div>

            <form method="GET" action="{{ route('admin.payments.index') }}">
                <input type="hidden" name="group" value="{{ $currentGroup }}">

                <div class="row payments-filters-row">
                    {{-- Status --}}
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-control form-control-sm">
                                <option value="">Any</option>
                                @foreach ($groupStatuses as $statusEnum)
                                    <option value="{{ $statusEnum->value }}"
                                        {{ ($filters['status'] ?? '') === $statusEnum->value ? 'selected' : '' }}>
                                        {{ $statusEnum->value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Beneficiary name --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="beneficiary_name" class="form-label">Beneficiary</label>
                            <input type="text"
                                   name="beneficiary_name"
                                   id="beneficiary_name"
                                   class="form-control form-control-sm"
                                   placeholder="Name"
                                   value="{{ $filters['beneficiary_name'] ?? '' }}">
                        </div>
                    </div>

                    {{-- IBAN --}}
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="iban" class="form-label">IBAN</label>
                            <input type="text"
                                   name="iban"
                                   id="iban"
                                   class="form-control form-control-sm"
                                   placeholder="Exact IBAN"
                                   value="{{ $filters['iban'] ?? '' }}">
                        </div>
                    </div>

                    {{-- Buttons --}}
                    <div class="col-md-2 d-flex align-items-end justify-content-end">
                        <div>
                            <button type="submit" class="btn btn-sm btn-primary me-1">
                                Apply
                            </button>

                            <a href="{{ route('admin.payments.index', ['group' => $currentGroup]) }}"
                               class="btn btn-sm btn-light border">
                                Reset
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive mb-0">
                <table class="table table-striped mb-0 payments-table">
                    <thead>
                    <tr>
                        <th>Created at</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>STATUS (BANK)</th>
                        <th class="text-end">Amount</th>
                        <th>Cur.</th>
                        <th>Beneficiary</th>
                        <th>Provider</th>
                        <th>IBAN</th>
                        <th class="text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($payments as $payment)
                        @php
                            $beneficiaryAccount = $payment->beneficiaryAccount;
                            $beneficiary = $beneficiaryAccount?->beneficiary;

                            $rowClass = '';
                            if ($payment->status === PaymentStatusEnum::FAILED->value) {
                                $rowClass = 'payments-row--failed';
                            } elseif ($payment->status === PaymentStatusEnum::ON_REVIEW->value) {
                                $rowClass = 'payments-row--on-review';
                            }

                            $statusBadgeClass = match ($payment->status) {
                                PaymentStatusEnum::ON_REVIEW->value   => 'badge bg-warning text-dark',
                                PaymentStatusEnum::FAILED->value      => 'badge bg-danger',
                                PaymentStatusEnum::NEW->value,
                                PaymentStatusEnum::PREPARING->value   => 'badge bg-secondary',
                                PaymentStatusEnum::APPROVED->value    => 'badge bg-info text-dark',
                                PaymentStatusEnum::CREATED_ON_IFX->value => 'badge bg-primary',
                                PaymentStatusEnum::COMPLETED->value   => 'badge bg-success',
                                PaymentStatusEnum::CANCELLED->value   => 'badge bg-dark',
                                default                                => 'badge bg-light text-dark',
                            };
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td>{{ $payment->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $payment->type }}</td>
                            <td>
                                <span class="{{ $statusBadgeClass }}">
                                    {{ $payment->status }}
                                </span>
                            </td>
                            <td>
                                @if($payment->ifx_status)
                                    <span class="badge bg-light text-muted">
                                        {{ $payment->ifx_status }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end">
                                {{ number_format($payment->amount / 100, 2, '.', ' ') }}
                            </td>
                            <td>{{ $payment->currency }}</td>
                            <td>{{ $beneficiary?->name ?? '—' }}</td>
                            <td>{{ $beneficiary?->provider ?? '—' }}</td>
                            <td>{{ $beneficiaryAccount?->iban ?? '—' }}</td>
                            <td class="text-right">
                                <div class="payments-actions">
                                    <a href="{{ route('admin.payments.edit', $payment) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Open
                                    </a>

                                    {{-- Approve / Cancel только в ON_REVIEW --}}
                                    @if($payment->status === PaymentStatusEnum::ON_REVIEW->value)
                                        <form
                                            action="{{ route('admin.payments.approve', $payment) }}"
                                            method="POST"
                                            data-loading-form
                                        >
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success" data-loading-text="Approving...">
                                                Approve
                                            </button>
                                        </form>


                                        <form action="{{ route('admin.payments.cancel', $payment) }}"
                                              method="POST"
                                              onsubmit="return confirm('Cancel this payment?')">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">
                                                Cancel
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted">
                                No payments found.
                            </td>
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
@endsection
