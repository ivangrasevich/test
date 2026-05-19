<?php

declare(strict_types=1);

namespace App\DTOs\Statement;

use Spatie\LaravelData\Data;

final class StatementTransactionData extends Data
{
    public function __construct(
        public string $external_transaction_id,
        public string $transaction_date,
        public int $amount,
        public string $direction,
        public ?string $currency = null,
        public ?string $value_date = null,
        public ?string $doc_number = null,
        public ?int $balance_after = null,
        public ?string $counterparty_name = null,
        public ?string $counterparty_account = null,
        public ?string $counterparty_swift = null,
        public ?string $counterparty_sort_code = null,
        public ?string $counterparty_inn = null,
        public ?string $counterparty_bik = null,
        public ?string $reference = null,
        public ?string $reason_for_return = null,
        public ?string $purpose = null,
        public ?string $bank_ref = null,
    ) {}
}
