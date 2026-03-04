<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_bank_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('bank', 32);
            $table->timestamps();

            $table->unique(['user_id', 'bank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_bank_access');
    }
};
