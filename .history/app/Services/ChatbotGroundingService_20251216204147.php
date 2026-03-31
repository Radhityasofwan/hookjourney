<?php

namespace App\Services;

use App\Models\Merchant;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

/**
 * Service ini bertugas mengumpulkan konteks Merchant dan memberikan jawaban lokal
 * berdasarkan Knowledge Base (ChatbotKbItem) dan data Course.
 */
class ChatbotGroundingService
{
    /**
     * Mencari jawaban lokal berdasarkan prompt dan konteks Merchant.
     *
     * @param string $userPrompt
     * @param Merchant $merchant
     * @return string
     */
    public function getAnswer(string $userPrompt, Merchant $merchant): string
    {
        $normalizedPrompt = Str::lower($userPrompt);
        $tokens = explode(' ', preg_replace('/[^a-z0-9\s]/', '', $normalizedPrompt));
        // Filter kata-kata pendek atau stop words sederhana
        $tokens = array_filter($tokens, fn($t) => Str::length($t) > 2); 

        $bestMatch = null;
        $maxScore = 0;

        // 1. Cari Kecocokan di Knowledge Base Kustom (ChatbotKbItem)
        $kbItems = $merchant->chatbotKbItems()->get();
        
        foreach ($kbItems as $item) {
            $titleNorm = Str::lower($item->title);
            $score = 0;

            foreach ($tokens as $token) {
                // Beri bobot jika cocok di judul (pertanyaan kunci)
                if (Str::contains($titleNorm, $token)) {
                    $score += 5; // Bobot Tinggi
                }
            }
            
            // Juga cek kecocokan di konten, tapi dengan bobot lebih rendah
            $contentNorm = Str::lower($item->content);
            foreach ($tokens as $token) {
                if (Str::contains($contentNorm, $token)) {
                    $score += 1;
                }
            }

            if ($score > $maxScore) {
                $maxScore = $score;
                $bestMatch = $item;
            }
        }
        
        // --- RESUME DARI KB ---
        if ($maxScore >= 5 && $bestMatch) { // Threshold 5 (cukup yakin)
            return "Tentu, mengenai **{$bestMatch->title}**, informasinya adalah:\n\n{$bestMatch->content}";
        }

        // 2. Fallback: Cari di Course/Lesson Titles (Contextual Search)
        $courseContext = $this->searchCourseContext($merchant, $normalizedPrompt);
        if (!empty($courseContext)) {
             return "Tentu, pertanyaan Anda terkait materi kami. Berikut adalah informasi yang saya temukan:\n\n{$courseContext}";
        }


        // 3. Jawaban Default/Fallback (Jika tidak ada yang cocok)
        return "Maaf, saya MentorBot. Saya belum menemukan jawaban yang sesuai di Knowledge Base Merchant. Mohon coba kata kunci lain, atau hubungi support Merchant.";
    }


    /**
     * Pencarian sederhana di Course/Lesson Titles jika KB tidak match.
     */
    private function searchCourseContext(Merchant $merchant, string $normalizedPrompt): string
    {
        $courses = $merchant->courses()->with(['modules.lessons'])->get();
        $results = [];

        foreach ($courses as $course) {
            if (Str::contains(Str::lower($course->title), $normalizedPrompt)) {
                $results[] = "Kursus: {$course->title} (Kami punya materi ini!)";
                continue;
            }

            foreach ($course->modules as $module) {
                foreach ($module->lessons as $lesson) {
                    if (Str::contains(Str::lower($lesson->title), $normalizedPrompt)) {
                        $results[] = "Lesson: {$lesson->title} (Modul {$module->title}, Kursus {$course->title}).";
                    }
                }
            }
        }

        if (count($results) > 0) {
            return "Saya menemukan beberapa materi yang mungkin relevan:\n- " . implode("\n- ", $results);
        }
        
        return '';
    }
}