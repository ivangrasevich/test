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

    /**
     * Статусы, которые требуют внимания на первой вкладке (review).
     */
    public static function reviewStatuses(): array
    {
        return [
            self::ON_REVIEW,
            self::FAILED,
            // если захочешь — сюда легко добавить NEW / PREPARING
        ];
    }

    /**
     * Уже рассмотренные/обработанные.
     */
    public static function processedStatuses(): array
    {
        return [
            self::APPROVED,
            self::CREATED_ON_IFX,
            self::COMPLETED,
            self::CANCELLED,
        ];
    }

    public function isEditable(): bool
    {
        return $this === self::ON_REVIEW;
    }

    public function isCancellable(): bool
    {
        return $this === self::ON_REVIEW;
    }
}
