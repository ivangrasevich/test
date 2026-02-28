<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Contracts\PaymentProviderInterface;
use Illuminate\Contracts\Container\Container;
use App\Providers\PaymentProviders\FcbProvider;
use App\Providers\PaymentProviders\IbanqProvider;

/**
 * Фабрика для создания провайдеров платежей.
 *
 * Определяет, какой провайдер использовать на основе поля provider в Payment.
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
    public function forPayment(string $provider): PaymentProviderInterface
    {
        $bank = BankEnum::tryFrom($provider);

        if ($bank === null) {
            throw new \InvalidArgumentException("Unknown payment provider: '{$provider}'");
        }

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
}
