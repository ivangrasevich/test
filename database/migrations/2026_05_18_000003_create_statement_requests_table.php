<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statement_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('provider_account_id');
            $table->string('transaction_id', 255);
            $table->string('status', 20)->default('new');
            $table->string('source', 20);

            $table->date('period_from');
            $table->date('period_to');
            $table->boolean('auto_send_to_magma')->default(false);
            $table->tinyInteger('attempts')->unsigned()->default(0);

            $table->string('origin')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('client_id')->references('id')->on('clients')->onDelete('restrict');
            $table->foreign('provider_account_id')->references('id')->on('provider_accounts')->onDelete('restrict');
            $table->unique(['transaction_id', 'client_id'], 'uq_statement_transaction_client');
            $table->index(['status', 'source']);
            $table->index('provider_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_requests');
    }
};
