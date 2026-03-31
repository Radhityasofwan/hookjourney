<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Log Interaksi Siswa (Wajib menggunakan Schema::create jika tabel belum ada)
        if (!Schema::hasTable('chatbot_logs')) {
            Schema::create('chatbot_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->text('question');
                $table->text('answer');
                $table->boolean('is_grounded')->default(false)->comment('Was Google Search used?');
                $table->timestamps();
            });
        }
        
        // 2. Knowledge Base (Data Kustom Merchant)
        if (!Schema::hasTable('chatbot_kb_items')) {
            Schema::create('chatbot_kb_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->text('content');
                $table->string('source_type')->default('custom')->comment('e.g., custom, faq, course_name');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_logs');
        Schema::dropIfExists('chatbot_kb_items');
    }
};