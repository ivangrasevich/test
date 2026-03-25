<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the global unique constraint on `unique_reference` with a composite
     * unique on (unique_reference, provider), matching the lookup logic in
     * PreparePaymentUseCase which searches by both columns.
     */
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropUnique('beneficiaries_unique_reference_unique');
            $table->unique(['unique_reference', 'provider'], 'beneficiaries_unique_reference_provider_unique');
        });
    }

    public function down(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropUnique('beneficiaries_unique_reference_provider_unique');
            $table->unique('unique_reference', 'beneficiaries_unique_reference_unique');
        });
    }
};
