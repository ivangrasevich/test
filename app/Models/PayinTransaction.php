<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $client_id
 * @property int $provider_account_id
 * @property string $source_transaction_id
 * @property string $external_transaction_id
 * @property string $currency
 * @property int $amount
 * @property Carbon $transaction_date
 * @property string|null $counterparty_name
 * @property string|null $reference
 * @property string|null $purpose
 * @property string|null $beneficiary_virtual_account
 * @property Carbon|null $consumed_at
 */
class PayinTransaction extends Model
{
    protected $fillable = [
        'client_id',
        'provider_account_id',
        'source_transaction_id',
        'external_transaction_id',
        'currency',
        'amount',
        'transaction_date',
        'counterparty_name',
        'reference',
        'purpose',
        'beneficiary_virtual_account',
        'consumed_at',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'consumed_at' => 'datetime',
        'amount' => 'integer',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }
}
