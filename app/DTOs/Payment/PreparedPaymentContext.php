<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PreparedPaymentContext extends Data
{
    public function __construct(
        public int $paymentId,

        // Тип бенефициара: что пришло из Magma (COMPANY / INDIVIDUAL и т.п.)
        public string $profileType,

        // Данные получателя (payee)
        public ?string $payeeName,
        public ?string $payeeFirstName,
        public ?string $payeeLastName,
        public string $payeeCountry,
        public ?string $payeeRegistrationNumber,
        public ?string $payeeEmail,
        public ?string $payeePhone,

        // Банковские реквизиты получателя
        public string $iban,
        public ?string $swiftBic,
        public ?string $bankCountry,

        // Параметры платежа
        public string $currency,
        public int $amountMinor,
        public string $full_reference,
        public ?string $sendOn,

        // Идемпотентность / связка с бенефициаром
        public string $uniqueReference,
        public string $accountHolder,

        // Адрес получателя
        public PreparedPayeeAddress $address,

        // 🔽 Доп. данные для BeneficiaryAccount (из payee)
        public ?string $accountNumber = null,
        public ?string $bankName = null,
    ) {
    }
}
