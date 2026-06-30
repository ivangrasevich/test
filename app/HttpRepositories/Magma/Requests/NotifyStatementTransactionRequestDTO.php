<?php

declare(strict_types=1);

namespace App\HttpRepositories\Magma\Requests;

use Spatie\LaravelData\Data;

final class NotifyStatementTransactionRequestDTO extends Data
{
    public const WEBHOOK_PATH = '/api/bank-service/statement-transaction';

    public function __construct(
        public string $origin,
        public string $webhook_access_token,
        public string $transaction_id,
        public string $external_transaction_id,
        public string $provider,
        public string $account,
        public string $currency,
        public string $direction,
        public int $amount,
        public string $transaction_date,
        public ?string $counterparty_name,
        public ?string $counterparty_inn,
        public ?string $reference,
        public ?string $purpose,
    ) {}

    public function toPayload(): array
    {
        return [
            'transaction_id' => $this->transaction_id,
            'external_transaction_id' => $this->external_transaction_id,
            'provider' => $this->provider,
            'account' => $this->account,
            'currency' => $this->currency,
            'direction' => $this->direction,
            'amount' => $this->amount,
            'transaction_date' => $this->transaction_date,
            'counterparty_name' => $this->counterparty_name,
            'counterparty_inn' => $this->counterparty_inn,
            'reference' => $this->reference,
            'purpose' => $this->purpose,
        ];
    }
}
