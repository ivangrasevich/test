<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('slug', 64)->unique();
            $table->string('name', 255);
            // SHA-256 hash of the raw access key — never store raw keys
            $table->string('access_key', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            // Crypt::encrypt(raw_token) — никогда не хранить токен в открытом виде
            $table->text('webhook_secret')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
