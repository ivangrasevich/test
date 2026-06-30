<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statement_requests', function (Blueprint $table) {
            $table->string('client_name', 512)->nullable()->after('delivery_email');
            $table->string('account_name', 512)->nullable()->after('client_name');
        });
    }

    public function down(): void
    {
        Schema::table('statement_requests', function (Blueprint $table) {
            $table->dropColumn(['client_name', 'account_name']);
        });
    }
};
