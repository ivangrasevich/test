<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payin_transactions', 'sent_to_magma_at')) {
            return;
        }

        Schema::table('payin_transactions', function (Blueprint $table): void {
            $table->renameColumn('sent_to_magma_at', 'consumed_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('payin_transactions', 'consumed_at')) {
            return;
        }

        Schema::table('payin_transactions', function (Blueprint $table): void {
            $table->renameColumn('consumed_at', 'sent_to_magma_at');
        });
    }
};
