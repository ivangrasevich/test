<?php

declare(strict_types=1);

namespace Tests\Unit;

use Mockery;
use Tests\TestCase;
use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\BeneficiaryAddress;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\DTOs\Payment\PreparedPayeeAddress;
use App\DTOs\Payment\PreparedPaymentContext;
use App\Providers\PaymentProviders\FcbProvider;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Responses\FcbPaymentResponseDTO;
use App\HttpRepositories\FCB\Responses\FcbAccountValidationResponseDTO;

class FcbProviderTest extends TestCase
{
    private FcbProvider $provider;
    private FcbHttpRepositoryInterface $mockRepository;

    protected function setUp(): void
    {
        parent::setUp();

        // Настройка конфигурации FCB для тестов
        // Per FCB spec: настройки заголовков и счетов
        config([
            'services.fcb.channel_id' => 'MAGMAH2H',
            'services.fcb.api_version' => '1.0',
            'services.fcb.service_version' => '10.2',
            'services.fcb.country_code' => 'BW',
            'services.fcb.br_code' => 'HEAD',
            'services.fcb.default_to_branch' => '001',
            'services.fcb.charge_option' => 'OUR',
            // Currency-based debit accounts
            'services.fcb.debit_accounts' => [
                'ZAR' => '0004703028550',
                'EUR' => '0004703028567',
                'USD' => '0004703028543',
                'GBP' => '0004703028574',
                'BWP' => 'TEST_BWP_ACCOUNT',
            ],
            // Legacy fallback account
            'services.fcb.debit_account' => 'TEST_DEBIT_ACC',
        ]);

        $this->mockRepository = Mockery::mock(FcbHttpRepositoryInterface::class);
        $this->provider = new FcbProvider($this->mockRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_get_provider_returns_fcb(): void
    {
        $this->assertEquals(BankEnum::FCB, $this->provider->getProvider());
    }

    public function test_search_beneficiary_returns_null(): void
    {
        $ctx = $this->createMockContext();

        $result = $this->provider->searchBeneficiary($ctx);

        $this->assertNull($result);
    }

    public function test_create_beneficiary_returns_local_id(): void
    {
        $ctx = $this->createMockContext();

        $result = $this->provider->createBeneficiary($ctx);

        $this->assertStringStartsWith('fcb_local_', $result);
        $this->assertNotEmpty($result);
    }

    public function test_search_beneficiary_account_returns_null(): void
    {
        $beneficiary = new Beneficiary();
        $beneficiary->id = 1;

        $ctx = $this->createMockContext();

        $result = $this->provider->searchBeneficiaryAccount($beneficiary, $ctx);

        $this->assertNull($result);
    }

    public function test_create_beneficiary_account_validates_and_returns_local_id(): void
    {
        $beneficiary = new Beneficiary();
        $beneficiary->id = 1;

        $account = new BeneficiaryAccount();
        $account->id = 1;

        $ctx = $this->createMockContext();

        // Per FCB spec (page 18): accountStatus = "A" означает Active
        $validationResponse = new FcbAccountValidationResponseDTO(
            isSuccess: true,
            message: 'SUCCESS',
            errorCode: '000',
            accountName: 'Test Account',
            accountCurrencyCode: 'BWP',
            branchId: '001',
            accountStatus: 'A', // Active status per FCB spec
        );

        $this->mockRepository
            ->shouldReceive('validateAccount')
            ->once()
            ->andReturn($validationResponse);

        $result = $this->provider->createBeneficiaryAccount($beneficiary, $account, $ctx);

        $this->assertStringStartsWith('fcb_local_acc_', $result);
    }

    public function test_create_beneficiary_account_throws_on_validation_failure(): void
    {
        $beneficiary = new Beneficiary();
        $beneficiary->id = 1;

        $account = new BeneficiaryAccount();
        $account->id = 1;

        $ctx = $this->createMockContext();

        $validationResponse = new FcbAccountValidationResponseDTO(
            isSuccess: false,
            message: 'Account not found',
            errorCode: 'ACC_NOT_FOUND',
            accountName: null,
            accountCurrencyCode: null,
            branchId: null,
            accountStatus: null,
        );

        $this->mockRepository
            ->shouldReceive('validateAccount')
            ->once()
            ->andReturn($validationResponse);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('FCB account validation failed');

        $this->provider->createBeneficiaryAccount($beneficiary, $account, $ctx);
    }

    public function test_create_beneficiary_account_throws_when_account_not_active(): void
    {
        $beneficiary = new Beneficiary();
        $beneficiary->id = 1;

        $account = new BeneficiaryAccount();
        $account->id = 1;

        $ctx = $this->createMockContext();

        $validationResponse = new FcbAccountValidationResponseDTO(
            isSuccess: true,
            message: 'SUCCESS',
            errorCode: '000',
            accountName: 'Test Account',
            accountCurrencyCode: 'BWP',
            branchId: '001',
            accountStatus: 'D', // Dormant - not active
        );

        $this->mockRepository
            ->shouldReceive('validateAccount')
            ->once()
            ->andReturn($validationResponse);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('FCB: Account is not active');

        $this->provider->createBeneficiaryAccount($beneficiary, $account, $ctx);
    }

    public function test_create_beneficiary_account_throws_when_account_status_empty(): void
    {
        $beneficiary = new Beneficiary();
        $beneficiary->id = 1;

        $account = new BeneficiaryAccount();
        $account->id = 1;

        $ctx = $this->createMockContext();

        $validationResponse = new FcbAccountValidationResponseDTO(
            isSuccess: true,
            message: 'SUCCESS',
            errorCode: '000',
            accountName: 'Test Account',
            accountCurrencyCode: 'BWP',
            branchId: '001',
            accountStatus: '', // Empty status - not active
        );

        $this->mockRepository
            ->shouldReceive('validateAccount')
            ->once()
            ->andReturn($validationResponse);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('FCB: Account is not active');

        $this->provider->createBeneficiaryAccount($beneficiary, $account, $ctx);
    }

    public function test_create_beneficiary_account_throws_when_no_account_number(): void
    {
        $beneficiary = new Beneficiary();
        $beneficiary->id = 1;

        $account = new BeneficiaryAccount();
        $account->id = 1;

        $ctx = $this->createMockContext(iban: null, accountNumber: null);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('FCB: Account number is required');

        $this->provider->createBeneficiaryAccount($beneficiary, $account, $ctx);
    }

    public function test_create_payment_success(): void
    {
        $payment = new Payment();
        $payment->id = 123;
        $payment->amount = 10000; // 100.00
        $payment->currency = 'BWP';

        $magma = new MagmaPaymentRequest();
        $magma->payer_iban = 'BW123456789';
        $magma->payee_iban = 'BW987654321';
        $magma->payee_name = 'Test Beneficiary';
        $magma->payee_account_number = '123456789'; // ← ЭТО ВАЖНО
        $magma->payee_address_country = 'BW';
        $magma->payee_swift_code = 'FCBBWABW';
        $magma->full_reference = 'Payment for services';

        $paymentResponse = new FcbPaymentResponseDTO(
            isSuccess: true,
            message: null,
            errorCode: null,
            paymentId: 'FCB_PAY_12345',
            status: 'created',
        );

        $this->mockRepository
            ->shouldReceive('createIntPayment')
            ->once()
            ->andReturn($paymentResponse);

        $result = $this->provider->createPayment($payment, $magma);

        $this->assertEquals('FCB_PAY_12345', $result);
    }

    public function test_create_payment_throws_on_failure(): void
    {
        $payment = new Payment();
        $payment->id = 123;
        $payment->amount = 10000;
        $payment->currency = 'BWP';

        $magma = new MagmaPaymentRequest();
        $magma->payer_iban = 'BW123456789';
        $magma->payee_iban = 'BW987654321';
        $magma->payee_name = 'Test Beneficiary';
        $magma->payee_address_country = 'BW';
        $magma->payee_swift_code = 'FCBBWABW';
        $magma->payee_account_number = '123456789';
        $magma->full_reference = 'Payment for services';

        $paymentResponse = new FcbPaymentResponseDTO(
            isSuccess: false,
            message: 'Insufficient funds',
            errorCode: 'INSUF_FUNDS',
            paymentId: null,
            status: null,
        );

        $this->mockRepository
            ->shouldReceive('createIntPayment')
            ->once()
            ->andReturn($paymentResponse);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('FCB payment failed [INSUF_FUNDS]: Insufficient funds');

        $this->provider->createPayment($payment, $magma);
    }

    public function test_get_payment_status_returns_created_in_bank(): void
    {
        $result = $this->provider->getPaymentStatus('any_id');

        $this->assertEquals(PaymentStatusEnum::CREATED_IN_BANK->value, $result);
    }

    public function test_map_bank_status_to_local_completed(): void
    {
        $testCases = ['completed', 'success', 'approved', 'COMPLETED', 'Success'];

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
        $testCases = ['failed', 'rejected', 'error', 'FAILED', 'Rejected'];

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

    public function test_beneficiary_name_within_35_chars_uses_normal_address_mapping(): void
    {
        [$payment, $account, $beneficiary, $address] = $this->createPaymentWithBeneficiary(
            name: 'Short Name',
            addressLine1: '123 Main Street',
            addressLine2: 'Suite 5',
            city: 'Gaborone',
        );

        $capturedDto = null;

        $this->mockRepository
            ->shouldReceive('validateAccount')
            ->once()
            ->andReturn(new FcbAccountValidationResponseDTO(
                isSuccess: true, message: 'OK', errorCode: '000',
                accountName: 'Test', accountCurrencyCode: 'BWP',
                branchId: '001', accountStatus: 'A',
            ));

        $this->mockRepository
            ->shouldReceive('createIntPayment')
            ->once()
            ->with(Mockery::capture($capturedDto))
            ->andReturn(new FcbPaymentResponseDTO(
                isSuccess: true, message: null, errorCode: null,
                paymentId: 'PAY_001', status: 'created',
            ));

        $this->provider->createPayment($payment, new MagmaPaymentRequest());

        $payload = $capturedDto->toRequestPayload();
        $details = $payload['data']['otherPaymentDetails'];

        $this->assertEquals('Short Name', $details['beneficiaryName']);
        $this->assertEquals('123 Main Street', $details['beneficiaryAddr1']);
        $this->assertEquals('Suite 5', $details['beneficiaryAddr2']);
        $this->assertEquals('Gaborone', $details['beneficiaryAddr3']);
    }

    public function test_beneficiary_name_over_35_chars_overflows_into_addr1(): void
    {
        $longName = 'Abcdefghijklmnopqrstuvwxyz1234567890XYZ'; // 39 chars

        [$payment, $account, $beneficiary, $address] = $this->createPaymentWithBeneficiary(
            name: $longName,
            addressLine1: '456 Oak Avenue',
            addressLine2: null,
            city: 'Francistown',
        );

        $capturedDto = null;

        $this->mockRepository
            ->shouldReceive('validateAccount')
            ->once()
            ->andReturn(new FcbAccountValidationResponseDTO(
                isSuccess: true, message: 'OK', errorCode: '000',
                accountName: 'Test', accountCurrencyCode: 'BWP',
                branchId: '001', accountStatus: 'A',
            ));

        $this->mockRepository
            ->shouldReceive('createIntPayment')
            ->once()
            ->with(Mockery::capture($capturedDto))
            ->andReturn(new FcbPaymentResponseDTO(
                isSuccess: true, message: null, errorCode: null,
                paymentId: 'PAY_002', status: 'created',
            ));

        $this->provider->createPayment($payment, new MagmaPaymentRequest());

        $payload = $capturedDto->toRequestPayload();
        $details = $payload['data']['otherPaymentDetails'];

        $this->assertEquals(mb_substr($longName, 0, 35), $details['beneficiaryName']);
        $this->assertEquals(mb_substr($longName, 35), $details['beneficiaryAddr1']);
        $this->assertEquals('456 Oak Avenue', $details['beneficiaryAddr2']);
        $this->assertEquals('Francistown', $details['beneficiaryAddr3']);
    }

    public function test_update_beneficiary_does_nothing(): void
    {
        // FCB не поддерживает обновление бенефициаров, метод не должен бросать исключений
        $this->provider->updateBeneficiary('any_id', ['name' => 'New Name']);
        $this->assertTrue(true); // Если дошли сюда — тест прошёл
    }

    public function test_update_beneficiary_account_does_nothing(): void
    {
        // FCB не поддерживает обновление счетов, метод не должен бросать исключений
        $this->provider->updateBeneficiaryAccount('beneficiary_id', 'account_id', ['iban' => 'NEW_IBAN']);
        $this->assertTrue(true);
    }

    /**
     * Builds a Payment with all Eloquent relations pre-loaded in memory (no DB).
     * Returns [$payment, $account, $beneficiary, $address].
     */
    private function createPaymentWithBeneficiary(
        string $name,
        ?string $addressLine1,
        ?string $addressLine2,
        ?string $city,
    ): array {
        $address = new BeneficiaryAddress();
        $address->address_line1 = $addressLine1;
        $address->address_line2 = $addressLine2;
        $address->city = $city ?? '';
        $address->country = 'BW';

        $beneficiary = new Beneficiary();
        $beneficiary->name = $name;
        // Fake the addresses relation as a collection
        $beneficiary->setRelation('addresses', collect([$address]));

        $account = new BeneficiaryAccount();
        $account->account_number = '0001234567890';
        $account->iban = null;
        $account->swift_bic = 'FCBBWABW';
        $account->setRelation('beneficiary', $beneficiary);

        $payment = new Payment();
        $payment->id = 1;
        $payment->amount = 10000;
        $payment->currency = 'BWP';
        $payment->full_reference = 'REF001';
        $payment->payment_reason = 'Services';
        $payment->setRelation('beneficiaryAccount', $account);

        return [$payment, $account, $beneficiary, $address];
    }

    private function createMockContext(
        ?string $iban = 'BW987654321',
        ?string $accountNumber = '123456789'
    ): PreparedPaymentContext {
        return new PreparedPaymentContext(
            paymentId: 1,
            profileType: 'corporate',
            payeeName: 'Test Company Ltd',
            payeeFirstName: null,
            payeeLastName: null,
            payeeCountry: 'BW',
            payeeRegistrationNumber: 'REG123',
            iban: $iban,
            swiftBic: 'FCBBWABW',
            bankCountry: 'BW',
            currency: 'BWP',
            amountMinor: 10000,
            full_reference: 'Test payment reference',
            uniqueReference: 'UNIQUE_REF_123',
            accountHolder: 'Test Company Ltd',
            address: new PreparedPayeeAddress(
                addressLine1: '123 Main Street',
                addressLine2: null,
                city: 'Gaborone',
                postCode: '00000',
                country: 'BW',
            ),
            accountNumber: $accountNumber,
            bankName: 'First Capital Bank',
        );
    }
}
