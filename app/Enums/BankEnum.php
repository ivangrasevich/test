<?php

declare(strict_types=1);

namespace App\Enums;

enum BankEnum: string
{
    // Self-processed providers (this service fetches statements directly)
    case IBANQ = 'ibanq';
    case FCB = 'fcb';
    case NARVI = 'narvi';

    // Agent-processed providers (external agent fetches statements)
    case TINKOFF = 'tinkoff';
    case MOSKOM = 'moskom';
    case SINARA = 'sinara';

    public function isAgent(): bool
    {
        return match ($this) {
            self::TINKOFF, self::MOSKOM, self::SINARA => true,
            default => false,
        };
    }

    public function source(): StatementSourceEnum
    {
        return $this->isAgent()
            ? StatementSourceEnum::AGENT
            : StatementSourceEnum::SELF;
    }

    public static function default(): self
    {
        return self::IBANQ;
    }
}
