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
 * @property int|null $client_id
 *
 * @property string $transaction_id
 * @property string $unique_reference
 * @property int $amount
 * @property string $currency
 * @property string $full_reference
 * @property string|null $payment_purpose_description
 * @property string|null $payment_purpose_code
 * @property Carbon|null $created_at_magma
 *
 * @property string|null $external_beneficiary_account_id
 * @property string|null $external_beneficiary_id
 *
 * @property string $payer_iban
 * @property string $payer_name
 * @property string|null $payer_bank_name
 * @property string|null $payer_sort_code
 * @property string|null $payer_wallet_id
 * @property string|null $payer_swift_code
 * @property string $payer_bank_country
 * @property string $payer_profile_type
 * @property string $payer_business_profile_id
 * @property string|null $payer_registration_number
 * @property string|null $payer_country_of_incorporation
 * @property string $payer_address_city
 * @property string $payer_address_country
 * @property string $payer_address_post_code
 * @property string $payer_address_street
 * @property string $payer_address_line1
 * @property string|null $payer_address_line2
 *
 * @property string|null $payee_inn
 * @property string|null $payee_iban
 * @property string $payee_name
 * @property string $payee_address_city
 * @property string $payee_address_country
 * @property string $payee_address_post_code
 * @property string $payee_address_line1
 * @property string|null $payee_address_line2
 * @property string|null $payee_code_vo
 * @property string|null $payee_bank_name
 * @property string|null $payee_sort_code
 * @property string|null $payee_wallet_id
 * @property string $payee_swift_code
 * @property string|null $payee_second_name
 * @property string|null $payee_bank_country
 * @property string $payee_profile_type
 * @property string $payee_account_holder
 * @property string|null $payee_account_number
 * @property string $payee_beneficiary_id
 * @property string|null $payee_account_holder_2
 * @property string|null $payee_business_profile_id
 * @property string|null $payee_registration_number
 * @property string|null $payee_correspondent_bank_name
 * @property string|null $payee_correspondent_bank_swift
 * @property string|null $payee_country_of_incorporation
 * @property string|null $payee_correspondent_bank_account
 *
 * @property string $beneficiary_registry_id
 * @property string|null $beneficiary_registry_type
 * @property string|null $beneficiary_registry_country
 * @property string|null $beneficiary_registry_canonical_name
 * @property string|null $beneficiary_registry_company_name
 * @property string|null $beneficiary_registry_registration_number
 * @property string|null $beneficiary_registry_inn
 * @property string|null $beneficiary_registry_country_of_incorporation
 * @property Carbon|null $beneficiary_registry_created_at
 * @property Carbon|null $beneficiary_registry_updated_at
 *
 * @property array|null $errors
 * @property string $status
 * @property string $origin
 *
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property-read Payment|null $payment
 *
 * @method static Builder|MagmaPaymentRequest newModelQuery()
 * @method static Builder|MagmaPaymentRequest newQuery()
 * @method static Builder|MagmaPaymentRequest query()
 */
class MagmaPaymentRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'transaction_id',
        'amount',
        'currency',
        'full_reference',
        'created_at_magma',

        'external_beneficiary_account_id',
        'external_beneficiary_id',

        'payer_iban',
        'payer_name',
        'payer_bank_name',
        'payer_sort_code',
        'payer_wallet_id',
        'payer_swift_code',
        'payer_bank_country',
        'payer_profile_type',
        'payer_business_profile_id',
        'payer_registration_number',
        'payer_country_of_incorporation',
        'payer_address_city',
        'payer_address_country',
        'payer_address_post_code',
        'payer_address_street',
        'payer_address_line1',
        'payer_address_line2',

        'payee_inn',
        'payee_iban',
        'payee_name',
        'payee_address_city',
        'payee_address_country',
        'payee_address_post_code',
        'payee_address_line1',
        'payee_address_line2',
        'payee_code_vo',
        'payee_bank_name',
        'payee_sort_code',
        'payee_wallet_id',
        'payee_swift_code',
        'payee_second_name',
        'payee_bank_country',
        'payee_profile_type',
        'payee_account_holder',
        'payee_account_number',
        'payee_beneficiary_id',
        'payee_account_holder_2',
        'payee_business_profile_id',
        'payee_registration_number',
        'payee_correspondent_bank_name',
        'payee_correspondent_bank_swift',
        'payee_country_of_incorporation',
        'payee_correspondent_bank_account',

        'beneficiary_registry_id',
        'beneficiary_registry_type',
        'beneficiary_registry_country',
        'beneficiary_registry_canonical_name',
        'beneficiary_registry_company_name',
        'beneficiary_registry_registration_number',
        'beneficiary_registry_inn',
        'beneficiary_registry_country_of_incorporation',
        'beneficiary_registry_created_at',
        'beneficiary_registry_updated_at',

        'status',
        'errors',
        'origin',
    ];

    protected $casts = [
        'created_at_magma'                 => 'datetime',
        'beneficiary_registry_created_at'  => 'datetime',
        'beneficiary_registry_updated_at'  => 'datetime',
        'errors'                           => 'array',

    ];

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'magma_payment_request_id');
    }
}
