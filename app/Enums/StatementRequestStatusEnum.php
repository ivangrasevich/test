<?php

declare(strict_types=1);

namespace App\Enums;

enum StatementRequestStatusEnum: string
{
    case NEW = 'new';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
}
