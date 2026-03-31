@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    $hex = ltrim($theme, '#');
    $r = hexdec(substr($hex,0,2)); $g = hexdec(substr($hex,2,2)); $b = hexdec(substr($hex,4,2));
    $themeRgb = "$r, $g, $b";

    $progress = $progress ?? null;
    $videoDone = (bool) ($progress?->video_completed_at ?? false);
    $quizDone  = (bool) ($progress?->quiz_passed_at ?? false);
    $isCompleted = (bool) ($progress?->completed_at ?? false);

    $quiz = $quiz ?? null;
    $hasQuizData   = !empty($quiz); 
    $hasFile = !empty($lesson->attachment_path);

    // [LOGIC GATING]
    $watchRequired = ($lesson->type === 'video') && ($lesson->require_watch_full ?? false);
    $quizRequired  = ($lesson->type === 'quiz') || ($lesson->require_quiz_pass ?? false);

    // Cek Hak Akses Fitur dari Paket
    $hasQuizAccess = $canTakeQuiz ?? false; 
    $hasVideoAccess = $canWatchVideo ?? true;
    $hasDownloadAccess = $canDownload ?? false;
    $hasCommentsAccess = $canViewComments ?? false; // [NEW]

    // Logic Tombol Next
    $canProceed = (!$watchRequired || $videoDone) && (!$quizRequired || $quizDone);

    $nextUrl = $nextLesson ? route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $nextLesson->id]) : route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]);
    $progressUrl = route('student.app.lesson.progress', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
    $quizUrl = route('student.app.lesson.quiz', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
@endphp

<style>
    :root { --primary: {{ $theme }}; --primary-rgb: {{ $themeRgb }}; --bg-soft: #f9fafb; --border-color: #e5e7eb; --text-main: #111827; --text-muted: #6b7280; }
    .lesson-container { max-width: 800px; margin: 0 auto; font-family: 'Inter', sans-serif; color: var(--text-main); }
    .nav-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
    .back-link { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; color: var(--text-muted); text-decoration: none; }
    .card { background: #fff; border-radius: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid var(--border-color); overflow: hidden; margin-bottom: 1.5rem; }
    .video-wrapper { position: relative; padding-bottom: 56.25%; height: 0; background: #000; }
    .video-wrapper video { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
    .content-body { padding: 1.5rem; line-height: 1.6; }
    .lesson-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem; }
    .lesson-meta { font-size: 0.75rem; color: var(--text-muted); }
    .progress-section { padding: 1.25rem; border-top: 1px solid var(--border-color); background: #fdfdfd; }
    .progress-track { height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden; margin-top: 0.5rem; }
    .progress-fill { height: 100%; background: var(--primary); width: 0%; transition: width 0.5s ease; }
    
    .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.9rem; cursor: pointer; border: none; text-decoration: none; width: 100%; }
    .btn-primary { background-color: var(--primary); color: #fff; }
    .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; background: #9ca3af; }
    .btn-outline { background: transparent; border: 1px solid var(--border-color); color: var(--text-main); }
    
    .quiz-box { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 1rem; border-radius: 0.75rem; display: flex; justify-content: space-between; align-items: center; }
    .quiz-locked { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .video-locked { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; background: #f9fafb; color: var(--text-muted); text-align: center; height: 100%; }
    
    .download-section { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px dashed var(--border-color); }
    .download-card { display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 1px solid var(--border-color); border-radius: 0.75rem; background: #f9fafb; transition: all 0.2s; text-decoration: none; color: inherit; }
    .download-card:hover { border-color: var(--primary); background: #fff; }
    .download-icon { width: 40px; height: 40px; background: #e0e7ff; color: var(--primary); display: flex; align-items: center; justify-content: center; border-radius: 0.5rem; }
    .download-locked { opacity: 0.7; cursor: not-allowed; background: #f3f4f6; border-style: dashed; }
    
    .nav-footer { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 2rem; }
</style>

<div class="lesson-container">
    {{-- Header --}}
    <div class="nav-header">
        <a href="{{ route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]) }}" class="back-link">&larr; Kembali ke Materi</a>
        @if($isCompleted) <span style="font-size: 0.7rem; font-weight: 700; color: #047857; background: #ecfdf5; padding: 2px 8px; border-radius: 99px;">✓ SELESAI</span> @endif
    </div>

    {{-- Main Card --}}
    <div class="card">
        {{-- Video Player --}}
        @if($lesson->type === 'video' && $lesson->video_url)
            @if($hasVideoAccess)
                <div class="video-wrapper">
                    <video id="lessonPlayer" controls playsinline><source src="{{ $lesson->video_url }}" type="video/mp4"></video>
                </div>
            @else
                <div class="video-locked">
                    <svg style="width: 48px; height: 48px; margin-bottom: 0.5rem; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <p style="font-weight: 600;">Fitur Video Streaming tidak tersedia di paket Anda.</p>
                </div>
            @endif
        @endif

        <div class="content-body">
            <h1 class="lesson-title">{{ $lesson->title }}</h1>
            <div class="lesson-meta">
                <span>{{ $lesson->module->title ?? 'Module' }}</span> • <span>{{ ucfirst($lesson->type) }}</span>
            </div>
            
            {{-- Content --}}
            @if(!empty($lesson->content_html))
                <div style="margin-top: 1.5rem; border-top: 1px solid #f3f4f6; padding-top: 1.5rem;">{!! $lesson->content_html !!}</div>
            @endif

            {{-- Quiz Info --}}
            @if($lesson->type === 'quiz')
                <div style="margin-top: 1.5rem; padding: 1.5rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.75rem; text-align: center;">
                    <h3 style="color: #166534; font-weight: 700; margin-bottom: 0.5rem;">Evaluasi Pembelajaran</h3>
                    <p style="font-size: 0.9rem; color: #15803d; margin-bottom: 0;">Silakan kerjakan kuis di bawah ini untuk menyelesaikan materi ini.</p>
                </div>
            @endif

            {{-- Download Section --}}
            @if($hasFile)
                <div class="download-section">
                    <h4 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.75rem;">Materi Tambahan</h4>
                    @if($hasDownloadAccess)
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($lesson->attachment_path) }}" target="_blank" class="download-card">
                            <div class="download-icon">
                                <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            </div>
                            <div style="flex:1;">
                                <div style="font-weight: 500; font-size: 0.9rem;">Download Lampiran</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Klik untuk mengunduh file materi.</div>
                            </div>
                        </a>
                    @else
                        <div class="download-card download-locked">
                            <div class="download-icon" style="background: #f3f4f6; color: #9ca3af;">
                                <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            </div>
                            <div style="flex:1;">
                                <div style="font-weight: 500; font-size: 0.9rem; color: #6b7280;">Download Terkunci</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Paket Anda tidak mendukung fitur ini.</div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Text Complete Button --}}
            @if($lesson->type === 'text' && !$isCompleted)
                <div style="margin-top: 2rem; text-align: center; padding: 1.5rem; background: #f9fafb; border-radius: 1rem; border: 1px solid #e5e7eb;">
                    <p style="font-size: 0.9rem; margin-bottom: 1rem;">Sudah selesai membaca?</p>
                    <button id="btnMarkTextComplete" class="btn btn-primary" style="max-width: 200px;">Tandai Selesai</button>
                </div>
            @endif
        </div>

        {{-- Progress Bar --}}
        @if($lesson->type !== 'quiz')
            <div class="progress-section">
                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; font-weight: 600;">
                    <span>Progress Belajar</span>
                    <span id="progressPercent">{{ $progress->watched_percent ?? 0 }}%</span>
                </div>
                <div class="progress-track"><div id="progressBar" class="progress-fill" style="width: {{ $progress->watched_percent ?? 0 }}%;"></div></div>
            </div>
        @endif
    </div>

    {{-- QUIZ SECTION --}}
    @if($hasQuizData)
        <div class="card" style="padding: 1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 0.5rem;">
                <h3 style="font-weight: 700; font-size: 1rem;">{{ $quiz->title ?? 'Kuis' }}</h3>
                @if(!$quizRequired) 
                    <span style="font-size: 0.7rem; background: #eff6ff; color: #1e40af; padding: 2px 8px; border-radius: 6px;">Opsional</span>
                @else
                    <span style="font-size: 0.7rem; background: #fff7ed; color: #9a3412; padding: 2px 8px; border-radius: 6px;">Wajib Lulus</span>
                @endif
            </div>
            
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                {{ $quizRequired ? 'Anda wajib lulus kuis ini untuk melanjutkan.' : 'Uji pemahaman Anda dengan kuis ini (tidak wajib).' }}
            </p>

            @if(!$hasQuizAccess)
                <div class="quiz-box quiz-locked"><span>Fitur Kuis tidak tersedia di paket Anda.</span></div>
            @elseif($quizDone)
                <div class="quiz-box"><strong>✅ Selamat! Anda Lulus Kuis.</strong></div>
            @else
                <a href="{{ $quizUrl }}" class="btn btn-outline" style="border-color: var(--primary); color: var(--primary);">Mulai Kerjakan Kuis</a>
            @endif
        </div>
    @endif

    {{-- [NEW] DISKUSI / KOMENTAR SECTION DENGAN GATING --}}
    @if($hasCommentsAccess)
        <div class="card" style="padding: 1.5rem;">
            @include('student.app.comments')
        </div>
    @else
        <div class="card" style="padding: 2rem; text-align: center; color: #9ca3af; border: 1px dashed #d1d5db;">
            <svg style="width: 48px; height: 48px; margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
            <p style="font-weight: 600;">Fitur Diskusi tidak tersedia di paket Anda.</p>
        </div>
    @endif

    {{-- Footer Nav --}}
    <div class="nav-footer">
        <a href="{{ route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]) }}" class="btn btn-outline">Daftar Materi</a>
        @if($nextLesson)
            <a href="{{ $canProceed ? $nextUrl : '#' }}" class="btn btn-primary" @if(!$canProceed) disabled onclick="event.preventDefault(); alert('Selesaikan materi & kuis (jika wajib) untuk lanjut.');" @endif>Materi Selanjutnya →</a>
        @else
            <button class="btn btn-primary" disabled style="background: #10b981; opacity: 1;">Kelas Selesai 🎉</button>
        @endif
    </div>
</div>

<script>
(function() {
    const progressUrl = @json($progressUrl);
    const duration = @json($lesson->duration_seconds > 0 ? $lesson->duration_seconds : 10);
    const isVideo = @json($lesson->type === 'video');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const btnMarkComplete = document.getElementById('btnMarkTextComplete');
    const videoPlayer = document.getElementById('lessonPlayer');

    async function sendProgress(data) {
        try {
            const res = await fetch(progressUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify(data)
            });
            return await res.json();
        } catch (e) { return null; }
    }

    if (btnMarkComplete) {
        btnMarkComplete.addEventListener('click', async () => {
            btnMarkComplete.innerHTML = 'Menyimpan...'; btnMarkComplete.disabled = true;
            const res = await sendProgress({ watched_seconds: duration, duration_seconds: duration, last_position_seconds: duration });
            if (res && res.status === 'success') window.location.reload();
            else { alert('Gagal menyimpan.'); btnMarkComplete.disabled = false; btnMarkComplete.innerHTML = 'Tandai Selesai'; }
        });
    }

    if (isVideo && videoPlayer) {
        let lastSent = 0; let maxWatched = 0;
        videoPlayer.addEventListener('timeupdate', async () => {
            const now = Date.now(); const current = videoPlayer.currentTime;
            if (current > maxWatched) maxWatched = current;
            if (now - lastSent > 5000 || videoPlayer.ended) {
                lastSent = now;
                const res = await sendProgress({ 
                    watched_seconds: Math.round(maxWatched), 
                    duration_seconds: Math.round(videoPlayer.duration || duration), 
                    last_position_seconds: Math.round(current) 
                });
                if (res && res.status === 'success') { 
                    const pBar = document.getElementById('progressBar');
                    const pText = document.getElementById('progressPercent');
                    if(pBar) pBar.style.width = res.watched_percent + '%'; 
                    if(pText) pText.innerText = Math.round(res.watched_percent) + '%'; 
                }
            }
        });
        videoPlayer.addEventListener('ended', async () => {
            await sendProgress({ 
                watched_seconds: Math.round(videoPlayer.duration), 
                duration_seconds: Math.round(videoPlayer.duration), 
                last_position_seconds: Math.round(videoPlayer.duration) 
            });
            window.location.reload();
        });
    }
})();
</script>
@endsection