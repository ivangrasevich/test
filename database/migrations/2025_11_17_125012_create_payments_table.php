<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // --- Идентификаторы и статусы в Magma ---
            $table->string('external_key')->unique();
            $table->string('external_type')->nullable();    // data.type (PAYOUT и т.п.)
            $table->string('external_status')->nullable();  // data.status (COMPLETED и т.п.)

            // --- Основные параметры платежа ---
            $table->bigInteger('amount');
            $table->string('currency');

            $table->string('magma_wallet_id')->nullable(); // data.wallet_id
            $table->string('payment_execution_type')->nullable(); // data.payment_execution_type
            $table->string('payment_channel_type')->nullable();   // data.payment_channel_type
            $table->string('vendor')->nullable();                 // data.vendor

            $table->string('transport_type')->nullable();         // data.transport_type

            // Magma бенефициары/аккаунты
            $table->string('magma_beneficiary_id')->nullable();         // data.beneficiary_id
            $table->string('magma_beneficiary_account_id')->nullable(); // data.beneficiary_account_id

            // Флаги
            $table->boolean('is_own_funds_transfer')->default(false);   // data.is_own_funds_transfer
            $table->boolean('is_advance_transaction')->default(false);  // data.is_advance_transaction

            // референсы, которые пойдут в ibanq
            $table->string('full_reference', 255)->nullable(); // data.full_reference
            $table->string('reference', 255)->nullable();      // data.reference
            $table->string('reference_2', 255)->nullable();    // data.reference_2, если пригодится

            // даты, как мы их будем понимать
            $table->timestamp('created_at_external')->nullable();        // data.created_at
            $table->timestamp('completed_at_external')->nullable();      // data.completed_at
            $table->timestamp('valued_at')->nullable();                  // data.valued_at
            $table->timestamp('last_operation_at_external')->nullable(); // data.last_operation_date
            $table->string('approved_at_external')->nullable();          // data.approved_at (там сейчас "n/a")

            // --- PAYER (отправитель) — только самое нужное ---
            $table->string('payer_name')->nullable();
            $table->string('payer_profile_type')->nullable();          // data.payer.profile_type
            $table->string('payer_iban')->nullable();                  // data.payer.iban
            $table->string('payer_bank_name')->nullable();             // data.payer.bank_name
            $table->string('payer_bank_country')->nullable();          // data.payer.bank_country
            $table->string('payer_wallet_id')->nullable();             // data.payer.wallet_id
            $table->string('payer_business_profile_id')->nullable();   // data.payer.business_profile_id

            // новые поля по последним обновлениям
            $table->string('payer_sort_code')->nullable();             // data.payer.sort_code
            $table->string('payer_swift_code')->nullable();            // data.payer.swift_code
            $table->string('payer_registration_number')->nullable();   // data.payer.registration_number
            $table->string('payer_country_of_incorporation')->nullable(); // data.payer.country_of_incorporation

            $table->json('payer_address_json')->nullable(); // data.payer.address.*

            // --- PAYEE (получатель) — то, что нужно для бенефициара/аккаунта ---
            $table->string('payee_name')->nullable();              // data.payee.name
            $table->string('payee_profile_type')->nullable();      // data.payee.profile_type
            $table->string('payee_iban')->nullable();              // data.payee.iban
            $table->string('payee_account_number')->nullable();    // data.payee.account_number
            $table->string('payee_account_holder')->nullable();    // data.payee.account_holder

            $table->string('payee_bank_name')->nullable();         // data.payee.bank_name
            $table->string('payee_bank_country', 2)->nullable();   // data.payee.bank_country
            $table->string('payee_swift_code', 32)->nullable();    // data.payee.swift_code

            // новые поля payee
            $table->string('payee_wallet_id')->nullable();               // data.payee.wallet_id
            $table->string('payee_sort_code')->nullable();               // data.payee.sort_code
            $table->string('payee_correspondent_bank_swift')->nullable();   // data.payee.correspondent_bank_swift
            $table->string('payee_correspondent_bank_name')->nullable();    // data.payee.correspondent_bank_name
            $table->string('payee_correspondent_bank_account')->nullable(); // data.payee.correspondent_bank_account

            $table->json('payee_address_json')->nullable(); // data.payee.address.*

            // --- Высокоуровневая бизнес-инфо (чтобы в UI понимать контекст) ---
            $table->unsignedBigInteger('customer_id')->nullable(); // data.customer_id
            $table->string('company_name')->nullable();            // data.company_name
            $table->string('business_profile_id')->nullable();     // data.business_profile_id
            $table->string('profile_type')->nullable();            // data.profile_type

            $table->string('market_id')->nullable();               // data.market.id
            $table->string('market_name')->nullable();             // data.market.name

            $table->string('bank_institution_name')->nullable();   // data.bank_institution.name
            $table->string('bank_institution_id')->nullable();     // data.bank_institution.id

            // --- Поля интеграции с ibanq ---
            $table->string('ibanq_wallet_id')->nullable();
            $table->string('ibanq_beneficiary_id')->nullable();
            $table->string('ibanq_beneficiary_account_id')->nullable();
            $table->string('ibanq_payment_id')->nullable();

            // наш внутренний статус процесса (НЕ статус ibanq)
            $table->string('status', 32)->index(); // базовый индекс уже есть

            $table->text('error_message')->nullable();

            $table->timestamps();

            /**
             * ИНДЕКСЫ
             */

            // воркеры/очередь: выборка по статусу, отсортированная по created_at
            $table->index(['status', 'created_at'], 'payments_status_created_at_index');

            // быстрая привязка webhooks/пуллинга из ibanq к нашему платежу
            $table->unique('ibanq_payment_id', 'payments_ibanq_payment_id_unique');

            // история по клиенту
            $table->index('customer_id', 'payments_customer_id_index');

            // история по бизнес-профилю
            $table->index('business_profile_id', 'payments_business_profile_id_index');

            // линк Magma → наш payment по account’у
            $table->index('magma_beneficiary_account_id', 'payments_magma_benef_acc_id_index');

            // частый поиск саппортом по референсу
            $table->index('reference', 'payments_reference_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
