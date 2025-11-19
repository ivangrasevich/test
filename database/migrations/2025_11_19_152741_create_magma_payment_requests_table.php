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
            $table->string('payment_execution_type', 32)->nullable();
            $table->string('payment_channel_type', 32)->nullable();
            $table->string('vendor', 32)->nullable();

            $table->string('full_reference', 255)->nullable();
            $table->string('reference', 255)->nullable();
            $table->dateTime('valued_at')->nullable();
            $table->dateTime('created_at_magma')->nullable();
            $table->dateTime('completed_at_magma')->nullable();

            // --- Денормализованные данные по payee (бенефициар) ---
            $table->string('payee_name', 255)->nullable();
            $table->string('payee_iban', 128)->nullable()->index();
            $table->string('payee_bank_name', 255)->nullable();
            $table->string('payee_bank_country')->nullable();
            $table->string('payee_swift_code', 64)->nullable()->index();
            $table->string('payee_profile_type', 64)->nullable();

            $table->string('payee_address_country')->nullable();
            $table->string('payee_address_city', 128)->nullable();
            $table->string('payee_address_post_code', 64)->nullable();
            $table->string('payee_address_line1', 255)->nullable();
            $table->string('payee_address_line2', 255)->nullable();

            // --- Денормализованные данные по payer ---
            $table->string('payer_name', 255)->nullable();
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

            $table->string('status', 64)->default('new'); // NEW / PROCESSING / COMPLETED / FAILED ...

            $table->timestamps();

            // Дополнительные индексы
            $table->index('status', 'idx_magma_payment_requests_status');
            $table->index('external_status', 'idx_magma_payment_requests_external_status');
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
