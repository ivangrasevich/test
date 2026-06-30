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
            $table->string('delivery_email', 255)->nullable()->after('auto_send_to_magma');
            $table->timestamp('report_sent_at')->nullable()->after('completed_at');
            $table->index(['status', 'report_sent_at'], 'idx_statement_report_delivery');
        });
    }

    public function down(): void
    {
        Schema::table('statement_requests', function (Blueprint $table) {
            $table->dropIndex('idx_statement_report_delivery');
            $table->dropColumn(['delivery_email', 'report_sent_at']);
        });
    }
};
