<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatbotImportController extends Controller
{
    /**
     * Menyediakan template Excel/CSV yang sudah diformat.
     */
    public function downloadTemplate(Merchant $merchant)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="chatbot_kb_template.csv"',
        ];

        // Format CSV: Title|Answer_1|Answer_2|Answer_3
        $rows = [
            ['Pertanyaan_Kunci', 'Variasi_Jawaban_1', 'Variasi_Jawaban_2', 'Variasi_Jawaban_3'],
            ['Kapan Jam Operasional?', 'Kami buka dari Senin sampai Jumat, 9 pagi sampai 5 sore.', 'Jam kerja kami adalah 09:00 - 17:00 WIB di hari kerja.', 'Anda bisa menghubungi kami pada jam operasional Senin-Jumat.'],
            ['Cara Mengajukan Refund?', 'Mohon maaf, kami tidak melayani refund.', 'Semua transaksi bersifat final, tidak ada pengembalian dana.', 'Refund tidak berlaku.'],
        ];

        $output = '';
        foreach ($rows as $row) {
            $output .= implode('|', $row) . "\n";
        }

        return Response::make($output, 200, $headers);
    }

    /**
     * Memproses impor dari file CSV/Excel.
     */
    public function importFile(Request $request, Merchant $merchant)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:2048']);

        $file = $request->file('file');
        $data = file_get_contents($file->getRealPath());

        return $this->processData($merchant, $data);
    }

    /**
     * Memproses impor dari input teks/instant paste.
     */
    public function importInstant(Request $request, Merchant $merchant)
    {
        $request->validate(['text_data' => 'required|string']);

        return $this->processData($merchant, $request->input('text_data'));
    }

    /**
     * Logika inti pemrosesan data (digunakan oleh file & instant input).
     */
    private function processData(Merchant $merchant, string $data)
    {
        $lines = array_filter(explode("\n", $data), 'trim');
        $importedCount = 0;
        $failedCount = 0;
        $errors = [];

        // Hapus header baris pertama
        if (count($lines) > 0) {
            array_shift($lines); 
        }

        DB::beginTransaction();
        try {
            foreach ($lines as $line) {
                // Gunakan delimiter | (pipe) untuk memisahkan Title dan Answers
                $columns = explode('|', $line);
                
                if (count($columns) < 2) {
                    $failedCount++;
                    $errors[] = "Baris tidak valid: Harus memiliki minimal 1 '|'. Data: " . Str::limit($line, 50);
                    continue;
                }

                $title = trim($columns[0]);
                if (empty($title)) continue; // Lewati jika Title kosong

                // Ambil variasi jawaban (semua kolom setelah kolom 0)
                $answers = array_filter(array_map('trim', array_slice($columns, 1)));
                
                if (empty($answers)) {
                    $failedCount++;
                    $errors[] = "Baris '{$title}' gagal: Tidak ada variasi jawaban ditemukan.";
                    continue;
                }
                
                // Format untuk kolom JSON 'answer_variations'
                $answerVariations = array_map(fn($answer) => ['answer' => $answer], $answers);

                // Buat item KB (menggunakan updateOrCreate untuk mencegah duplikasi Title)
                ChatbotKbItem::updateOrCreate(
                    ['merchant_id' => $merchant->id, 'title' => $title],
                    ['answer_variations' => $answerVariations]
                );

                $importedCount++;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Impor gagal total karena error database: ' . $e->getMessage());
        }

        $message = "✅ Impor berhasil! {$importedCount} item KB baru/diperbarui.";
        if ($failedCount > 0) {
            $message .= " ⚠️ Ada {$failedCount} baris yang gagal diproses. Cek format.";
        }

        return back()->with('success', $message);
    }
}