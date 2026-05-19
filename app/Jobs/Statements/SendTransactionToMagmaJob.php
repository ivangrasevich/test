<?php

declare(strict_types=1);

namespace App\Jobs\Statements;

use App\UseCases\Statements\SendTransactionToMagmaUseCase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTransactionToMagmaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public readonly int $transactionId,
    ) {}

    public function handle(SendTransactionToMagmaUseCase $useCase): void
    {
        $useCase->execute($this->transactionId);
    }
}
