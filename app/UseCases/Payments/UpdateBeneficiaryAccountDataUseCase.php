<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use RuntimeException;
use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\DTOs\Payment\UpdateBeneficiaryAccountDataDTO;

class UpdateBeneficiaryAccountDataUseCase
{
    public function execute(Payment $payment, UpdateBeneficiaryAccountDataDTO $dto): void
    {
        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            throw new RuntimeException('Payment is not on ON_REVIEW status.');
        }

        $originalStatus = $payment->status;

        DB::transaction(function () use ($payment, $dto, $originalStatus): void {
            // Блокируем платёж
            $payment->status = PaymentStatusEnum::PREPARING->value;
            $payment->save();

            $payment->full_reference = $dto->full_reference;
            $payment->purpose_code = $dto->purpose_code;
            $payment->save();

            // Возвращаем исходный статус
            $payment->status = $originalStatus;
            $payment->save();
        });
    }
}
