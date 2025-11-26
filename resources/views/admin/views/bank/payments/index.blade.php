@php
    use App\Enums\PaymentStatusEnum;
@endphp

@extends('admin.layouts.master')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Payments</h1>
    </div>

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-3" id="paymentsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link active"
               id="outgoing-tab"
               data-toggle="tab"
               href="#outgoing"
               role="tab"
               aria-controls="outgoing"
               aria-selected="true">
                PAYOUT
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link"
               id="incoming-tab"
               data-toggle="tab"
               href="#incoming"
               role="tab"
               aria-controls="incoming"
               aria-selected="false">
                PAYIN
            </a>
        </li>
    </ul>

    <div class="tab-content" id="paymentsTabsContent">
        {{-- Outgoing payments --}}
        <div class="tab-pane fade show active"
             id="outgoing"
             role="tabpanel"
             aria-labelledby="outgoing-tab">

            @if($outgoingPayments->isEmpty())
                <p>No outgoing payments.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered mb-0">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Created at</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>IFX status</th>
                            <th>Amount</th>
                            <th>Currency</th>
                            <th>Beneficiary</th>
                            <th>Provider</th>
                            <th>Beneficiary account iban</th>
                            <th style="width: 160px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($outgoingPayments as $payment)
                            <tr>
                                <td>{{ $payment->id }}</td>
                                <td>{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                                <td>{{ $payment->type }}</td>
                                <td>{{ $payment->status }}</td>
                                <td>{{ $payment->ifx_status ?? '—' }}</td>

                                {{-- amount in minor units --}}
                                <td>{{ number_format($payment->amount / 100, 2, '.', ' ') }}</td>
                                <td>{{ $payment->currency }}</td>

                                <td>
                                    {{ optional($payment->beneficiaryAccount?->beneficiary)->name ?? '—' }}
                                </td>
                                <td>{{ optional($payment->beneficiaryAccount?->beneficiary)->provider }}</td>

                                <td>
                                    {{ $payment->beneficiaryAccount?->account_number
                                        ?? $payment->beneficiaryAccount?->iban
                                        ?? '—' }}
                                </td>

                                <td>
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
                                                class="btn btn-sm btn-secondary"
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
            @endif
        </div>

        {{-- Incoming payments --}}
        <div class="tab-pane fade"
             id="incoming"
             role="tabpanel"
             aria-labelledby="incoming-tab">

            @if($incomingPayments->isEmpty())
                <p>No incoming payments.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-bordered mb-0">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Created at</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>IFX status</th>
                            <th>Amount</th>
                            <th>Currency</th>
                            <th>Beneficiary</th>
                            <th>Beneficiary account</th>
                            <th style="width: 160px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($incomingPayments as $payment)
                            <tr>
                                <td>{{ $payment->id }}</td>
                                <td>{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                                <td>{{ $payment->type }}</td>
                                <td>{{ $payment->status }}</td>
                                <td>{{ $payment->ifx_status ?? '—' }}</td>

                                <td>{{ number_format($payment->amount / 100, 2, '.', ' ') }}</td>
                                <td>{{ $payment->currency }}</td>

                                <td>
                                    {{ optional($payment->beneficiaryAccount?->beneficiary)->name ?? '—' }}
                                </td>
                                <td>
                                    {{ $payment->beneficiaryAccount?->account_number
                                        ?? $payment->beneficiaryAccount?->iban
                                        ?? '—' }}
                                </td>

                                <td>
                                    <a href="{{ route('admin.payments.edit', $payment) }}"
                                       class="btn btn-sm btn-primary">
                                        Open
                                    </a>
                                    {{-- обычно входящие не «аппрувят» в IFX, поэтому без кнопки --}}
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
