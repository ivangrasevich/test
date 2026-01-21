<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\DTOs\Payment\UpdateBeneficiaryAccountDataDTO;

class UpdatePaymentUseCase
{
    public function execute(Payment $payment, UpdateBeneficiaryAccountDataDTO $dto): void
    {
        $originalStatus = $payment->status;

        DB::transaction(function () use ($payment, $dto, $originalStatus): void {
            // Блокируем платёж
            $payment->status = PaymentStatusEnum::PREPARING->value;
            $payment->save();

            $payment->full_reference = $dto->full_reference;
            $payment->payment_reason = $dto->payment_reason;
            $payment->save();

            // Возвращаем исходный статус
            $payment->status = $originalStatus;
            $payment->save();
        });
    }
}
