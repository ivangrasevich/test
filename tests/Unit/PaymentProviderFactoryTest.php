<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;
use App\Enums\BankEnum;

/**
 * Тесты фабрики провайдеров.
 *
 * PaymentProviderFactory::forClient() требует БД (ClientProviderConfig),
 * поэтому здесь тестируем только BankEnum — лежащую в основе логику выбора провайдера.
 * Интеграционные тесты forClient() находятся в Feature-тестах.
 */
class PaymentProviderFactoryTest extends TestCase
{
    public function test_bank_enum_default_returns_ibanq(): void
    {
        $this->assertEquals(BankEnum::IBANQ, BankEnum::default());
    }

    public function test_bank_enum_try_from_valid_values(): void
    {
        $this->assertEquals(BankEnum::IBANQ, BankEnum::tryFrom('ibanq'));
        $this->assertEquals(BankEnum::FCB, BankEnum::tryFrom('fcb'));
    }

    public function test_bank_enum_try_from_returns_null_for_invalid(): void
    {
        $this->assertNull(BankEnum::tryFrom('invalid'));
        $this->assertNull(BankEnum::tryFrom(''));
    }

    public function test_bank_enum_values(): void
    {
        $this->assertSame('ibanq', BankEnum::IBANQ->value);
        $this->assertSame('fcb', BankEnum::FCB->value);
    }
}
