<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Log Interaksi Siswa
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->dropIfExists(['merchant_id', 'user_id', 'question', 'answer']);
        });
        
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('answer');
            $table->boolean('is_grounded')->default(false)->comment('Was Google Search used?');
        });

        // 2. Knowledge Base (Data Kustom Merchant)
        Schema::table('chatbot_kb_items', function (Blueprint $table) {
            $table->dropIfExists(['merchant_id', 'title', 'content']);
        });

        Schema::table('chatbot_kb_items', function (Blueprint $table) {
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('content');
            $table->string('source_type')->default('custom')->comment('e.g., custom, faq, course_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Rollback hanya untuk kolom baru, karena migrasi awal kosong
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->dropColumn(['merchant_id', 'user_id', 'question', 'answer', 'is_grounded']);
        });
        Schema::dropIfExists('chatbot_kb_items');
    }
};