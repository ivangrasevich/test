<?php
declare(strict_types=1);

namespace App\UseCases;

use App\Tasks\CreatePaymentRequestTask;
use App\DTOs\Payment\ClientPaymentRequestData;

class CreatePaymentRequestUseCase
{
    public function __construct(
        private CreatePaymentRequestTask $createTask,
    ) {}

    public function execute(ClientPaymentRequestData $dto)
    {
        // 1. создаём запись в БД
        $paymentRequest = $this->createTask->run($dto);

        return $paymentRequest;
    }
}
