<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\Payment.
 *
 * @property int $id
 * @property int $magma_payment_request_id
 * @property int|null $beneficiary_account_id
 *
 * @property string|null $external_payment_id
 *
 * @property int $amount
 * @property string $currency
 * @property string $type
 *
 * @property string $full_reference
 *
 * @property string|null $purpose_code
 * @property string|null $invoice_number
 * @property Carbon|null $invoice_date
 *
 * @property string $status
 * @property string|null $ifx_status
 *
 * @property int|null $approved_by_id
 * @property Carbon|null $approved_at
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read MagmaPaymentRequest $magmaPaymentRequest
 * @property-read BeneficiaryAccount|null $beneficiaryAccount
 * @property-read User|null $approvedBy
 *
 * @method static Builder|Payment newModelQuery()
 * @method static Builder|Payment newQuery()
 * @method static Builder|Payment query()
 * @method static Builder|Payment filterRequest(array $filters)
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'magma_payment_request_id',
        'beneficiary_account_id',

        'external_payment_id',

        'amount',
        'currency',
        'type',

        'full_reference',

        'purpose_code',
        'invoice_number',
        'invoice_date',

        'status',
        'ifx_status',

        'approved_by_id',
        'approved_at',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * Фильтрация по данным запроса (status, beneficiary_name, iban).
     *
     * @param  Builder  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilterRequest(Builder $query, array $filters): Builder
    {
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['beneficiary_name'])) {
            $beneficiaryName = trim((string) $filters['beneficiary_name']);

            $query->whereHas('beneficiaryAccount.beneficiary', static function (Builder $q) use ($beneficiaryName): void {
                // лучше "как люди ищут" (частичное совпадение), вместо строгого =
                $q->where('name', 'like', '%' . addcslashes($beneficiaryName, '%_') . '%');
            });
        }

        if (!empty($filters['iban'])) {
            $iban = trim((string) $filters['iban']);

            $query->whereHas('beneficiaryAccount', static function (Builder $q) use ($iban): void {
                $q->where('iban', $iban);
            });
        }

        if (!empty($filters['account_number'])) {
            $acc = trim((string) $filters['account_number']);

            $query->whereHas('beneficiaryAccount', static function (Builder $q) use ($acc): void {
                $q->where('account_number', $acc);
            });
        }

        return $query;
    }

    public function magmaPaymentRequest(): BelongsTo
    {
        return $this->belongsTo(MagmaPaymentRequest::class);
    }

    public function beneficiaryAccount(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryAccount::class, 'beneficiary_account_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }
}
