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
            $table->bigIncrements('id');

            // Связь с входящим запросом из Magma
            $table->unsignedBigInteger('magma_payment_request_id');

            // Связь с аккаунтом бенефициара (наш локальный ID)
            $table->unsignedBigInteger('beneficiary_account_id')->nullable();

            // Внешние идентификаторы IFX
            $table->string('ifx_payment_id', 64)
                ->nullable()
                ->unique(); // IFX payment id

            $table->string('ifx_batch_id', 64)
                ->nullable()
                ->index();  // IFX batchId из реквеста/респонса

            // Основные данные платежа (мы храним в минорных единицах)
            $table->bigInteger('amount');     // 123.45 -> 12345, конвертация в коде
            $table->string('currency', 32);   // "GBP"

            $table->string('reference', 255)->nullable(); // IFX: reference
            // full_reference можно оставить под Magma, если нужно:
            $table->string('full_reference', 255)->nullable();

            // IFX: sendOn, arriveBy
            $table->date('send_on')->nullable();
            $table->date('arrive_by')->nullable();

            // IFX: paymentMethod (в реквесте) / chargeMethod (в респонсе)
            $table->string('payment_method', 64)->nullable(); // FPS и т.п.
            $table->string('charge_method', 64)->nullable();  // IFX: chargeMethod

            // IFX: purposeOfPayment.*
            $table->string('purpose_code', 128)->nullable();      // purposeOfPayment.purposeCode
            $table->string('invoice_number', 128)->nullable();    // purposeOfPayment.invoiceNumber
            $table->date('invoice_date')->nullable();             // purposeOfPayment.invoiceDate
            $table->string('charity_number', 128)->nullable();    // purposeOfPayment.charityNumber (строкой, чтобы не париться с диапазонами)

            // IFX: ultimateDebtor*
            $table->string('ultimate_debtor_name', 255)->nullable();
            $table->string('ultimate_debtor_identification_number', 128)->nullable();
            $table->string('ultimate_debtor_street_name', 255)->nullable();
            $table->string('ultimate_debtor_building_number', 64)->nullable();
            $table->string('ultimate_debtor_building_name', 255)->nullable();
            $table->string('ultimate_debtor_city', 128)->nullable();
            $table->string('ultimate_debtor_country', 10)->nullable();
            $table->string('ultimate_debtor_postcode', 64)->nullable();

            // Наш внутренний статус процесса (оркестрация)
            $table->string('status', 64)->default('new');   // NEW / ... / PAYMENT_CREATE_PENDING / PAYMENT_CREATED / FAILED

            // Статус на стороне IFX (из детального респонса)
            $table->string('ifx_status', 64)->nullable();   // pending_approval / completed / failed и т.п.

            // Ошибки при создании платежа/апдейте статуса
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 255)->nullable();

            $table->timestamps();

            // Индексы
            $table->index('beneficiary_account_id', 'idx_payments_beneficiary_account_id');
            $table->index('status', 'idx_payments_status');
            $table->index('ifx_status', 'idx_payments_ifx_status');
            $table->index('send_on', 'idx_payments_send_on');
            $table->index('arrive_by', 'idx_payments_arrive_by');

            // Внешние ключи
            $table
                ->foreign('magma_payment_request_id')
                ->references('id')
                ->on('magma_payment_requests')
                ->onDelete('cascade');

            $table
                ->foreign('beneficiary_account_id')
                ->references('id')
                ->on('beneficiary_accounts')
                ->onDelete('restrict');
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
