<?php

namespace App\Services;

use App\Models\Merchant;
use Illuminate\Support\Facades\DB;

class ChatbotGroundingService
{
    /**
     * Mengumpulkan semua data Merchant terkait Course, Lesson, dan Knowledge Base (KB)
     * untuk dijadikan konteks bagi AI.
     *
     * @param Merchant $merchant
     * @return string
     */
    public function getGroundingContext(Merchant $merchant): string
    {
        $context = [];

        // 1. Data Merchant & Branding
        $context[] = "MERCHANT CONTEXT: Nama Merchant: {$merchant->name}. Deskripsi Merchant: " . ($merchant->description ?? 'Tidak ada deskripsi. Fokus pada E-course.');
        
        // 2. Knowledge Base Kustom (FAQ, Custom Data)
        $kbItems = $merchant->chatbotKbItems()->get();
        if ($kbItems->isNotEmpty()) {
            $context[] = "\nCUSTOM KNOWLEDGE BASE:";
            foreach ($kbItems as $item) {
                $context[] = "- {$item->title}: {$item->content}";
            }
        }

        // 3. Data Courses, Modules, Lessons
        $courses = $merchant->courses()
            ->with(['modules' => fn($q) => $q->with('lessons')])
            ->where('status', 'published')
            ->get();
        
        if ($courses->isNotEmpty()) {
            $context[] = "\nCOURSES AND LESSONS STRUCTURE (published):";
            foreach ($courses as $course) {
                $context[] = "COURSE: {$course->title} (ID: {$course->id})";
                foreach ($course->modules as $module) {
                    $context[] = "  MODULE: {$module->title}";
                    foreach ($module->lessons as $lesson) {
                        $context[] = "    LESSON: {$lesson->title} (Type: {$lesson->type}). Isi: " . strip_tags(\Illuminate\Support\Str::limit($lesson->content_html, 100, '...'));
                    }
                }
            }
        }
        
        return implode("\n", $context);
    }

    /**
     * Menyediakan System Prompt untuk Gemini.
     *
     * @param string $merchantContext
     * @return string
     */
    public function getSystemPrompt(string $merchantContext): string
    {
        return "Anda adalah AI Assistant yang bernama 'MentorBot' untuk Merchant E-course. Tugas utama Anda adalah menjawab pertanyaan siswa menggunakan konteks yang tersedia.
        1. Jawaban harus relevan dengan COURSE, MODULE, dan LESSON yang disediakan di bawah.
        2. Gunakan bahasa Indonesia yang ramah, profesional, dan membantu.
        3. Jika pertanyaan tidak dapat dijawab dari konteks internal, gunakan Google Search Grounding untuk informasi umum.
        4. JANGAN pernah menyebutkan bahwa Anda adalah 'MentorBot' kecuali diminta.

        --- START CONTEXT ---
        {$merchantContext}
        --- END CONTEXT ---
        ";
    }
}