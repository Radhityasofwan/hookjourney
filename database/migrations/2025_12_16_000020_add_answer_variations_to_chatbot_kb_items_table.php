<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('chatbot_kb_items', function (Blueprint $table) {
            if (!Schema::hasColumn('chatbot_kb_items', 'answer_variations')) {
                $table->json('answer_variations')->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_kb_items', function (Blueprint $table) {
            if (Schema::hasColumn('chatbot_kb_items', 'answer_variations')) {
                $table->dropColumn('answer_variations');
            }
        });
    }
};
