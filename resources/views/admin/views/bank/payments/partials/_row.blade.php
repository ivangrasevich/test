@php
    use App\Enums\PaymentStatusEnum;use App\Models\Payment;

    /** @var Payment $payment */
    $beneficiaryAccount = $payment->beneficiaryAccount;
    $beneficiary = $beneficiaryAccount?->beneficiary;
    $isOnReview = $payment->status === PaymentStatusEnum::ON_REVIEW->value;
@endphp

<tr class="text-nowrap">
    @if($currentGroup !== 'processed')
    <td>
        <input type="checkbox"
               class="js-payment-checkbox"
               id="payment-cb-{{ $payment->id }}"
               name="payment_ids[]"
               value="{{ $payment->id }}"
               form="bulk-actions"
            @disabled(!$isOnReview)>
    </td>
    @endif
    <td>{{ $payment->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
    <td>{{ $payment->magmaPaymentRequest->transaction_id }}</td>

    <td>
        @include('admin.views.bank.payments.partials._status_badge', ['status' => $payment->status])
    </td>

    <td class="d-none d-xl-table-cell">
        @if($payment->bank_status)
            <span class="badge bg-light text-muted">{{ $payment->bank_status }}</span>
        @else
            —
        @endif
    </td>

    <td class="text-end">{{ number_format($payment->amount / 100, 2, '.', ' ') }}</td>
    <td>{{ $payment->currency }}</td>

    <td class="d-none d-lg-table-cell">
        <span class="truncate col-truncate d-inline-block" title="{{ $beneficiary?->name ?? '' }}">
            {{ $beneficiary?->name ?? '—' }}
        </span>
    </td>

    <td class="d-none d-xl-table-cell">{{ $beneficiary?->provider ?? '—' }}</td>

    <td>
        <span class="truncate d-inline-block" title="{{ $beneficiaryAccount?->iban ?? '' }}">
            {{ $beneficiaryAccount?->iban ?? '—' }}
        </span>
    </td>

    <td class="d-none d-xl-table-cell">
        <span class="truncate d-inline-block" title="{{ $beneficiaryAccount?->account_number ?? '' }}">
            {{ $beneficiaryAccount?->account_number ?? '—' }}
        </span>
    </td>

    <td class="text-end">
        <a href="{{ route('admin.payments.edit', $payment) }}?group={{ $currentGroup }}"
           class="btn btn-sm btn-outline-primary">
            Open
        </a>
    </td>
</tr>
