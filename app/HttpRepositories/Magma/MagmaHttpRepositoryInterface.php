<?php

declare(strict_types=1);

namespace App\HttpRepositories\Magma;

use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;
use App\HttpRepositories\Magma\Requests\NotifyStatementTransactionRequestDTO;

interface MagmaHttpRepositoryInterface
{
    public function notifyPaymentStatus(NotifyPaymentStatusRequestDTO $DTO): void;

    public function notifyStatementTransaction(NotifyStatementTransactionRequestDTO $DTO): void;
}
