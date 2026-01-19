<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\MagmaPaymentRequest;
use Illuminate\Contracts\Container\Container;
use App\Contracts\PaymentProviderInterface;
use App\Providers\PaymentProviders\FcbProvider;
use App\Providers\PaymentProviders\IbanqProvider;

/**
 * Фабрика для создания провайдеров платежей.
 *
 * Определяет, какой провайдер использовать на основе:
 * - явно указанного провайдера в Payment
 * - валюты платежа
 * - других бизнес-правил
 */
final readonly class PaymentProviderFactory
{
    public function __construct(
        private Container $container,
    ) {
    }

    /**
     * Получить провайдер по модели Payment.
     */
    public function forPayment(Payment $payment): PaymentProviderInterface
    {
        $bank = $this->determineBank($payment);

        return $this->make($bank);
    }

    /**
     * Получить провайдер по MagmaPaymentRequest.
     */
    public function forMagmaRequest(MagmaPaymentRequest $magma): PaymentProviderInterface
    {
        // Если у связанного Payment есть provider - используем его
        if ($magma->payment !== null && $magma->payment->provider !== null) {
            $bank = BankEnum::tryFrom($magma->payment->provider) ?? BankEnum::default();
            return $this->make($bank);
        }

        // Иначе определяем по валюте
        $bank = BankEnum::fromCurrency($magma->currency);

        return $this->make($bank);
    }

    /**
     * Получить провайдер по валюте.
     */
    public function forCurrency(string $currency): PaymentProviderInterface
    {
        $bank = BankEnum::fromCurrency($currency);

        return $this->make($bank);
    }

    /**
     * Получить провайдер по явному указанию банка.
     */
    public function make(BankEnum $bank): PaymentProviderInterface
    {
        return match ($bank) {
            BankEnum::IBANQ => $this->container->make(IbanqProvider::class),
            BankEnum::FCB => $this->container->make(FcbProvider::class),
        };
    }

    /**
     * Определить банк для платежа.
     */
    private function determineBank(Payment $payment): BankEnum
    {
            return BankEnum::tryFrom($payment->provider) ?? BankEnum::default();

    }
}
