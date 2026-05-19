<?php

declare(strict_types=1);

namespace App\Jobs\Statements;

use App\UseCases\Statements\FetchStatementUseCase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchStatementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public readonly int $statementRequestId,
    ) {}

    public function handle(FetchStatementUseCase $useCase): void
    {
        $useCase->execute($this->statementRequestId);
    }
}
