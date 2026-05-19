<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatementSourceEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $client_id
 * @property string $provider
 * @property StatementSourceEnum $source
 * @property string|null $external_id
 * @property string|null $account_number
 * @property string|null $iban
 * @property string $currency
 * @property string|null $label
 * @property bool $is_active
 */
class ProviderAccount extends Model
{
    protected $fillable = [
        'client_id',
        'provider',
        'source',
        'external_id',
        'account_number',
        'iban',
        'currency',
        'label',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'source' => StatementSourceEnum::class,
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function statementRequests(): HasMany
    {
        return $this->hasMany(StatementRequest::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StatementTransaction::class);
    }
}
