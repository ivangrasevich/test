<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;
use App\Enums\BankEnum;
use App\Models\Payment;
use App\Services\PaymentProviderFactory;
use App\Providers\PaymentProviders\FcbProvider;
use App\Providers\PaymentProviders\IbanqProvider;

class PaymentProviderFactoryTest extends TestCase
{
    private PaymentProviderFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = app(PaymentProviderFactory::class);
    }

    public function test_returns_ibanq_provider_for_usd_currency(): void
    {
        $provider = $this->factory->forCurrency('USD');

        $this->assertInstanceOf(IbanqProvider::class, $provider);
        $this->assertEquals(BankEnum::IBANQ, $provider->getProvider());
    }

    public function test_returns_ibanq_provider_for_eur_currency(): void
    {
        $provider = $this->factory->forCurrency('EUR');

        $this->assertInstanceOf(IbanqProvider::class, $provider);
        $this->assertEquals(BankEnum::IBANQ, $provider->getProvider());
    }

    public function test_returns_fcb_provider_for_bwp_currency(): void
    {
        $provider = $this->factory->forCurrency('BWP');

        $this->assertInstanceOf(FcbProvider::class, $provider);
        $this->assertEquals(BankEnum::FCB, $provider->getProvider());
    }

    public function test_make_returns_correct_provider_for_bank_enum(): void
    {
        $ibanqProvider = $this->factory->make(BankEnum::IBANQ);
        $fcbProvider = $this->factory->make(BankEnum::FCB);

        $this->assertInstanceOf(IbanqProvider::class, $ibanqProvider);
        $this->assertInstanceOf(FcbProvider::class, $fcbProvider);
    }

    public function test_bank_enum_from_currency_returns_ibanq_by_default(): void
    {
        $this->assertEquals(BankEnum::IBANQ, BankEnum::fromCurrency('USD'));
        $this->assertEquals(BankEnum::IBANQ, BankEnum::fromCurrency('EUR'));
        $this->assertEquals(BankEnum::IBANQ, BankEnum::fromCurrency('GBP'));
        $this->assertEquals(BankEnum::IBANQ, BankEnum::fromCurrency('CHF'));
    }

    public function test_bank_enum_from_currency_returns_fcb_for_bwp(): void
    {
        $this->assertEquals(BankEnum::FCB, BankEnum::fromCurrency('BWP'));
        $this->assertEquals(BankEnum::FCB, BankEnum::fromCurrency('bwp')); // lowercase
    }

    public function test_bank_enum_default_returns_ibanq(): void
    {
        $this->assertEquals(BankEnum::IBANQ, BankEnum::default());
    }
}
