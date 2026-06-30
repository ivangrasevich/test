@php
    use App\Enums\PaymentStatusEnum;

        $class = match ($status) {
            PaymentStatusEnum::ON_REVIEW->value,PaymentStatusEnum::BANK_ERROR->value => 'badge bg-warning text-dark',
            PaymentStatusEnum::FAILED->value => 'badge bg-danger',
            PaymentStatusEnum::NEW->value, PaymentStatusEnum::PREPARING->value => 'badge bg-secondary',
            PaymentStatusEnum::APPROVED->value => 'badge bg-info text-dark',
            PaymentStatusEnum::PROCESSING_AGENT->value => 'badge bg-warning text-dark',
            PaymentStatusEnum::CREATED_IN_BANK->value => 'badge bg-primary',
            PaymentStatusEnum::COMPLETED->value => 'badge bg-success',
            PaymentStatusEnum::CANCELLED->value => 'badge bg-dark',
            default => 'badge bg-light text-dark',
        };
@endphp

<span class="{{ $class }}">{{ $status }}</span>
