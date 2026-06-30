<?php
declare(strict_types=1);

namespace App\Enums;

enum PaymentStatusEnum: string
{
    case NEW = 'new';
    case PREPARING = 'preparing';
    case ON_REVIEW = 'on_review';
    case APPROVED = 'approved';
    case CREATED_IN_BANK = 'created_in_bank';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case BANK_ERROR = 'bank_error';
    case CANCELLED = 'cancelled';
    case PROCESSING_AGENT = 'processing_agent';

    /**
     * Статусы, которые требуют внимания на первой вкладке (review).
     */
    public static function reviewStatuses(): array
    {
        return [
            self::NEW,
            self::PREPARING,
            self::ON_REVIEW,
            self::FAILED,
            self::BANK_ERROR,
        ];
    }

    /**
     * Уже рассмотренные/обработанные.
     */
    public static function processedStatuses(): array
    {
        return [
            self::APPROVED,
            self::PROCESSING_AGENT,
            self::CREATED_IN_BANK,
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

    public function isMarkableAsFailed(): bool
    {
        return $this === self::ON_REVIEW;
    }

    public static function notifyStatuses(): array
    {
        return [
            self::CREATED_IN_BANK,
            self::FAILED,
            self::CANCELLED,
        ];
    }

    public function isNotify(): bool
    {
        return in_array($this, self::notifyStatuses(), true);
    }
}
