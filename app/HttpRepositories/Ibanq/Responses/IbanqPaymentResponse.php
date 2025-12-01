<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;
use Illuminate\Support\Carbon;

final class IbanqPaymentResponse extends Data
{
    public function __construct(
        public string $id,
        public ?string $batch_id,
        public int $amount_minor,
        public string $currency,
        public ?string $reference,
        public string $status,
        public ?string $charge_method,
        public ?Carbon $send_on,
        public ?Carbon $arrive_by,
        public ?string $purpose_code,
        public ?string $invoice_number,
        public ?Carbon $invoice_date,
        public ?string $ultimate_debtor_name,
        public ?string $ultimate_debtor_identification_number,
        public ?string $ultimate_debtor_street_name,
        public ?string $ultimate_debtor_building_number,
        public ?string $ultimate_debtor_building_name,
        public ?string $ultimate_debtor_city,
        public ?string $ultimate_debtor_country,
        public ?string $ultimate_debtor_postcode,
    ) {
    }
}
