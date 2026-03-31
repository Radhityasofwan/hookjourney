<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        // SQLite: PRAGMA index_list('table')
        $rows = DB::select("PRAGMA index_list('$table')");
        foreach ($rows as $r) {
            if (($r->name ?? null) === $indexName) return true;
        }
        return false;
    }

    public function up(): void
    {
        Schema::table('feature_entitlements', function (Blueprint $table) {
            // merchant_id (tenant scope)
            if (!Schema::hasColumn('feature_entitlements', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable();
            }

            // feature_key
            if (!Schema::hasColumn('feature_entitlements', 'feature_key')) {
                $table->string('feature_key', 64);
            }

            // status
            if (!Schema::hasColumn('feature_entitlements', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active');
            }

            // starts_at & expires_at
            if (!Schema::hasColumn('feature_entitlements', 'starts_at')) {
                $table->dateTime('starts_at')->nullable();
            }
            if (!Schema::hasColumn('feature_entitlements', 'expires_at')) {
                $table->dateTime('expires_at')->nullable();
            }

            // meta
            if (!Schema::hasColumn('feature_entitlements', 'meta')) {
                $table->json('meta')->nullable();
            }
        });

        // Index + Unique (buat sekali saja)
        if (
            Schema::hasColumn('feature_entitlements', 'merchant_id') &&
            Schema::hasColumn('feature_entitlements', 'feature_key')
        ) {
            // index merchant_id (aman jika sudah ada)
            // (SQLite tidak gampang cek nama index biasa, jadi biarkan unique saja yg kita pastikan aman)
            if (! $this->indexExists('feature_entitlements', 'fe_merchant_feature_unique')) {
                DB::statement('CREATE UNIQUE INDEX fe_merchant_feature_unique ON feature_entitlements (merchant_id, feature_key)');
            }
        }
    }

    public function down(): void
    {
        // drop unique index jika ada
        try {
            DB::statement('DROP INDEX fe_merchant_feature_unique');
        } catch (\Throwable $e) {}

        Schema::table('feature_entitlements', function (Blueprint $table) {
            if (Schema::hasColumn('feature_entitlements', 'meta')) $table->dropColumn('meta');
            if (Schema::hasColumn('feature_entitlements', 'expires_at')) $table->dropColumn('expires_at');
            if (Schema::hasColumn('feature_entitlements', 'starts_at')) $table->dropColumn('starts_at');
            if (Schema::hasColumn('feature_entitlements', 'status')) $table->dropColumn('status');
            if (Schema::hasColumn('feature_entitlements', 'feature_key')) $table->dropColumn('feature_key');
            if (Schema::hasColumn('feature_entitlements', 'merchant_id')) $table->dropColumn('merchant_id');
        });
    }
};
