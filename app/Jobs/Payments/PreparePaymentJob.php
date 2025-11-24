<?php
declare(strict_types=1);

namespace App\Jobs\Payments;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\UseCases\Payments\PreparePaymentUseCase;

class PreparePaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 200;

    public function __construct(
        public readonly int $paymentId,
    ) {
    }

    /**
     * @throws \Throwable
     */
    public function handle(PreparePaymentUseCase $paymentsUseCase): void
    {
        $paymentsUseCase->execute($this->paymentId);
    }
}
