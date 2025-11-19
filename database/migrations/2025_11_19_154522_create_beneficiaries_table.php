<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Внешний ID в IFX
            $table->string('ifx_beneficiary_id', 64)
                ->nullable()
                ->unique();

            // Тип бенефициара в IFX: individual / corporate
            $table->string('beneficiary_type', 32); // "individual" | "corporate"

            // IFX individual
            $table->string('first_names', 255)->nullable();
            $table->string('last_name', 255)->nullable();

            // IFX corporate (и общее отображаемое имя)
            $table->string('company_name', 255)->nullable();
            $table->string('name', 255); // display name (можно брать из payee.name / company_name)

            // Контактные данные / идемпотентность IFX
            $table->string('unique_reference', 128)->nullable()->unique();
            $table->string('phone', 64)->nullable();
            $table->string('email', 255)->nullable();

            // Статус синхронизации с внешней системой (IFX)
            $table->string('status', 64)->default('local_only'); // LOCAL_ONLY / SYNC_PENDING / SYNCED / SYNC_FAILED

            $table->timestamps();

            $table->index('status', 'idx_beneficiaries_status');

            $table->index(
                ['beneficiary_type', 'first_names', 'last_name', 'company_name'],
                'idx_beneficiaries_name_search'
            );
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};
