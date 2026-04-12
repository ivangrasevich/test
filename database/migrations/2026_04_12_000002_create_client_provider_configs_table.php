<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_provider_configs', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('client_id');
            // 'ibanq', 'fcb', etc.
            $table->string('provider', 32);
            // 'sandbox' | 'production'
            $table->string('environment', 32)->default('sandbox');
            $table->boolean('is_active')->default(true);
            // JSON с credentials, зашифрованный через Crypt::encrypt()
            $table->text('credentials');
            // Произвольные настройки маршрутизации (не секретные)
            $table->json('settings')->nullable();

            $table->timestamps();

            $table->unique(['client_id', 'provider'], 'uq_client_provider');

            $table->foreign('client_id')
                ->references('id')
                ->on('clients')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_provider_configs');
    }
};
