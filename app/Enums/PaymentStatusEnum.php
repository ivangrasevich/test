<?php
declare(strict_types=1);

namespace App\Enums;

enum PaymentStatusEnum: string
{
    case NEW = 'new';
    case PREPARING = 'preparing';
    case ON_REVIEW = 'on_review';
    case APPROVED = 'approved';
    case CREATED_ON_IFX = 'created_on_ifx';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
}
