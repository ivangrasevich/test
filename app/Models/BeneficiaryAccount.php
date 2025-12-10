<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\BeneficiaryAccount.
 *
 * @property int $id
 * @property int $beneficiary_id
 *
 * @property string|null $ifx_account_id
 *
 * @property string $currency
 * @property string|null $account_holder
 * @property string|null $nickname
 *
 * @property string|null $account_number
 * @property string|null $iban
 * @property string|null $sort_code
 * @property string|null $swift_bic
 *
 * @property string|null $default_reference
 *
 * @property string|null $bank_name
 * @property string|null $bank_country
 *
 * @property string $status
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Beneficiary $beneficiary
 *
 * @method static Builder|BeneficiaryAccount newModelQuery()
 * @method static Builder|BeneficiaryAccount newQuery()
 * @method static Builder|BeneficiaryAccount query()
 */
class BeneficiaryAccount extends Model
{
    use HasFactory;

    /**
     * Массово заполняемые поля.
     */
    protected $fillable = [
        'beneficiary_id',
        'ifx_account_id',

        'currency',
        'account_holder',
        'nickname',

        'account_number',
        'iban',
        'sort_code',
        'swift_bic',

        'default_reference',

        'bank_name',
        'bank_country',

        'status',
    ];

    /**
     * Касты типов.
     */
    protected $casts = [
    ];

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'beneficiary_account_id');
    }
}
