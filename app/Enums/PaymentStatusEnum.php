<?php
declare(strict_types=1);

namespace App\Enums;

enum PaymentStatusEnum: string
{
    case NEW = 'new';
    case PREPARED = 'prepared';
    case ON_REVIEW = 'on_review';
    case APPROVED = 'approved';
    case CREATION_IN_PROGRESS = 'creation_in_progress';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case CANCELED = 'canceled';
}
