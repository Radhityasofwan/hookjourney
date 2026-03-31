<?php

namespace App\Services;

use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;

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
            $correctLabels = []; // Array untuk support multiple choice
            $type = 'single_choice';

            foreach ($lines as $line) {
                $line = trim($line);
                
                // Deteksi Jawaban Benar (ANSWER: A atau ANSWER: A, B)
                if (preg_match('/^ANSWER:\s*(.*)/i', $line, $matches)) {
                    $rawAnswer = trim($matches[1]);
                    // Pecah berdasarkan koma untuk multiple answer
                    $correctLabels = array_map('trim', explode(',', $rawAnswer));
                    
                    if (count($correctLabels) > 1) {
                        $type = 'multiple_choice';
                    }
                    continue;
                }

                // Deteksi Opsi (A. Teks / a) Teks)
                if (preg_match('/^([A-Z])[\.\)]\s+(.*)/', $line, $matches)) {
                    $options[$matches[1]] = $matches[2];
                    continue;
                }
                
                // Deteksi True/False (Otomatis set tipe boolean)
                if (strtolower($line) === 'true' || strtolower($line) === 'false') {
                    $options[$line] = $line;
                    $type = 'boolean';
                    continue;
                }

                // Sisanya dianggap bagian dari pertanyaan
                if (preg_match('/^\d+[\.\)]\s+(.*)/', $line, $matches)) {
                    $questionText .= $matches[1] . " ";
                } else {
                    $questionText .= $line . " ";
                }
            }

            // Construct Repeater Format
            $repeaterOptions = [];
            
            // Logic khusus untuk Short Answer (jika tidak ada opsi A-Z tapi ada ANSWER)
            if (empty($options) && !empty($correctLabels)) {
                $type = 'short_answer';
                foreach ($correctLabels as $ans) {
                    $repeaterOptions[] = ['label' => $ans, 'is_correct' => true];
                }
            } else {
                foreach ($options as $key => $val) {
                    // Cek kebenaran (Case Insensitive)
                    $isCorrect = false;
                    
                    if ($type === 'boolean') {
                        // Untuk boolean, correctLabels isinya ["True"] atau ["False"]
                        // Kita bandingkan value opsi ("True") dengan correctLabel
                        foreach ($correctLabels as $cLabel) {
                            if (strcasecmp($val, $cLabel) === 0) $isCorrect = true;
                        }
                    } else {
                        // Untuk PG, bandingkan Key (A, B) dengan correctLabel
                        foreach ($correctLabels as $cLabel) {
                            if (strcasecmp($key, $cLabel) === 0) $isCorrect = true;
                        }
                    }

                    $repeaterOptions[] = [
                        'label' => $val,
                        'is_correct' => $isCorrect,
                    ];
                }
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
     * Parsing Excel (Layout Baru Lebih Rapi)
     * Kolom: 
     * A: Question
     * B: Type (single/multi/bool/short)
     * C: Answer Key (A / A,B / True / Teks) -> Dipindah ke depan agar mudah diisi
     * D: Weight
     * E-I: Option A - E
     */
    public function parseExcel(string $filePath): array
    {
        $rows = Excel::toCollection(new class implements \Maatwebsite\Excel\Concerns\ToCollection {
            public function collection($rows){}
        }, $filePath)[0]; // Sheet 1

        $questions = [];
        
        // Skip header row (index 0)
        foreach ($rows->slice(1) as $row) {
            // Skip jika pertanyaan kosong
            if (empty($row[0])) continue; 

            // 1. Ambil Data Utama
            $qText = trim($row[0]);
            $rawType = strtolower(trim($row[1] ?? ''));
            $rawAnswer = trim($row[2] ?? ''); // Kolom C (Kunci)
            $weight = (int) ($row[3] ?? 1);   // Kolom D (Bobot)

            // 2. Normalisasi Tipe Soal
            $type = match(true) {
                str_contains($rawType, 'banyak') || str_contains($rawType, 'multi') => 'multiple_choice',
                str_contains($rawType, 'benar') || str_contains($rawType, 'bool') => 'boolean',
                str_contains($rawType, 'isian') || str_contains($rawType, 'short') => 'short_answer',
                default => 'single_choice',
            };

            // 3. Proses Jawaban Benar (Support Multi: "A, B")
            $correctKeys = array_map(function($item) {
                return strtoupper(trim($item));
            }, explode(',', $rawAnswer));

            $options = [];

            // --- CASE A: BOOLEAN ---
            if ($type === 'boolean') {
                $isTrue = in_array('TRUE', $correctKeys) || in_array('BENAR', $correctKeys) || in_array('T', $correctKeys);
                $options = [
                    ['label' => 'Benar', 'is_correct' => $isTrue],
                    ['label' => 'Salah', 'is_correct' => !$isTrue], // Jika kunci bukan True, maka False yang benar
                ];
            }
            
            // --- CASE B: SHORT ANSWER ---
            elseif ($type === 'short_answer') {
                // Untuk isian singkat, "Kunci Jawaban" di Excel adalah teks jawaban itu sendiri
                // Kita masukkan ke repeater options sebagai jawaban benar
                // Jika user memisahkan dengan koma (misal: "Jakarta, JKT"), kita anggap variasi jawaban
                $variations = explode(',', $rawAnswer);
                foreach ($variations as $var) {
                    $options[] = [
                        'label' => trim($var),
                        'is_correct' => true,
                    ];
                }
            }

            // --- CASE C: PILIHAN GANDA (SINGLE/MULTI) ---
            else {
                // Kolom E, F, G, H, I (Index 4 - 8) => Option A - E
                $keys = ['A', 'B', 'C', 'D', 'E'];
                
                foreach ($keys as $idx => $key) {
                    $colIndex = 4 + $idx; // 4=E
                    $optText = isset($row[$colIndex]) ? trim($row[$colIndex]) : '';

                    if ($optText !== '') {
                        $isCorrect = in_array($key, $correctKeys);
                        $options[] = [
                            'label' => $optText,
                            'is_correct' => $isCorrect,
                        ];
                    }
                }
            }

            $questions[] = [
                'question' => $qText,
                'type' => $type,
                'score_weight' => $weight > 0 ? $weight : 1,
                'options' => $options,
            ];
        }

        return $questions;
    }
}