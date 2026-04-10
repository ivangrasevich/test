<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magma_payment_requests', function (Blueprint $table) {
            $table->string('payment_purpose_description', 200)->nullable()->after('full_reference');
        });
    }

    public function down(): void
    {
        Schema::table('magma_payment_requests', function (Blueprint $table) {
            $table->dropColumn('payment_purpose_description');
        });
    }
};
