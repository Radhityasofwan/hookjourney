<?php

namespace App\Services;

use Maatwebsite\Excel\Facades\Excel;

class QuizImportService
{
    /**
     * Parsing TXT Format (Instant Format)
     * Format:
     * 1. Pertanyaan?
     * A. Opsi 1
     * B. Opsi 2
     * ANSWER: A
     */
    public function parseTxt(string $filePath): array
    {
        $content = file_get_contents($filePath);
        // Normalisasi baris baru
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $blocks = explode("\n\n", $content);
        
        $questions = [];
        
        foreach ($blocks as $block) {
            $lines = array_filter(explode("\n", trim($block)));
            if (empty($lines)) continue;

            $questionText = '';
            $options = [];
            $correctLabel = null;
            $type = 'single_choice';

            foreach ($lines as $line) {
                $line = trim($line);
                
                // Deteksi Jawaban Benar (ANSWER: A)
                if (preg_match('/^ANSWER:\s*(.*)/i', $line, $matches)) {
                    $correctLabel = trim($matches[1]);
                    continue;
                }

                // Deteksi Opsi (A. Teks / a) Teks)
                if (preg_match('/^([A-Z])[\.\)]\s+(.*)/', $line, $matches)) {
                    $options[$matches[1]] = $matches[2];
                    continue;
                }
                
                // Deteksi True/False
                if (strtolower($line) === 'true' || strtolower($line) === 'false') {
                    $options[$line] = $line;
                    $type = 'boolean';
                    continue;
                }

                // Sisanya dianggap bagian dari pertanyaan (multiline support)
                if (preg_match('/^\d+[\.\)]\s+(.*)/', $line, $matches)) {
                    $questionText .= $matches[1] . " ";
                } else {
                    $questionText .= $line . " ";
                }
            }

            // Construct Repeater Format
            $repeaterOptions = [];
            foreach ($options as $key => $val) {
                // Cek kebenaran
                // Untuk PG: key (A, B) == correctLabel
                // Untuk Boolean: val (True) == correctLabel
                $isCorrect = false;
                if ($type === 'single_choice') {
                    $isCorrect = strcasecmp($key, $correctLabel) === 0;
                } else {
                    $isCorrect = strcasecmp($val, $correctLabel) === 0;
                }

                $repeaterOptions[] = [
                    'label' => $val,
                    'is_correct' => $isCorrect,
                ];
            }

            if (!empty($questionText)) {
                $questions[] = [
                    'question' => trim($questionText),
                    'type' => $type,
                    'score_weight' => 1,
                    'options' => $repeaterOptions,
                ];
            }
        }

        return $questions;
    }

    /**
     * Parsing Excel
     * Header: question, type, option_a, option_b, option_c, option_d, answer, weight
     */
    public function parseExcel(string $filePath): array
    {
        $rows = Excel::toCollection(new class implements \Maatwebsite\Excel\Concerns\ToCollection {
            public function collection($rows){}
        }, $filePath)[0]; // Sheet 1

        $questions = [];
        
        // Skip header row (index 0)
        foreach ($rows->slice(1) as $row) {
            if (empty($row[0])) continue; // Skip empty question

            $qText = $row[0];
            $type = strtolower($row[1] ?? 'single_choice');
            $answerKey = strtoupper(trim($row[6] ?? '')); // Kolom G (Answer: A/B/C/D or True/False)
            $weight = (int) ($row[7] ?? 1);

            $options = [];
            
            // Kolom C, D, E, F (Option A-D)
            $keys = ['A', 'B', 'C', 'D'];
            foreach ($keys as $idx => $key) {
                $colIndex = 2 + $idx; // 2=C
                if (!empty($row[$colIndex])) {
                    $options[] = [
                        'label' => $row[$colIndex],
                        'is_correct' => ($key === $answerKey),
                    ];
                }
            }

            // Handle Boolean override
            if ($type === 'boolean') {
                $options = [
                    ['label' => 'True', 'is_correct' => ($answerKey === 'TRUE')],
                    ['label' => 'False', 'is_correct' => ($answerKey === 'FALSE')],
                ];
            }

            $questions[] = [
                'question' => $qText,
                'type' => $type,
                'score_weight' => $weight,
                'options' => $options,
            ];
        }

        return $questions;
    }
}