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
        Schema::create('magma_payment_requests', function (Blueprint $table) {
            $table->bigIncrements('id');

            // --- Идентификаторы и статусы Magma ---
            $table->string('external_key', 64)->unique();   // data.key
            $table->string('external_type', 32)->nullable()->index();   // data.type
            $table->string('external_status', 32)->nullable(); // data.status

            // --- Основные параметры платежа ---
            $table->bigInteger('amount'); // в минимальных единицах
            $table->string('currency', 32);

            $table->string('wallet_id', 64)->nullable(); // data.wallet_id

            // Внешние идентификаторы из Magma
            $table->string('external_beneficiary_id', 90)->nullable();
            $table->string('external_beneficiary_account_id', 90)->nullable();

            $table->string('payment_execution_type', 32)->nullable();
            $table->string('payment_channel_type', 32)->nullable();
            $table->string('vendor', 32)->nullable();

            // Флаги из Magma
            $table->boolean('is_own_funds_transfer')->default(false);
            $table->boolean('is_advance_transaction')->default(false);

            $table->string('company_name', 255)->nullable();
            $table->string('reference', 255)->nullable();
            $table->string('reference_2', 255)->nullable();
            $table->dateTime('valued_at')->nullable();
            $table->dateTime('created_at_magma')->nullable();
            $table->dateTime('completed_at_magma')->nullable();

            // Идентификаторы клиента на стороне Magma
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('business_profile_id', 90)->nullable();

            // --- Денормализованные данные по payee (бенефициар) ---
            $table->string('payee_name', 255)->nullable();
            $table->string('payee_firstName', 255)->nullable();
            $table->string('payee_lastName', 255)->nullable();
            $table->string('payee_iban', 128)->nullable()->index();
            $table->string('payee_bank_name', 255)->nullable();
            $table->string('payee_bank_country')->nullable();
            $table->string('payee_swift_code', 64)->nullable()->index();
            $table->string('payee_profile_type', 64)->nullable();
            $table->string('payee_account_holder', 255)->nullable();
            $table->string('payee_account_number', 255)->nullable();

            $table->string('payee_address_country')->nullable();
            $table->string('payee_address_city', 128)->nullable();
            $table->string('payee_address_post_code', 64)->nullable();
            $table->string('payee_address_line1', 255)->nullable();
            $table->string('payee_address_line2', 255)->nullable();

            // --- Денормализованные данные по payer ---
            $table->string('payer_name', 255)->nullable();
            $table->string('payer_firstName', 255)->nullable();
            $table->string('payer_lastName', 255)->nullable();
            $table->string('payer_iban', 34)->nullable();
            $table->string('payer_bank_name', 255)->nullable();
            $table->string('payer_bank_country')->nullable();
            $table->string('payer_wallet_id', 90)->nullable();
            $table->string('payer_profile_type', 64)->nullable();

            $table->string('payer_address_country', 10)->nullable();
            $table->string('payer_address_city', 128)->nullable();
            $table->string('payer_address_post_code', 32)->nullable();
            $table->string('payer_address_line1', 255)->nullable();
            $table->string('payer_address_line2', 255)->nullable();

            // Внутренний статус обработки на нашей стороне
            $table->string('status', 64)->default('new');

            $table->timestamps();

            // Дополнительные индексы
            $table->index('status', 'idx_magma_payment_requests_status');
            $table->index('external_status', 'idx_magma_payment_requests_external_status');
            $table->index('external_beneficiary_id', 'idx_magma_payment_requests_ext_ben_id');
            $table->index('external_beneficiary_account_id', 'idx_magma_payment_requests_ext_ben_acc_id');
            $table->index('customer_id', 'idx_magma_payment_requests_customer_id');
            $table->index('business_profile_id', 'idx_magma_payment_requests_business_profile_id');
            $table->index('payee_profile_type', 'idx_magma_payment_requests_payee_profile_type');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('magma_payment_requests');
    }
};
