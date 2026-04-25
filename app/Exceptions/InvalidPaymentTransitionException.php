<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use App\Enums\PaymentStatusEnum;

final class InvalidPaymentTransitionException extends RuntimeException
{
    public function __construct(PaymentStatusEnum $from, PaymentStatusEnum $to)
    {
        parent::__construct(
            sprintf("Invalid payment status transition: '%s' → '%s'.", $from->value, $to->value)
        );
    }
}
