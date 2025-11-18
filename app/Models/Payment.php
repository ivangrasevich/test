<?php
declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * App\Models\Payment.
 *
 *
 * @property int $id
 *
 * --- Идентификаторы и статусы в Magma ---
 * @property string $external_key                 // data.key
 * @property string|null $external_type           // data.type (PAYOUT и т.п.)
 * @property string|null $external_status         // data.status (COMPLETED и т.п.)
 *
 * --- Основные параметры платежа ---
 * @property int $amount                          // data.amount
 * @property string $currency                     // data.currency
 * @property string|null $magma_wallet_id         // data.wallet_id
 * @property string|null $payment_execution_type  // data.payment_execution_type
 * @property string|null $payment_channel_type    // data.payment_channel_type
 * @property string|null $vendor                  // data.vendor
 * @property string|null $transport_type          // data.transport_type
 *
 * --- Magma бенефициары / флаги ---
 * @property string|null $magma_beneficiary_id           // data.beneficiary_id
 * @property string|null $magma_beneficiary_account_id   // data.beneficiary_account_id
 * @property bool $is_own_funds_transfer                 // data.is_own_funds_transfer
 * @property bool $is_advance_transaction                // data.is_advance_transaction
 *
 * --- Референсы / описания ---
 * @property string|null $full_reference         // data.full_reference
 * @property string|null $reference              // data.reference
 * @property string|null $reference_2            // data.reference_2
 *
 * --- Внешние даты Magma ---
 * @property Carbon|null $created_at_external          // data.created_at
 * @property Carbon|null $completed_at_external        // data.completed_at
 * @property Carbon|null $valued_at                    // data.valued_at
 * @property Carbon|null $last_operation_at_external   // data.last_operation_date
 * @property string|null $approved_at_external         // data.approved_at (строка, т.к. там "n/a")
 *
 * --- Payer (отправитель) ---
 * @property string|null $payer_name
 * @property string|null $payer_profile_type           // data.payer.profile_type
 * @property string|null $payer_iban                   // data.payer.iban
 * @property string|null $payer_bank_name              // data.payer.bank_name
 * @property string|null $payer_bank_country           // data.payer.bank_country
 * @property string|null $payer_wallet_id              // data.payer.wallet_id
 * @property string|null $payer_business_profile_id    // data.payer.business_profile_id
 * @property string|null $payer_sort_code              // data.payer.sort_code
 * @property string|null $payer_swift_code             // data.payer.swift_code
 * @property string|null $payer_registration_number    // data.payer.registration_number
 * @property string|null $payer_country_of_incorporation // data.payer.country_of_incorporation
 * @property array|null $payer_address_json            // data.payer.address.*
 *
 * --- Payee (получатель) ---
 * @property string|null $payee_name
 * @property string|null $payee_profile_type           // data.payee.profile_type
 * @property string|null $payee_iban                   // data.payee.iban
 * @property string|null $payee_account_number         // data.payee.account_number
 * @property string|null $payee_account_holder         // data.payee.account_holder
 * @property string|null $payee_bank_name              // data.payee.bank_name
 * @property string|null $payee_bank_country           // data.payee.bank_country
 * @property string|null $payee_swift_code             // data.payee.swift_code
 * @property string|null $payee_wallet_id              // data.payee.wallet_id
 * @property string|null $payee_sort_code              // data.payee.sort_code
 * @property string|null $payee_correspondent_bank_swift   // data.payee.correspondent_bank_swift
 * @property string|null $payee_correspondent_bank_name    // data.payee.correspondent_bank_name
 * @property string|null $payee_correspondent_bank_account // data.payee.correspondent_bank_account
 * @property array|null $payee_address_json            // data.payee.address.*
 *
 * --- Бизнес-контекст ---
 * @property int|null $customer_id               // data.customer_id
 * @property string|null $company_name           // data.company_name
 * @property string|null $business_profile_id    // data.business_profile_id
 * @property string|null $profile_type           // data.profile_type
 * @property string|null $market_id              // data.market.id
 * @property string|null $market_name            // data.market.name
 * @property string|null $bank_institution_name  // data.bank_institution.name
 * @property string|null $bank_institution_id    // data.bank_institution.id
 *
 * --- Интеграция с ibanq ---
 * @property string|null $ibanq_wallet_id
 * @property string|null $ibanq_beneficiary_id
 * @property string|null $ibanq_beneficiary_account_id
 * @property string|null $ibanq_payment_id
 *
 * --- Внутренний статус нашего процесса (не Magma/ibanq) ---
 * @property string $status
 * @property string|null $error_message
 *
 * --- Технические timestamps Laravel ---
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * --- Builder-шорткаты для IDE ---
 * @method static Builder|Payment whereId($value)
 * @method static Builder|Payment whereExternalKey($value)
 * @method static Builder|Payment whereExternalStatus($value)
 * @method static Builder|Payment whereStatus($value)
 * @method static Builder|Payment whereCustomerId($value)
 * @method static Builder|Payment whereIbanqPaymentId($value)
 * @method static Builder|Payment newModelQuery()
 * @method static Builder|Payment newQuery()
 * @method static Builder|Payment query()
 *
 * @mixin \Eloquent
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_key',
        'external_type',
        'external_status',

        'amount',
        'currency',
        'magma_wallet_id',
        'payment_execution_type',
        'payment_channel_type',
        'vendor',
        'transport_type',

        'magma_beneficiary_id',
        'magma_beneficiary_account_id',
        'is_own_funds_transfer',
        'is_advance_transaction',

        'full_reference',
        'reference',
        'reference_2',

        'created_at_external',
        'completed_at_external',
        'valued_at',
        'last_operation_at_external',
        'approved_at_external',

        // Payer
        'payer_name',
        'payer_profile_type',
        'payer_iban',
        'payer_bank_name',
        'payer_bank_country',
        'payer_wallet_id',
        'payer_business_profile_id',
        'payer_sort_code',
        'payer_swift_code',
        'payer_registration_number',
        'payer_country_of_incorporation',
        'payer_address_json',

        // Payee
        'payee_name',
        'payee_profile_type',
        'payee_iban',
        'payee_account_number',
        'payee_account_holder',
        'payee_bank_name',
        'payee_bank_country',
        'payee_swift_code',
        'payee_wallet_id',
        'payee_sort_code',
        'payee_correspondent_bank_swift',
        'payee_correspondent_bank_name',
        'payee_correspondent_bank_account',
        'payee_address_json',

        // Бизнес-контекст
        'customer_id',
        'company_name',
        'business_profile_id',
        'profile_type',
        'market_id',
        'market_name',
        'bank_institution_name',
        'bank_institution_id',

        // ibanq
        'ibanq_wallet_id',
        'ibanq_beneficiary_id',
        'ibanq_beneficiary_account_id',
        'ibanq_payment_id',

        'status',
        'error_message',
    ];

    protected $casts = [
        'payer_address_json'          => 'array',
        'payee_address_json'          => 'array',
        'created_at_external'         => 'datetime',
        'completed_at_external'       => 'datetime',
        'valued_at'                   => 'datetime',
        'last_operation_at_external'  => 'datetime',

        'is_own_funds_transfer'       => 'boolean',
        'is_advance_transaction'      => 'boolean',
    ];
}
