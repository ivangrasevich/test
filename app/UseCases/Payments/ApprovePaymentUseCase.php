<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use RuntimeException;
use App\Models\Payment;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Models\MagmaPaymentRequest;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\Requests\PurposeOfPaymentDTO;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;

class ApprovePaymentUseCase
{
    public function __construct(
        private IbanqHttpRepositoryInterface $ibanq,
    ) {
    }

    /**
     * @param int $paymentId
     * @param int $approvedByUserId
     * @throws Throwable
     */
    public function execute(int $paymentId, int $approvedByUserId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with(['beneficiaryAccount.beneficiary', 'magmaPaymentRequest'])
            ->where('id', $paymentId)
            ->first();

        if ($payment === null) {
            throw new RuntimeException('Payment not found.');
        }

        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            throw new RuntimeException('Payment is not in ON_REVIEW status.');
        }

        if (!empty($payment->ifx_payment_id)) {
            throw new RuntimeException('Payment already exists in IFX.');
        }

        $account = $payment->beneficiaryAccount;
        if ($account === null) {
            throw new RuntimeException('Beneficiary account is not attached to payment.');
        }

        $beneficiary = $account->beneficiary;

        if (
            $beneficiary->status !== SyncStatusEnum::SYNCED->value ||
            empty($beneficiary->ifx_beneficiary_id)
        ) {
            throw new RuntimeException('Beneficiary is not synced with IFX.');
        }

        if (
            $account->status !== SyncStatusEnum::SYNCED->value ||
            empty($account->ifx_account_id)
        ) {
            throw new RuntimeException('Beneficiary account is not synced with IFX.');
        }

        if ($payment->amount <= 0) {
            throw new RuntimeException('Payment amount must be positive.');
        }

        if (empty($payment->currency)) {
            throw new RuntimeException('Payment currency is required.');
        }

        $magma = $payment->magmaPaymentRequest;

        $payment->status = PaymentStatusEnum::APPROVED->value;
        $payment->approved_by_id = $approvedByUserId;
        $payment->approved_at = now();
        $payment->save();

        try {
            $purposeDto = null;
            if (
                $payment->purpose_code !== null ||
                $payment->invoice_number !== null ||
                $payment->invoice_date !== null
            ) {
                $purposeDto = new PurposeOfPaymentDTO(
                    purposeCode: $payment->purpose_code,
                    invoiceNumber: $payment->invoice_number,
                    invoiceDate: $payment->invoice_date?->toDateString(),
                );
            }

            $amountForIfx = $payment->amount / 100;

            $dto = new CreatePaymentRequestDTO(
                beneficiaryAccountId: $account->ifx_account_id,
                amount: $amountForIfx,
                currency: $payment->currency,
                reference: $payment->full_reference,
                batchId: $payment->ifx_batch_id,
                sendOn: $payment->send_on?->toDateString(),
                arriveBy: $payment->arrive_by?->toDateString(),
                paymentMethod: $payment->payment_method,
                purposeOfPayment: $purposeDto,
            );

            $ifxPaymentId = $this->ibanq->createPayment($dto);

            if (empty($ifxPaymentId)) {
                throw new RuntimeException('Empty IFX payment id returned.');
            }

            $payment->ifx_payment_id = $ifxPaymentId;
            $payment->status = PaymentStatusEnum::CREATED_ON_IFX->value;
            $payment->save();

            $magma->status = PaymentStatusEnum::CREATED_ON_IFX->value;
            $magma->save();
        } catch (Throwable $e) {
            $this->logMagmaError($magma, $e);

            $payment->status = PaymentStatusEnum::FAILED->value;
            $payment->save();

            $magma->status = PaymentStatusEnum::FAILED->value;
            $magma->save();

            throw $e;
        }
    }

    private function logMagmaError(MagmaPaymentRequest $magma, Throwable $e): void
    {
        $errors = $magma->errors ?? [];

        $errors[] = [
            'stage' => 'approve_payment',
            'error' => $e->getMessage(),
        ];

        $magma->errors = $errors;
        $magma->save();
    }
}

