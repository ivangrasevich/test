<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payin_transactions', function (Blueprint $table): void {
            $table->string('beneficiary_virtual_account', 32)->nullable()->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('payin_transactions', function (Blueprint $table): void {
            $table->dropColumn('beneficiary_virtual_account');
        });
    }
};
