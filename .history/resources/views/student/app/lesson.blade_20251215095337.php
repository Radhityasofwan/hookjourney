@extends('student.app.layout')

@section('content')
@php
    // --- DATA PREPARATION ---
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    
    // Hitung warna RGB untuk shadow/opacity
    $hex = ltrim($theme, '#');
    $r = hexdec(substr($hex,0,2)); $g = hexdec(substr($hex,2,2)); $b = hexdec(substr($hex,4,2));
    $themeRgb = "$r, $g, $b";

    // Progress Logic
    $progress = $progress ?? null;
    $videoDone = (bool) ($progress?->video_completed_at ?? false);
    $quizDone  = (bool) ($progress?->quiz_passed_at ?? false);
    $isCompleted = (bool) ($progress?->completed_at ?? false);

    // Requirements
    $quizRequired  = (bool) ($lesson->require_quiz_pass ?? false);
    $watchRequired = (bool) ($lesson->require_watch_full ?? false);
    $hasQuizAccess = $canTakeQuiz ?? false; // Dari Controller (Cek Paket)

    // Logic Next Step (Server-side validation visual)
    // Next aktif jika: (Video selesai/tidak wajib) DAN (Quiz lulus/tidak wajib)
    $canProceed = (!$watchRequired || $videoDone) && (!$quizRequired || $quizDone);

    // URLs
    $nextUrl = $nextLesson ? route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $nextLesson->id]) : route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]);
    $progressUrl = route('student.app.lesson.progress', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
    $quizUrl = route('student.app.lesson.quiz', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
@endphp

{{-- 1. MODERN CSS (Inline scoped) --}}
<style>
    :root {
        --primary: {{ $theme }};
        --primary-rgb: {{ $themeRgb }};
        --bg-soft: #f9fafb;
        --border-color: #e5e7eb;
        --text-main: #111827;
        --text-muted: #6b7280;
    }

    /* Container & Layout */
    .lesson-container {
        max-width: 800px;
        margin: 0 auto;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--text-main);
    }

    /* Header Navigation */
    .nav-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-muted);
        text-decoration: none;
        transition: color 0.2s;
    }
    .back-link:hover { color: var(--primary); }

    /* Cards */
    .card {
        background: #fff;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.1);
        border: 1px solid var(--border-color);
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    /* Video Wrapper (16:9) */
    .video-wrapper {
        position: relative;
        padding-bottom: 56.25%; /* 16:9 */
        height: 0;
        background: #000;
    }
    .video-wrapper video {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
    }

    /* Typography */
    .lesson-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem; line-height: 1.4; }
    .lesson-meta { display: flex; gap: 0.75rem; font-size: 0.75rem; color: var(--text-muted); align-items: center; }
    .badge {
        padding: 0.15rem 0.5rem; border-radius: 99px; font-weight: 600; font-size: 0.7rem;
        border: 1px solid var(--border-color); background: var(--bg-soft);
    }

    /* Content Body */
    .content-body { padding: 1.5rem; line-height: 1.6; font-size: 0.95rem; color: #374151; }
    .content-body h2 { font-size: 1.1rem; font-weight: 700; margin-top: 1rem; margin-bottom: 0.5rem; }
    .content-body ul { margin-left: 1.25rem; list-style-type: disc; margin-bottom: 1rem; }
    .content-body p { margin-bottom: 1rem; }

    /* Progress Bar */
    .progress-section { padding: 1.25rem; border-top: 1px solid var(--border-color); background: #fdfdfd; }
    .progress-track { height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden; margin-top: 0.5rem; }
    .progress-fill { height: 100%; background: var(--primary); width: 0%; transition: width 0.5s ease; }

    /* Buttons */
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
        padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.9rem;
        cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; width: 100%;
    }
    .btn-primary {
        background-color: var(--primary); color: #fff;
        box-shadow: 0 4px 6px -1px rgba(var(--primary-rgb), 0.2);
    }
    .btn-primary:hover:not(:disabled) { filter: brightness(110%); transform: translateY(-1px); }
    .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; filter: grayscale(100%); }
    
    .btn-outline {
        background: transparent; border: 1px solid var(--border-color); color: var(--text-main);
    }
    .btn-outline:hover { background: var(--bg-soft); border-color: #d1d5db; }

    /* Quiz Box */
    .quiz-box {
        background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;
        padding: 1rem; border-radius: 0.75rem; margin-top: 1rem;
        display: flex; justify-content: space-between; align-items: center;
    }
    .quiz-locked {
        background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
    }

    /* Navigation Footer */
    .nav-footer { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 2rem; }
    
    /* Mark Complete Box */
    .mark-complete-box {
        text-align: center; padding: 2rem; background: var(--bg-soft); 
        border: 1px solid var(--border-color); border-radius: 1rem; margin-top: 2rem;
    }
</style>

<div class="lesson-container">

    {{-- HEADER --}}
    <div class="nav-header">
        <a href="{{ route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]) }}" class="back-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
            Kembali ke Materi
        </a>
        @if($isCompleted)
            <span class="badge" style="background: #ecfdf5; color: #047857; border-color: #a7f3d0;">
                ✓ SELESAI
            </span>
        @endif
    </div>

    {{-- CARD UTAMA --}}
    <div class="card">
        {{-- MEDIA PLAYER (Video) --}}
        @if($lesson->type === 'video' && $lesson->video_url)
            <div class="video-wrapper">
                <video id="lessonPlayer" controls playsinline controlsList="nodownload">
                    <source src="{{ $lesson->video_url }}" type="video/mp4">
                    Browser Anda tidak mendukung video.
                </video>
            </div>
        @endif

        <div class="content-body">
            <h1 class="lesson-title">{{ $lesson->title }}</h1>
            <div class="lesson-meta">
                <span>{{ $lesson->module->title ?? 'Module' }}</span>
                <span>•</span>
                <span>{{ $lesson->type === 'video' ? 'Video' : 'Artikel' }}</span>
                @if($lesson->duration_seconds)
                    <span>•</span>
                    <span>{{ gmdate("i:s", $lesson->duration_seconds) }}</span>
                @endif
            </div>

            {{-- ARTIKEL TEXT --}}
            @if(!empty($lesson->content_html))
                <div style="margin-top: 1.5rem; border-top: 1px solid #f3f4f6; padding-top: 1.5rem;">
                    {!! $lesson->content_html !!}
                </div>
            @endif

            {{-- MANUAL COMPLETION (Khusus Teks) --}}
            @if($lesson->type === 'text' && !$videoDone)
                <div class="mark-complete-box">
                    <p style="margin-bottom: 1rem; font-size: 0.9rem; color: var(--text-muted);">
                        Sudah selesai membaca materi ini?
                    </p>
                    <button id="btnMarkTextComplete" class="btn btn-primary" style="max-width: 250px;">
                        <span>Tandai Selesai</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    </button>
                </div>
            @endif
        </div>

        {{-- PROGRESS BAR SECTION --}}
        <div class="progress-section">
            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; font-weight: 600;">
                <span id="progressLabel">
                    @if($isCompleted) Materi Selesai @else Progress Belajar @endif
                </span>
                <span id="progressPercent">{{ $progress->watched_percent ?? 0 }}%</span>
            </div>
            <div class="progress-track">
                <div id="progressBar" class="progress-fill" style="width: {{ $progress->watched_percent ?? 0 }}%;"></div>
            </div>
        </div>
    </div>

    {{-- QUIZ SECTION --}}
    @if($quizRequired)
        <div class="card" style="padding: 1.5rem;">
            <h3 style="font-weight: 700; font-size: 1rem; margin-bottom: 0.5rem;">Kuis Pemahaman</h3>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                Anda wajib lulus kuis ini untuk melanjutkan ke materi berikutnya.
            </p>

            @if(!$hasQuizAccess)
                {{-- GATING: Fitur Kuis Tidak Termasuk Paket --}}
                <div class="quiz-box quiz-locked">
                    <div style="display:flex; gap:0.75rem; align-items:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        <span>Fitur Kuis tidak tersedia di paket membership Anda.</span>
                    </div>
                </div>
            @elseif($quizDone)
                {{-- QUIZ SELESAI --}}
                <div class="quiz-box">
                    <div style="display:flex; gap:0.75rem; align-items:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <strong>Selamat! Anda Lulus Kuis.</strong>
                    </div>
                </div>
            @else
                {{-- QUIZ AKTIF --}}
                <a href="{{ $quizUrl }}" class="btn btn-outline" style="border-color: var(--primary); color: var(--primary);">
                    Mulai Kerjakan Kuis
                </a>
            @endif
        </div>
    @endif

    {{-- NAVIGASI FOOTER --}}
    <div class="nav-footer">
        <a href="{{ route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]) }}" class="btn btn-outline">
            Daftar Materi
        </a>

        @if($nextLesson)
            <a href="{{ $canProceed ? $nextUrl : '#' }}" 
               class="btn btn-primary"
               @if(!$canProceed) disabled style="opacity: 0.5; cursor: not-allowed;" onclick="event.preventDefault(); alert('Selesaikan materi saat ini (tonton video/baca & kuis) untuk lanjut.');" @endif>
               Materi Selanjutnya →
            </a>
        @else
            <button class="btn btn-primary" disabled style="background: #10b981; opacity: 1;">
                Kelas Selesai 🎉
            </button>
        @endif
    </div>

</div>

{{-- 2. JAVASCRIPT LOGIC (Inline Clean) --}}
<script>
(function() {
    // --- Config ---
    const lessonId = @json($lesson->id);
    const progressUrl = @json($progressUrl);
    const duration = @json($lesson->duration_seconds > 0 ? $lesson->duration_seconds : 60);
    const isVideo = @json($lesson->type === 'video');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    // UI Elements
    const progressBar = document.getElementById('progressBar');
    const progressPercent = document.getElementById('progressPercent');
    const btnMarkComplete = document.getElementById('btnMarkTextComplete');
    const videoPlayer = document.getElementById('lessonPlayer');

    // --- Helper: Fetch Wrapper ---
    async function sendProgress(data) {
        try {
            const res = await fetch(progressUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            });
            return await res.json();
        } catch (e) {
            console.error("Progress Error:", e);
            return null;
        }
    }

    function updateUI(percent) {
        if(progressBar) progressBar.style.width = percent + '%';
        if(progressPercent) progressPercent.innerText = Math.round(percent) + '%';
    }

    // --- LOGIC 1: TEXT LESSON MANUAL COMPLETION ---
    if (btnMarkComplete) {
        btnMarkComplete.addEventListener('click', async () => {
            const originalText = btnMarkComplete.innerHTML;
            btnMarkComplete.innerHTML = 'Menyimpan...';
            btnMarkComplete.disabled = true;

            // Kirim 100% progress
            const result = await sendProgress({
                watched_seconds: duration,
                duration_seconds: duration,
                last_position_seconds: duration
            });

            if (result && result.ok) {
                // Sukses -> Reload untuk buka gembok next lesson
                window.location.reload();
            } else {
                alert('Gagal menyimpan progress. Cek koneksi internet.');
                btnMarkComplete.innerHTML = originalText;
                btnMarkComplete.disabled = false;
            }
        });
    }

    // --- LOGIC 2: VIDEO TRACKING (Throttled) ---
    if (isVideo && videoPlayer) {
        let lastSentTime = 0;
        let maxWatched = 0;

        const handleTimeUpdate = async () => {
            const now = Date.now();
            const current = videoPlayer.currentTime;
            
            // Simpan max posisi agar tidak curang di-seek
            if (current > maxWatched) maxWatched = current;

            // Kirim data setiap 5 detik atau jika di akhir
            if (now - lastSentTime > 5000 || videoPlayer.ended) {
                lastSentTime = now;
                
                const result = await sendProgress({
                    watched_seconds: Math.round(maxWatched),
                    duration_seconds: Math.round(videoPlayer.duration || duration),
                    last_position_seconds: Math.round(current)
                });

                if (result) {
                    updateUI(result.watched_percent);
                    // Jika selesai 100% dari server, bisa enable next button real-time (optional)
                }
            }
        };

        videoPlayer.addEventListener('timeupdate', handleTimeUpdate);
        
        // Force update saat selesai
        videoPlayer.addEventListener('ended', async () => {
            await sendProgress({
                watched_seconds: Math.round(videoPlayer.duration),
                duration_seconds: Math.round(videoPlayer.duration),
                last_position_seconds: Math.round(videoPlayer.duration)
            });
            window.location.reload(); // Refresh untuk update status UI
        });
    }

})();
</script>
@endsection