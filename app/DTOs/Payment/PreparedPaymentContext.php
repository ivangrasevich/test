<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PreparedPaymentContext extends Data
{
    public function __construct(
        public int $paymentId,

        public string $profileType,

        public string $payeeName,
        public string $payeeCountry,
        public ?string $payeeRegistrationNumber,
        public ?string $payeeEmail,
        public ?string $payeePhone,

        public string $iban,
        public ?string $swiftBic,
        public ?string $bankCountry,

        public string $currency,
        public int $amountMinor,
        public string $reference,
        public ?string $sendOn,

        public string $uniqueReference,

        public PreparedPayeeAddress $address,

        public ?bool $isOwnFundsTransfer = null,
        public ?bool $isAdvanceTransaction = null,
    ) {
    }
}
