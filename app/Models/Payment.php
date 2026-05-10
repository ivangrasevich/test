<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use App\Services\BankAccessService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\Payment.
 *
 * @property int $id
 * @property int|null $client_id
 * @property int $magma_payment_request_id
 * @property int|null $beneficiary_account_id
 * @property string|null $external_payment_id
 * @property int $amount
 * @property string $currency
 * @property string $type
 * @property string $provider
 * @property string $full_reference
 * @property string|null $payment_reason
 * @property string $status
 * @property string|null $bank_status
 * @property int|null $approved_by_id
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Client|null $client
 * @property-read MagmaPaymentRequest|null $magmaPaymentRequest
 * @property-read BeneficiaryAccount|null $beneficiaryAccount
 * @property-read User|null $approvedBy
 *
 * @method static Builder|Payment newModelQuery()
 * @method static Builder|Payment newQuery()
 * @method static Builder|Payment query()
 * @method static Builder|Payment filterRequest(array $filters)
 * @method static Builder|Payment forUser(User $user)
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'magma_payment_request_id',
        'beneficiary_account_id',

        'external_payment_id',

        'amount',
        'currency',
        'type',
        'provider',

        'full_reference',
        'payment_reason',

        'status',
        'bank_status',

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

        if (!empty($filters['transaction_id'])) {
            $txId = trim((string) $filters['transaction_id']);

            $query->whereHas('magmaPaymentRequest', static function (Builder $q) use ($txId): void {
                $q->where('transaction_id', $txId);
            });
        }

        return $query;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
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

    public function scopeForUser(Builder $query, User $user): Builder
    {
        $allowed = app(BankAccessService::class)->allowedBanksFor($user);

        return $query->whereIn('provider', $allowed);
    }
}
