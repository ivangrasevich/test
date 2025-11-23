<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use Illuminate\Support\Facades\DB;

final readonly class PreparePaymentUseCase
{
    public function __construct(
        private EnsureBeneficiaryAndAccountUseCase $beneficiaryUseCase,
    ) {
    }

    public function execute(int $paymentId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with('magmaPaymentRequest')
            ->find($paymentId);

        if ($payment === null) {
            return;
        }

        if (!in_array($payment->status, [PaymentStatusEnum::NEW->value, PaymentStatusEnum::FAILED->value])) {
            return;
        }

        DB::transaction(function () use ($payment): void {
            // 1. Переводим статус в PREPARING
            $payment->status = PaymentStatusEnum::PREPARING->value;
            $payment->save();

            $magma = $payment->magmaPaymentRequest;

            // 2. Обеспечиваем наличие Beneficiary + BeneficiaryAccount
            /** @var BeneficiaryAccount $beneficiaryAccount */
            $beneficiaryAccount = $this->beneficiaryUseCase->execute($payment, $magma);

            // 3. Привязываем аккаунт и отправляем платёж на ревью
            $payment->beneficiary_account_id = $beneficiaryAccount->id;
            $payment->status = PaymentStatusEnum::ON_REVIEW->value;
            $payment->save();
        });
    }
}
