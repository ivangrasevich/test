<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use App\DTOs\Payment\UpdateBeneficiaryAccountDataDTO;

class UpdatePaymentUseCase
{
    public function execute(Payment $payment, UpdateBeneficiaryAccountDataDTO $dto): void
    {
        $payment->full_reference = $dto->full_reference;
        $payment->payment_reason = $dto->payment_reason;
        $payment->save();

        $payment->status = PaymentStatusEnum::ON_REVIEW->value;
        $payment->save();
    }
}
