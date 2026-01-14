<?php
declare(strict_types=1);

namespace App\HttpRepositories\Magma;

use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;

interface MagmaHttpRepositoryInterface
{
    public function notifyPaymentStatus(NotifyPaymentStatusRequestDTO $DTO): void;
}
