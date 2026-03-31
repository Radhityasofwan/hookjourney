<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Membership; // Import Membership
use App\Models\Merchant;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class StudentCertificateController extends Controller
{
    public function download(Merchant $merchant, Course $course)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);
        abort_if((int) $course->merchant_id !== (int) $merchant->id, 404);

        // [NEW] Cek Hak Akses Fitur Sertifikat
        $membership = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (! $membership->hasFeature('certificate')) {
            return back()->with('error', 'Paket Anda tidak mencakup fitur Sertifikat Digital.');
        }

        // 1. Cek Sertifikat Existing
        $certificate = Certificate::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        // 2. Jika belum ada, validasi ulang progress
        if (!$certificate) {
            if (!$this->checkCompletion($merchant, $user, $course)) {
                return back()->with('error', 'Mohon maaf, Anda belum menyelesaikan seluruh materi dan kuis.');
            }

            // Create Certificate
            $certificate = Certificate::create([
                'merchant_id' => $merchant->id,
                'user_id' => $user->id,
                'course_id' => $course->id,
                'issued_at' => now(),
            ]);
        }

        // 3. Load View PDF
        $merchant->load('branding');

        $pdf = Pdf::loadView('student.certificate.pdf', [
            'merchant' => $merchant,
            'user' => $user,
            'course' => $course,
            'certificate' => $certificate,
        ]);
        
        $pdf->setPaper('a4', 'landscape');

        return $pdf->download("Sertifikat-{$course->slug}-{$certificate->certificate_code}.pdf");
    }

    private function checkCompletion($merchant, $user, $course)
    {
        // Hitung total lesson yang published
        $totalLessons = Lesson::whereHas('module', function ($q) use ($course) {
            $q->where('course_id', $course->id);
        })
        ->where('is_published', true)
        ->count();

        if ($totalLessons === 0) return false;

        // Hitung lesson yang sudah completed_at
        $completedLessons = LessonProgress::where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->whereHas('lesson', function($q) use ($course) {
                $q->whereHas('module', function($subQ) use ($course) {
                    $subQ->where('course_id', $course->id);
                });
            })
            ->count();

        return $completedLessons >= $totalLessons;
    }
}