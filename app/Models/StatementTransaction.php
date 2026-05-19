<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $provider_account_id
 * @property int $statement_request_id
 * @property string $external_transaction_id
 * @property Carbon $transaction_date
 * @property Carbon|null $value_date
 * @property string|null $doc_number
 * @property int $amount
 * @property string $currency
 * @property string $direction debit|credit
 * @property int|null $balance_after
 * @property string|null $counterparty_name
 * @property string|null $counterparty_account
 * @property string|null $counterparty_swift
 * @property string|null $counterparty_sort_code
 * @property string|null $counterparty_inn
 * @property string|null $counterparty_bik
 * @property string|null $reference
 * @property string|null $reason_for_return
 * @property string|null $purpose
 * @property string|null $bank_ref
 * @property Carbon|null $sent_to_magma_at
 */
class StatementTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider_account_id',
        'statement_request_id',
        'external_transaction_id',
        'transaction_date',
        'value_date',
        'doc_number',
        'amount',
        'currency',
        'direction',
        'balance_after',
        'counterparty_name',
        'counterparty_account',
        'counterparty_swift',
        'counterparty_sort_code',
        'counterparty_inn',
        'counterparty_bik',
        'reference',
        'reason_for_return',
        'purpose',
        'bank_ref',
        'sent_to_magma_at',
        'created_at',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'value_date' => 'date',
        'balance_after' => 'integer',
        'sent_to_magma_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    public function statementRequest(): BelongsTo
    {
        return $this->belongsTo(StatementRequest::class);
    }

    public function isSentToMagma(): bool
    {
        return $this->sent_to_magma_at !== null;
    }
}
