<?php

declare(strict_types=1);

namespace App\HttpRepositories\Magma\Requests;

use Spatie\LaravelData\Data;

final class NotifyPaymentStatusRequestDTO extends Data
{
    public function __construct(
        public string $transaction_id,
        public string $status,
        public string $origin,
        public string $webhook_path,
        public string $webhook_access_token,
    ) {}

    /**
     * Только данные для тела запроса — без служебных полей маршрутизации.
     */
    public function toPayload(): array
    {
        return [
            'transaction_id' => $this->transaction_id,
            'status'         => $this->status,
            'origin'         => $this->origin,
        ];
    }
}
