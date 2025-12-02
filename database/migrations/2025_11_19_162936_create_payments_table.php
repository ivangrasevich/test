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

            $table->unsignedBigInteger('magma_payment_request_id');
            $table->unsignedBigInteger('beneficiary_account_id')->nullable();

            $table->string('status', 64)->default('new');
            $table->string('ifx_status', 64)->nullable();

            $table->unsignedBigInteger('approved_by_id')->nullable();

            $table->timestamp('approved_at')->nullable();

            // Внешние идентификаторы IFX
            $table->string('ifx_payment_id', 64)
                ->nullable()
                ->unique(); // IFX payment id

            $table->string('ifx_batch_id', 64)
                ->nullable()
                ->index();  // IFX batchId из реквеста/респонса

            $table->bigInteger('amount');
            $table->string('currency', 32);
            $table->string('type', 32)->index();

            $table->string('reference', 255)->nullable();
            $table->string('reference_2', 255)->nullable();

            // IFX: sendOn, arriveBy
            $table->date('send_on')->nullable();
            $table->date('arrive_by')->nullable();

            // IFX: paymentMethod (в реквесте) / chargeMethod (в респонсе)
            $table->string('payment_method', 64)->nullable(); // FPS и т.п.

            // IFX: purposeOfPayment.*
            $table->string('purpose_code', 128)->nullable();      // purposeOfPayment.purposeCode
            $table->string('invoice_number', 128)->nullable();    // purposeOfPayment.invoiceNumber
            $table->date('invoice_date')->nullable();             // purposeOfPayment.invoiceDate

            $table->timestamps();

            // Индексы
            $table->index('beneficiary_account_id', 'idx_payments_beneficiary_account_id');
            $table->index('status', 'idx_payments_status');
            $table->index('ifx_status', 'idx_payments_ifx_status');
            $table->index('send_on', 'idx_payments_send_on');
            $table->index('arrive_by', 'idx_payments_arrive_by');
            $table->index('approved_by_id', 'idx_payments_approved_by_id');

            // Внешние ключи
            $table->foreign('approved_by_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table
                ->foreign('magma_payment_request_id')
                ->references('id')
                ->on('magma_payment_requests');

            $table
                ->foreign('beneficiary_account_id')
                ->references('id')
                ->on('beneficiary_accounts');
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
