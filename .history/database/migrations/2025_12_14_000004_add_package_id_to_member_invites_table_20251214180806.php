<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('member_invites')) {
            Schema::table('member_invites', function (Blueprint $table) {
                // Cek dulu biar gak error "column exists"
                if (!Schema::hasColumn('member_invites', 'package_id')) {
                    $table->foreignId('package_id')
                          ->nullable() // nullable dulu untuk antisipasi data lama
                          ->after('merchant_id')
                          ->constrained('packages')
                          ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('member_invites', 'package_id')) {
            Schema::table('member_invites', function (Blueprint $table) {
                $table->dropForeign(['package_id']);
                $table->dropColumn('package_id');
            });
        }
    }
};