<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\Beneficiary.
 *
 * @property int $id
 *
 * @property string|null $ifx_beneficiary_id
 *
 * @property string $beneficiary_type
 * @property string $provider
 * @property string|null $first_names
 * @property string|null $last_name
 * @property string|null $company_name
 * @property string $name
 *
 * @property string|null $unique_reference
 * @property string|null $phone
 * @property string|null $email
 *
 * @property string $status
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Collection<BeneficiaryAddress> $addresses
 *
 * @method static Builder|Beneficiary newModelQuery()
 * @method static Builder|Beneficiary newQuery()
 * @method static Builder|Beneficiary query()
 */
class Beneficiary extends Model
{
    use HasFactory;

    protected $fillable = [
        'ifx_beneficiary_id',

        'beneficiary_type',
        'first_names',
        'last_name',
        'company_name',
        'name',
        'provider',

        'unique_reference',
        'phone',
        'email',

        'status',
    ];

    protected $casts = [
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(BeneficiaryAddress::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(BeneficiaryAccount::class);
    }
}
