<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            if (!Schema::hasColumn('member_invites', 'merchant_id')) {
                $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            }

            if (!Schema::hasColumn('member_invites', 'email')) {
                $table->string('email', 190);
            }

            if (!Schema::hasColumn('member_invites', 'token')) {
                $table->string('token', 80)->nullable();
            }

            if (!Schema::hasColumn('member_invites', 'status')) {
                $table->string('status', 30)->default('pending_request')->index();
            }

            if (!Schema::hasColumn('member_invites', 'requested_at')) {
                $table->timestamp('requested_at')->nullable()->index();
            }

            if (!Schema::hasColumn('member_invites', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->index();
            }

            if (!Schema::hasColumn('member_invites', 'approved_by_user_id')) {
                $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('member_invites', 'used_at')) {
                $table->timestamp('used_at')->nullable()->index();
            }

            if (!Schema::hasColumn('member_invites', 'meta')) {
                $table->json('meta')->nullable();
            }
        });

        // unique index (merchant_id + email) - aman untuk sqlite
        $indexName = 'member_invites_merchant_email_unique';

        if (DB::getDriverName() === 'sqlite') {
            $exists = DB::selectOne(
                "SELECT name FROM sqlite_master WHERE type='index' AND name = ?",
                [$indexName]
            );

            if (!$exists) {
                DB::statement("CREATE UNIQUE INDEX {$indexName} ON member_invites (merchant_id, email)");
            }
        } else {
            // MySQL/Postgres
            Schema::table('member_invites', function (Blueprint $table) use ($indexName) {
                // Laravel akan skip kalau sudah ada (di DB biasanya error kalau dobel),
                // tapi ini umumnya aman karena kita belum pernah buat.
                $table->unique(['merchant_id', 'email'], $indexName);
            });
        }
    }

    public function down(): void
    {
        // keep it simple (no-op) karena migration ini untuk hardening
    }
};
