<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;
use App\Enums\BankEnum;
use App\Enums\PaymentStatusEnum;
use App\Providers\PaymentProviders\IbanqProvider;

class IbanqProviderTest extends TestCase
{
    private IbanqProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = app(IbanqProvider::class);
    }

    public function test_get_provider_returns_ibanq(): void
    {
        $this->assertEquals(BankEnum::IBANQ, $this->provider->getProvider());
    }

    public function test_map_bank_status_to_local_completed(): void
    {
        $testCases = ['completed', 'executed', 'approved', 'sent', 'COMPLETED', 'Executed'];

        foreach ($testCases as $bankStatus) {
            $localStatus = $this->provider->mapBankStatusToLocal($bankStatus, PaymentStatusEnum::CREATED_IN_BANK->value);
            $this->assertEquals(
                PaymentStatusEnum::COMPLETED->value,
                $localStatus,
                "Failed for bank status: {$bankStatus}"
            );
        }
    }

    public function test_map_bank_status_to_local_failed(): void
    {
        $testCases = ['failed', 'rejected', 'FAILED', 'Rejected'];

        foreach ($testCases as $bankStatus) {
            $localStatus = $this->provider->mapBankStatusToLocal($bankStatus, PaymentStatusEnum::CREATED_IN_BANK->value);
            $this->assertEquals(
                PaymentStatusEnum::FAILED->value,
                $localStatus,
                "Failed for bank status: {$bankStatus}"
            );
        }
    }

    public function test_map_bank_status_to_local_cancelled(): void
    {
        $localStatus = $this->provider->mapBankStatusToLocal('cancelled', PaymentStatusEnum::CREATED_IN_BANK->value);
        $this->assertEquals(PaymentStatusEnum::CANCELLED->value, $localStatus);
    }

    public function test_map_bank_status_to_local_returns_current_for_unknown(): void
    {
        $currentStatus = PaymentStatusEnum::CREATED_IN_BANK->value;
        $localStatus = $this->provider->mapBankStatusToLocal('unknown_status', $currentStatus);
        $this->assertEquals($currentStatus, $localStatus);
    }
}
