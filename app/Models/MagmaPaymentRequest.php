<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\MagmaPaymentRequest.
 *
 * @property int $id
 *
 * @property string $external_key
 * @property string|null $external_type
 * @property string|null $external_status
 *
 * @property int $amount
 * @property string $currency
 *
 * @property string|null $wallet_id
 * @property string|null $payment_execution_type
 * @property string|null $payment_channel_type
 * @property string|null $vendor
 *
 * @property string|null $full_reference
 * @property string|null $reference
 * @property Carbon|null $valued_at
 * @property Carbon|null $created_at_magma
 * @property Carbon|null $completed_at_magma
 *
 * @property string|null $payee_name
 * @property string|null $payee_iban
 * @property string|null $payee_bank_name
 * @property string|null $payee_bank_country
 * @property string|null $payee_swift_code
 * @property string|null $payee_profile_type
 * @property string|null $payee_address_country
 * @property string|null $payee_address_city
 * @property string|null $payee_address_post_code
 * @property string|null $payee_address_line1
 * @property string|null $payee_address_line2
 *
 * @property string|null $payer_name
 * @property string|null $payer_iban
 * @property string|null $payer_bank_name
 * @property string|null $payer_bank_country
 * @property string|null $payer_wallet_id
 * @property string|null $payer_profile_type
 * @property string|null $payer_address_country
 * @property string|null $payer_address_city
 * @property string|null $payer_address_post_code
 * @property string|null $payer_address_line1
 * @property string|null $payer_address_line2
 *
 * @property string $status
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder|MagmaPaymentRequest newModelQuery()
 * @method static Builder|MagmaPaymentRequest newQuery()
 * @method static Builder|MagmaPaymentRequest query()
 */
class MagmaPaymentRequest extends Model
{
    use HasFactory;

    /**
     * Массово заполняемые поля.
     */
    protected $fillable = [
        'external_key',
        'external_type',
        'external_status',

        'amount',
        'currency',

        'wallet_id',
        'payment_execution_type',
        'payment_channel_type',
        'vendor',

        'full_reference',
        'reference',
        'valued_at',
        'created_at_magma',
        'completed_at_magma',

        'payee_name',
        'payee_iban',
        'payee_bank_name',
        'payee_bank_country',
        'payee_swift_code',
        'payee_profile_type',
        'payee_address_country',
        'payee_address_city',
        'payee_address_post_code',
        'payee_address_line1',
        'payee_address_line2',

        'payer_name',
        'payer_iban',
        'payer_bank_name',
        'payer_bank_country',
        'payer_wallet_id',
        'payer_profile_type',
        'payer_address_country',
        'payer_address_city',
        'payer_address_post_code',
        'payer_address_line1',
        'payer_address_line2',

        'status',
    ];

    /**
     * Касты типов.
     */
    protected $casts = [
        'valued_at' => 'datetime',
        'created_at_magma' => 'datetime',
        'completed_at_magma' => 'datetime',
    ];

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'magma_payment_request_id');
    }
}
