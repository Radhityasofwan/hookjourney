<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            if (!Schema::hasColumn('member_invites', 'status')) {
                $table->string('status', 30)->default('issued')->index();
            }
            if (!Schema::hasColumn('member_invites', 'requested_at')) {
                $table->timestamp('requested_at')->nullable()->index();
            }
            if (!Schema::hasColumn('member_invites', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->index();
            }
            if (!Schema::hasColumn('member_invites', 'approved_by_user_id')) {
                $table->unsignedBigInteger('approved_by_user_id')->nullable()->index();
            }
            if (!Schema::hasColumn('member_invites', 'note')) {
                $table->string('note', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            foreach (['note','approved_by_user_id','approved_at','requested_at','status'] as $c) {
                if (Schema::hasColumn('member_invites', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};