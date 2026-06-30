<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payin_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('client_id')->index();
            $table->unsignedBigInteger('provider_account_id')->index();
            $table->string('source_transaction_id', 255);
            $table->string('external_transaction_id', 255);
            $table->string('currency', 8);
            $table->unsignedBigInteger('amount');
            $table->date('transaction_date');
            $table->string('counterparty_name', 255)->nullable();
            $table->string('reference', 255)->nullable();
            $table->text('purpose')->nullable();
            $table->dateTime('consumed_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['provider_account_id', 'external_transaction_id'], 'payin_provider_external_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payin_transactions');
    }
};
