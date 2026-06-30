<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatementRequestStatusEnum;
use App\Enums\StatementSourceEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $client_id
 * @property int $provider_account_id
 * @property string $transaction_id
 * @property StatementRequestStatusEnum $status
 * @property StatementSourceEnum $source
 * @property Carbon $period_from
 * @property Carbon $period_to
 * @property string|null $origin
 * @property bool $auto_send_to_magma
 * @property string|null $delivery_email
 * @property string|null $client_name
 * @property string|null $account_name
 * @property int $attempts
 * @property string|null $error_message
 * @property Carbon|null $completed_at
 * @property Carbon|null $report_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Client $client
 * @property-read ProviderAccount $providerAccount
 * @property-read StatementTransaction[] $transactions
 */
class StatementRequest extends Model
{
    protected $fillable = [
        'client_id',
        'provider_account_id',
        'transaction_id',
        'status',
        'source',
        'period_from',
        'period_to',
        'auto_send_to_magma',
        'delivery_email',
        'client_name',
        'account_name',
        'origin',
        'attempts',
        'error_message',
        'completed_at',
        'report_sent_at',
    ];

    protected $casts = [
        'status' => StatementRequestStatusEnum::class,
        'source' => StatementSourceEnum::class,
        'period_from' => 'date',
        'period_to' => 'date',
        'auto_send_to_magma' => 'boolean',
        'attempts' => 'integer',
        'completed_at' => 'datetime',
        'report_sent_at' => 'datetime',
    ];

    public function scopeForTelebankDelivery(Builder $query): Builder
    {
        return $query->whereNotNull('delivery_email');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StatementTransaction::class);
    }
}
