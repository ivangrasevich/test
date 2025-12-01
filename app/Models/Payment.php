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
 * @property string|null $ifx_payment_id
 * @property string|null $ifx_batch_id
 *
 * @property int $amount
 * @property string $currency
 * @property string $type
 *
 * @property string|null $reference
 * @property string|null $reference_2
 *
 * @property Carbon|null $send_on
 * @property Carbon|null $arrive_by
 *
 * @property string|null $payment_method
 * @property string|null $charge_method
 *
 * @property string|null $purpose_code
 * @property string|null $invoice_number
 * @property Carbon|null $invoice_date
 *
 * @property string|null $ultimate_debtor_name
 * @property string|null $ultimate_debtor_identification_number
 * @property string|null $ultimate_debtor_street_name
 * @property string|null $ultimate_debtor_building_number
 * @property string|null $ultimate_debtor_building_name
 * @property string|null $ultimate_debtor_city
 * @property string|null $ultimate_debtor_country
 * @property string|null $ultimate_debtor_postcode
 *
 * @property string $status
 * @property string|null $ifx_status
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read MagmaPaymentRequest $magmaPaymentRequest
 * @property-read BeneficiaryAccount|null $beneficiaryAccount
 *
 * @method static Builder|Payment newModelQuery()
 * @method static Builder|Payment newQuery()
 * @method static Builder|Payment query()
 * @method static Builder|Payment filterRequest()
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'magma_payment_request_id',
        'beneficiary_account_id',

        'ifx_payment_id',
        'ifx_batch_id',

        'amount',
        'currency',
        'type',

        'reference',
        'reference_2',

        'send_on',
        'arrive_by',

        'payment_method',
        'charge_method',

        'purpose_code',
        'invoice_number',
        'invoice_date',

        'ultimate_debtor_name',
        'ultimate_debtor_identification_number',
        'ultimate_debtor_street_name',
        'ultimate_debtor_building_number',
        'ultimate_debtor_building_name',
        'ultimate_debtor_city',
        'ultimate_debtor_country',
        'ultimate_debtor_postcode',

        'status',
        'ifx_status',
    ];

    protected $casts = [
        'send_on' => 'date',
        'arrive_by' => 'date',
        'invoice_date' => 'date',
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

            $query->whereHas(
                'beneficiaryAccount.beneficiary',
                static function (Builder $q) use ($beneficiaryName): void {
                    $q->where('name', $beneficiaryName);
                }
            );
        }

        if (!empty($filters['iban'])) {
            $iban = trim((string) $filters['iban']);

            $query->whereHas(
                'beneficiaryAccount',
                static function (Builder $q) use ($iban): void {
                    $q->where('iban', $iban);
                }
            );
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
}
