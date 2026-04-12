<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Добавляет client_id (тенант) во все доменные таблицы.
 *
 * Только схема. Данные (создание Botswana-клиента и бэкфилл) — в ClientSeeder.
 *
 * После миграции запустить:
 *   php artisan db:seed --class=ClientSeeder
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Добавляем nullable client_id + индексы
        Schema::table('magma_payment_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->index('client_id', 'idx_magma_payment_requests_client_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->index('client_id', 'idx_payments_client_id');
        });

        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->index('client_id', 'idx_beneficiaries_client_id');
        });

        Schema::table('beneficiary_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->index('client_id', 'idx_beneficiary_accounts_client_id');
        });

        // 2. Обновляем unique constraint на beneficiaries
        // Было: (unique_reference, provider)
        // Стало: (unique_reference, provider, client_id) — изоляция по клиенту
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropUnique('beneficiaries_unique_reference_provider_unique');
            $table->unique(
                ['unique_reference', 'provider', 'client_id'],
                'beneficiaries_unique_reference_provider_client_unique'
            );
        });

        // 3. FK client_id → clients.id
        // NULL-значения допустимы по FK — бэкфилл делает сидер
        Schema::table('magma_payment_requests', function (Blueprint $table) {
            $table->foreign('client_id', 'fk_magma_payment_requests_client_id')
                ->references('id')->on('clients')->restrictOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('client_id', 'fk_payments_client_id')
                ->references('id')->on('clients')->restrictOnDelete();
        });

        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->foreign('client_id', 'fk_beneficiaries_client_id')
                ->references('id')->on('clients')->restrictOnDelete();
        });

        Schema::table('beneficiary_accounts', function (Blueprint $table) {
            $table->foreign('client_id', 'fk_beneficiary_accounts_client_id')
                ->references('id')->on('clients')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('beneficiary_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_beneficiary_accounts_client_id');
            $table->dropIndex('idx_beneficiary_accounts_client_id');
            $table->dropColumn('client_id');
        });

        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropForeign('fk_beneficiaries_client_id');
            $table->dropUnique('beneficiaries_unique_reference_provider_client_unique');
            $table->unique(['unique_reference', 'provider'], 'beneficiaries_unique_reference_provider_unique');
            $table->dropIndex('idx_beneficiaries_client_id');
            $table->dropColumn('client_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign('fk_payments_client_id');
            $table->dropIndex('idx_payments_client_id');
            $table->dropColumn('client_id');
        });

        Schema::table('magma_payment_requests', function (Blueprint $table) {
            $table->dropForeign('fk_magma_payment_requests_client_id');
            $table->dropIndex('idx_magma_payment_requests_client_id');
            $table->dropColumn('client_id');
        });
    }
};
