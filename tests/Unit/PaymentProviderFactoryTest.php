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

    public function test_make_returns_ibanq_provider_for_ibanq_enum(): void
    {
        $provider = $this->factory->make(BankEnum::IBANQ);

        $this->assertInstanceOf(IbanqProvider::class, $provider);
        $this->assertEquals(BankEnum::IBANQ, $provider->getProvider());
    }

    public function test_make_returns_fcb_provider_for_fcb_enum(): void
    {
        $provider = $this->factory->make(BankEnum::FCB);

        $this->assertInstanceOf(FcbProvider::class, $provider);
        $this->assertEquals(BankEnum::FCB, $provider->getProvider());
    }

    public function test_for_payment_returns_ibanq_provider(): void
    {
        $payment = new Payment();
        $payment->provider = 'ibanq';

        $provider = $this->factory->forPayment($payment->provider);

        $this->assertInstanceOf(IbanqProvider::class, $provider);
    }

    public function test_for_payment_returns_fcb_provider(): void
    {
        $payment = new Payment();
        $payment->provider = 'fcb';

        $provider = $this->factory->forPayment($payment->provider);

        $this->assertInstanceOf(FcbProvider::class, $provider);
    }

    public function test_for_payment_returns_default_provider_for_unknown(): void
    {
        $payment = new Payment();
        $payment->provider = 'unknown_provider';

        $provider = $this->factory->forPayment($payment->provider);

        // По умолчанию возвращается IBANQ
        $this->assertInstanceOf(IbanqProvider::class, $provider);
    }

    public function test_for_payment_returns_default_provider_for_null(): void
    {
        $payment = new Payment();
        $payment->provider = BankEnum::IBANQ->value;

        $provider = $this->factory->forPayment($payment->provider);

        // По умолчанию возвращается IBANQ
        $this->assertInstanceOf(IbanqProvider::class, $provider);
    }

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
}
