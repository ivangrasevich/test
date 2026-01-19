<?php

declare(strict_types=1);

namespace App\Enums;

enum BankEnum: string
{
    case IBANQ = 'ibanq';
    case FCB = 'fcb';

    /**
     * Возвращает банк по умолчанию.
     */
    public static function default(): self
    {
        return self::IBANQ;
    }

    /**
     * Определяет банк по валюте платежа.
     */
    public static function fromCurrency(string $currency): self
    {
        return match (strtoupper($currency)) {
            'BWP' => self::FCB, // Ботсванская пула - FCB
            default => self::IBANQ,
        };
    }
}
