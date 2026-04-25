<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\HttpRepositories\Magma\MagmaHttpRepositoryInterface;
use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;

final readonly class SendPaymentWebhookUseCase
{
    public function __construct(
        private MagmaHttpRepositoryInterface $magmaRepository,
    ) {
    }

    public function execute(int $paymentId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with('magmaPaymentRequest', 'client')
            ->where('id', $paymentId)
            ->first();

        if ($payment === null) {
            return;
        }

        $client = $payment->client;

        if ($client === null || $client->webhook_path === null) {
            return;
        }

        $token = $client->getWebhookAccessToken();

        if ($token === null) {
            return;
        }

        $magma = $payment->magmaPaymentRequest;

        if ($magma === null) {
            return;
        }

        $this->magmaRepository->notifyPaymentStatus(
            NotifyPaymentStatusRequestDTO::from([
                'transaction_id'       => $magma->transaction_id,
                'status'               => $payment->status,
                'origin'               => $magma->origin,
                'webhook_path'         => $client->webhook_path,
                'webhook_access_token' => $token,
            ])
        );
    }
}
