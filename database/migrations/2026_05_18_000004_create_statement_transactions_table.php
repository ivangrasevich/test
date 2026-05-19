<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statement_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('provider_account_id');
            $table->unsignedBigInteger('statement_request_id');

            // IBANQ: transaction UUID. Российские банки: согласовать с Иваном.
            $table->string('external_transaction_id', 255);

            $table->date('transaction_date');
            $table->date('value_date')->nullable();
            $table->string('doc_number', 100)->nullable();

            // Минорные единицы. IBANQ: decimal string → * 100.
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->string('direction', 10);
            $table->bigInteger('balance_after')->nullable();

            $table->string('counterparty_name', 255)->nullable();
            $table->string('counterparty_account', 100)->nullable();
            $table->string('counterparty_swift', 20)->nullable();
            $table->string('counterparty_sort_code', 20)->nullable();
            $table->string('counterparty_inn', 20)->nullable();
            $table->string('counterparty_bik', 20)->nullable();

            $table->string('reference', 255)->nullable();
            $table->string('reason_for_return', 255)->nullable();
            $table->text('purpose')->nullable();
            $table->string('bank_ref', 255)->nullable();

            $table->timestamp('sent_to_magma_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('provider_account_id')->references('id')->on('provider_accounts')->onDelete('restrict');
            $table->foreign('statement_request_id')->references('id')->on('statement_requests')->onDelete('restrict');
            $table->unique(['provider_account_id', 'external_transaction_id'], 'uq_provider_transaction');
            $table->index(['provider_account_id', 'transaction_date'], 'idx_stmt_txn_account_date');
            $table->index('statement_request_id');
            $table->index('sent_to_magma_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_transactions');
    }
};
