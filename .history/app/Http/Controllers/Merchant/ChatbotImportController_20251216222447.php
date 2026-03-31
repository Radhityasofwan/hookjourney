<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ChatbotImportController extends Controller
{
    public function downloadTemplate(Request $request)
    {
        $merchantId = $request->input('merchant_id') ?? $request->user()?->merchant_id;
        if (!$merchantId) {
            throw ValidationException::withMessages(['merchant_id' => ['Merchant ID tidak ditemukan.']]);
        }

        $merchant = Merchant::query()->find($merchantId);
        if (!$merchant) {
            throw ValidationException::withMessages(['merchant_id' => ['Merchant tidak valid.']]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Chatbot KB');

        $sheet->setCellValue('A1', 'Pertanyaan Kunci');
        $sheet->setCellValue('B1', 'Jawaban 1');
        $sheet->setCellValue('C1', 'Jawaban 2');
        $sheet->setCellValue('D1', 'Jawaban 3');

        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEEEEEE');

        $sheet->getColumnDimension('A')->setWidth(45);
        $sheet->getColumnDimension('B')->setWidth(55);
        $sheet->getColumnDimension('C')->setWidth(55);
        $sheet->getColumnDimension('D')->setWidth(55);
        $sheet->getStyle('B:D')->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');

        $sheet->setCellValue('A2', 'Kapan Jam Operasional?');
        $sheet->setCellValue('B2', 'Kami buka Senin–Jumat pukul 09:00–17:00 WIB.');
        $sheet->setCellValue('C2', 'Jam layanan weekday 09.00–17.00 WIB.');
        $sheet->setCellValue('D2', 'Support tersedia pada jam kerja.');

        $tmp = tempnam(sys_get_temp_dir(), 'chatbot_kb_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);

        return response()->download($tmp, "chatbot_kb_template_{$merchant->id}.xlsx")->deleteFileAfterSend(true);
    }
}
