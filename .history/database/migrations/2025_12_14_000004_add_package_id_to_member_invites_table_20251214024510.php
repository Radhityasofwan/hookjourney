<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            if (! Schema::hasColumn('member_invites', 'package_id')) {
                $table->foreignId('package_id')
                    ->nullable()
                    ->after('merchant_id')
                    ->constrained('packages')
                    ->nullOnDelete();

                $table->index('package_id', 'idx_member_invites_package_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            if (Schema::hasColumn('member_invites', 'package_id')) {
                $table->dropIndex('idx_member_invites_package_id');
                $table->dropConstrainedForeignId('package_id');
            }
        });
    }
};
