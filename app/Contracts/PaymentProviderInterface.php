<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\DTOs\Payment\PreparedPaymentContext;

/**
 * Интерфейс провайдера платежей.
 *
 * Абстрагирует взаимодействие с внешними банковскими API (IBANQ, FCB и др.).
 * Каждый банк должен реализовать этот интерфейс для унификации бизнес-логики.
 */
interface PaymentProviderInterface
{
    /**
     * Возвращает идентификатор банка-провайдера.
     */
    public function getProvider(): BankEnum;

    /**
     * Поиск бенефициара в банке по контексту платежа.
     *
     * @return array{id: string}|null Данные найденного бенефициара или null
     */
    public function searchBeneficiary(PreparedPaymentContext $ctx): ?array;

    /**
     * Создание бенефициара в банке.
     *
     * @return string Внешний ID созданного бенефициара
     */
    public function createBeneficiary(PreparedPaymentContext $ctx): string;

    /**
     * Поиск счёта бенефициара в банке.
     *
     * @return array{id: string}|null Данные найденного счёта или null
     */
    public function searchBeneficiaryAccount(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): ?array;

    /**
     * Создание счёта бенефициара в банке.
     *
     * @return string Внешний ID созданного счёта
     */
    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx
    ): string;

    /**
     * Создание платежа в банке.
     *
     * @return string Внешний ID созданного платежа
     */
    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string;

    /**
     * Получение статуса платежа из банка.
     *
     * @return string Статус платежа в банке
     */
    public function getPaymentStatus(string $externalPaymentId): string;

    /**
     * Маппинг статуса банка на локальный статус платежа.
     */
    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string;

    /**
     * Обновление данных бенефициара в банке.
     */
    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void;

    /**
     * Обновление счёта бенефициара в банке.
     */
    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload
    ): void;
}
