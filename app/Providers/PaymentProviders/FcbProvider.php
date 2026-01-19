<?php

declare(strict_types=1);

namespace App\Providers\PaymentProviders;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use Illuminate\Support\Str;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\PreparedPaymentContext;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\FCB\Requests\FcbHeaderDTO;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;

/**
 * Провайдер для интеграции с FCB (First Capital Bank).
 *
 * FCB использует специфический формат запросов с блоками header и data.
 * В отличие от IBANQ, FCB не имеет отдельного API для бенефициаров —
 * вместо этого используется прямая валидация счетов и создание платежей.
 *
 * Особенности:
 * - Бенефициары создаются только локально (не синхронизируются с банком)
 * - Валидация счетов происходит через Account Validation API
 * - Статус платежа не может быть запрошен (API недоступен)
 */
final class FcbProvider implements PaymentProviderInterface
{
    public function __construct(
        private readonly FcbHttpRepositoryInterface $fcbRepository,
    ) {
    }

    public function getProvider(): BankEnum
    {
        return BankEnum::FCB;
    }

    /**
     * FCB не поддерживает поиск бенефициаров через API.
     * Возвращает null — бенефициар будет создан локально.
     */
    public function searchBeneficiary(PreparedPaymentContext $ctx): ?array
    {
        return null;
    }

    /**
     * FCB не имеет API для создания бенефициаров.
     * Генерируем локальный уникальный идентификатор.
     */
    public function createBeneficiary(PreparedPaymentContext $ctx): string
    {
        return 'fcb_local_' . Str::uuid()->toString();
    }

    /**
     * FCB не поддерживает поиск счетов бенефициаров через API.
     * Возвращает null — счёт будет создан локально.
     */
    public function searchBeneficiaryAccount(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): ?array {
        return null;
    }

    /**
     * Создание счёта бенефициара.
     * Перед созданием валидируем счёт через FCB Account Validation API.
     */
    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx
    ): string {
        $accountNumber = $ctx->accountNumber;

        if (empty($accountNumber)) {
            throw new BusinessException('FCB: Account number or IBAN is required');
        }

        $this->validateAccountInFcb($accountNumber);

        return 'fcb_acc_' . Str::uuid()->toString();
    }

    /**
     * Создание международного платежа в FCB.
     */
    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        $header = FcbHeaderDTO::make('IntPayment');

        $dto = new FcbIntPaymentRequestDTO(
            header: $header,
            transactionNo: $payment->id . '_' . time(),
            transactionTypeCode: 'INT',
            fromAccountNo: $magma->payer_iban,
            toAccountNo: $magma->payee_account_number,
            transactionAmount: $payment->amount / 100,
            transactionDate: now()->format('Y-m-d'),
            transactionCurrency: $payment->currency,
            beneficiaryName: $magma->payee_name,
            beneficiaryCountry: $magma->payee_address_country,
            beneficiarySwiftCode: $magma->payee_swift_code ?? '',
            remitPurpose: $this->extractRemitPurpose($magma->full_reference),
            dmsIndex: $this->generateDmsIndex(),
            tresRefNumber: $this->generateTresRefNumber($payment),
            brCode: $this->getBrCode(),
            exchangeRateCode: $this->getExchangeRateCode($payment->currency),
            remarks1: $this->truncate($magma->full_reference, 100),
            remarks2: null,
        );

        $response = $this->fcbRepository->createIntPayment($dto);

        if (!$response->isSuccess) {
            $errorMsg = $response->message ?? 'Unknown FCB error';
            $errorCode = $response->errorCode ?? 'N/A';

            throw new BusinessException("FCB payment failed [{$errorCode}]: {$errorMsg}");
        }

        if (empty($response->paymentId)) {
            throw new BusinessException('FCB: Payment created but no payment ID returned');
        }

        return $response->paymentId;
    }

    /**
     * FCB не предоставляет API для проверки статуса платежа.
     * Возвращаем статус CREATED_IN_BANK как значение по умолчанию.
     */
    public function getPaymentStatus(string $externalPaymentId): string
    {
        // FCB API для проверки статуса недоступен (официально подтверждено)
        return PaymentStatusEnum::CREATED_IN_BANK->value;
    }

    /**
     * Маппинг статуса FCB на локальный статус платежа.
     */
    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string
    {
        $bankStatus = strtolower($bankStatus);

        return match ($bankStatus) {
            'completed', 'success', 'approved' => PaymentStatusEnum::COMPLETED->value,
            'failed', 'rejected', 'error' => PaymentStatusEnum::FAILED->value,
            'cancelled' => PaymentStatusEnum::CANCELLED->value,
            default => $currentLocalStatus,
        };
    }

    /**
     * FCB не поддерживает обновление бенефициаров.
     */
    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void
    {
        // FCB не имеет API для обновления бенефициаров
        // Локальные данные обновляются только в нашей БД
    }

    /**
     * FCB не поддерживает обновление счетов бенефициаров.
     */
    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload
    ): void {
        // FCB не имеет API для обновления счетов
        // Локальные данные обновляются только в нашей БД
    }

    /**
     * Валидация счёта через FCB API.
     */
    private function validateAccountInFcb(string $accountId): void
    {
        $header = FcbHeaderDTO::make('AccountValidation');

        $dto = new FcbAccountValidationRequestDTO(
            header: $header,
            accountId: $accountId,
        );

        $response = $this->fcbRepository->validateAccount($dto);

        if (!$response->isSuccess) {
            $errorMsg = $response->message ?? 'Account validation failed';
            throw new BusinessException("FCB account validation failed: {$errorMsg}");
        }

        if ($response->accountStatus !== null && strtolower($response->accountStatus) !== 'active') {
            throw new BusinessException("FCB: Account is not active (status: {$response->accountStatus})");
        }
    }

    private function extractRemitPurpose(string $reference): string
    {
        return $this->truncate($reference, 50);
    }

    private function generateDmsIndex(): string
    {
        return 'DMS' . date('Ymd') . Str::random(6);
    }

    private function generateTresRefNumber(Payment $payment): string
    {
        return 'TRES' . $payment->id . date('His');
    }

    private function getBrCode(): string
    {
        return config('services.fcb.br_code', 'HEAD');
    }

    private function getExchangeRateCode(string $currency): string
    {
        return match (strtoupper($currency)) {
            'BWP' => 'STANDARD',
            'USD' => 'USD_RATE',
            'EUR' => 'EUR_RATE',
            'GBP' => 'GBP_RATE',
            default => 'STANDARD',
        };
    }

    private function truncate(string $value, int $maxLength): string
    {
        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
