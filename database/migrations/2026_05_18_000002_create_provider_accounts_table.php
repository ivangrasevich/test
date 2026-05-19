<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_accounts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('client_id');
            $table->string('provider', 50);
            $table->string('source', 20);

            // IBANQ: walletId (UUID). Российские банки: номер счёта.
            $table->string('external_id', 255)->nullable();
            $table->string('account_number', 100)->nullable();
            $table->string('iban', 50)->nullable();
            $table->char('currency', 3);

            $table->string('label', 100)->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->foreign('client_id')->references('id')->on('clients')->onDelete('restrict');
            $table->unique(['client_id', 'provider', 'external_id', 'currency'], 'uq_provider_account');
            $table->index(['client_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_accounts');
    }
};
