<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\BeneficiaryAddress.
 *
 * @property int $id
 * @property int $beneficiary_id
 *
 * @property string|null $address_line1
 * @property string|null $address_line2
 * @property string|null $city
 * @property string|null $postcode
 * @property string|null $country
 *
 * @property bool $is_primary
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Beneficiary $beneficiary
 *
 * @method static Builder|BeneficiaryAddress newModelQuery()
 * @method static Builder|BeneficiaryAddress newQuery()
 * @method static Builder|BeneficiaryAddress query()
 */
class BeneficiaryAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'beneficiary_id',
        'address_line1',
        'address_line2',
        'city',
        'postcode',
        'country',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'bool',
    ];

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }
}
