<?php
declare(strict_types=1);

namespace App\UseCases;

use App\DTOs\ClientPaymentRequestData;

class CreatePaymentRequestUseCase
{
    public function __construct(
        private CreatePaymentRequestTask $createTask,
        private PreparePaymentRequestTask $prepareTask,
    ) {}

    public function execute(ClientPaymentRequestData $dto)
    {
        // 1. создаём запись в БД
        $paymentRequest = $this->createTask->run($dto);

        // 2. запускаем подготовку (синхронно или через очередь)
        $this->prepareTask->run($paymentRequest);

        return $paymentRequest;
    }
}
