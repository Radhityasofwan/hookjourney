@extends('student.app.layout')

@section('title', $lesson->title ?? 'Materi')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#4f46e5'; 
    
    // Progress Data
    $progress = $progress ?? null;
    $videoDone = (bool) ($progress?->video_completed_at ?? false);
    $quizDone  = (bool) ($progress?->quiz_passed_at ?? false);
    $isCompleted = (bool) ($progress?->completed_at ?? false);

    // Context Data
    $quiz = $quiz ?? null;
    $hasQuizData = !empty($quiz);
    $hasFile = !empty($lesson->attachment_path);

    // Gating Logic
    $watchRequired = ($lesson->type === 'video') && ($lesson->require_watch_full ?? false);
    $quizRequired  = ($lesson->type === 'quiz') || ($lesson->require_quiz_pass ?? false);
    
    // [FIX] Support tipe 'article' dan 'text'
    $isTextType = in_array($lesson->type, ['text', 'article']);

    // [FIX ERROR] Definisikan textDone sebelum dipakai di canProceed
    // Jika tipe text/artikel, cek isCompleted. Jika bukan (video/quiz), anggap true (bypass).
    $textDone = $isTextType ? $isCompleted : true;

    // Access Rights
    $hasQuizAccess = $canTakeQuiz ?? false;
    $hasVideoAccess = $canWatchVideo ?? true;
    $hasDownloadAccess = $canDownload ?? false;
    $hasCommentsAccess = $canViewComments ?? false;

    // Navigation URLs
    $courseUrl = route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]);
    $nextUrl = $nextLesson
        ? route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $nextLesson->id])
        : $courseUrl;

    $progressUrl = route('student.app.lesson.progress', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
    $quizUrl = route('student.app.lesson.quiz', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);

    $watchedPercent = (float) ($progress->watched_percent ?? 0);
    $durationFallback = (int) (($lesson->duration_seconds ?? 0) > 0 ? $lesson->duration_seconds : 10);

    // Determine Proceed State (Gating Sinkron)
    // Syarat lanjut: (Video selesai JIKA wajib) DAN (Kuis lulus JIKA wajib) DAN (Teks selesai JIKA tipe teks)
    $canProceed = (!$watchRequired || $videoDone) && (!$quizRequired || $quizDone) && $textDone;
@endphp

{{-- Page Container --}}
<div class="pb-48 relative" style="--theme: {{ $theme }};">

  {{-- 1. PAGE HEADER (JUDUL HALAMAN - TIDAK STICKY) --}}
  <div class="pt-2 pb-4">
    <div class="flex items-center justify-between gap-4">
      {{-- Back Button --}}
      <a href="{{ $courseUrl }}" wire:navigate class="flex items-center justify-center w-10 h-10 rounded-full bg-white border border-slate-100 shadow-sm active:scale-95 transition-transform text-slate-600 hover:text-[var(--theme)]">
        <x-heroicon-s-chevron-left class="w-5 h-5" />
      </a>

      {{-- Context Title (Judul Modul) --}}
      <div class="flex-1 text-center min-w-0">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">
            {{ $lesson->module->title ?? 'Modul' }}
        </div>
        @if($isCompleted)
            <div class="flex items-center justify-center gap-1.5 text-[12px] font-black text-emerald-600">
                <x-heroicon-s-check-circle class="w-4 h-4" />
                <span>Selesai</span>
            </div>
        @else
            <div class="text-[13px] font-black text-slate-800 truncate">
                Materi Belajar
            </div>
        @endif
      </div>

      {{-- Spacer (Balance Layout) --}}
      <div class="w-10"></div> 
    </div>
  </div>

  {{-- 2. MAIN CONTENT --}}
  <div class="space-y-6 px-1">

    {{-- A. TITLE & META --}}
    <div class="space-y-3 text-center sm:text-left">
        <h1 class="text-[22px] font-black leading-snug text-slate-900 tracking-tight">
            {{ $lesson->title }}
        </h1>
        
        <div class="flex flex-wrap justify-center sm:justify-start gap-2">
            {{-- Type Badge --}}
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] font-bold text-slate-600">
                @if($lesson->type === 'video') <x-heroicon-s-play-circle class="w-3.5 h-3.5" />
                @elseif($lesson->type === 'quiz') <x-heroicon-s-clipboard-document-list class="w-3.5 h-3.5" />
                @else <x-heroicon-s-document-text class="w-3.5 h-3.5" />
                @endif
                {{ ucfirst($lesson->type) }}
            </span>

            {{-- Requirement Badges --}}
            @if($watchRequired)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-100 text-[11px] font-bold text-amber-700">
                    <x-heroicon-s-eye class="w-3.5 h-3.5" />
                    Wajib Tonton
                </span>
            @endif
            @if($quizRequired)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-orange-50 border border-orange-100 text-[11px] font-bold text-orange-700">
                    <x-heroicon-s-star class="w-3.5 h-3.5" />
                    Wajib Lulus
                </span>
            @endif
        </div>
    </div>

    {{-- B. VIDEO PLAYER --}}
    @if($lesson->type === 'video' && $lesson->video_url)
      <div class="relative w-full rounded-2xl overflow-hidden bg-black border border-slate-800 shadow-md">
        @if($hasVideoAccess)
          <div class="aspect-video relative">
            <video id="lessonPlayer" class="w-full h-full object-cover" controls playsinline preload="metadata">
              <source src="{{ $lesson->video_url }}" type="video/mp4">
            </video>
          </div>
        @else
          <div class="aspect-video flex flex-col items-center justify-center p-6 text-center bg-slate-100">
            <div class="w-12 h-12 rounded-full bg-slate-200 flex items-center justify-center mb-3 text-slate-400">
                <x-heroicon-s-lock-closed class="w-6 h-6" />
            </div>
            <h3 class="text-sm font-bold text-slate-800">Video Terkunci</h3>
            <p class="text-[11px] text-slate-500 mt-1 max-w-[200px]">Paket tidak mendukung.</p>
          </div>
        @endif
      </div>
    @endif

    {{-- C. CONTENT CARD --}}
    @if(!empty($lesson->content_html))
      <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <div class="prose prose-slate prose-sm max-w-none prose-img:rounded-xl prose-a:text-[var(--theme)] prose-p:leading-relaxed">
              {!! $lesson->content_html !!}
          </div>
      </div>
    @endif

    {{-- D. QUIZ SECTION --}}
    @if($lesson->type === 'quiz' && $hasQuizData)
        <div class="bg-indigo-50 rounded-2xl p-5 border border-indigo-100">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-indigo-600 shrink-0">
                    <x-heroicon-s-academic-cap class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-[15px] font-bold text-slate-900">Kuis Materi</h3>
                    <p class="text-[12px] text-slate-600 mt-1 leading-relaxed">
                        {{ $quizRequired ? 'Wajib lulus untuk lanjut.' : 'Uji pemahamanmu.' }}
                    </p>
                </div>
            </div>

            <div class="mt-5">
                @if(!$hasQuizAccess)
                    <div class="p-3 rounded-xl bg-slate-200/50 text-xs font-bold text-slate-500 text-center">
                        Akses Dibatasi
                    </div>
                @elseif($quizDone)
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-white border border-emerald-100 shadow-sm">
                        <x-heroicon-s-check-circle class="w-5 h-5 text-emerald-500" />
                        <span class="text-sm font-bold text-emerald-700">Lulus Kuis</span>
                    </div>
                @else
                    <a href="{{ $quizUrl }}" wire:navigate class="flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-indigo-600 text-white text-sm font-bold shadow-md active:scale-95 transition-transform hover:bg-indigo-700">
                        <x-heroicon-s-play class="w-4 h-4" />
                        Mulai Kuis
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- E. ATTACHMENT --}}
    @if($hasFile)
        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200">
            <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Lampiran</h3>
            @if($hasDownloadAccess)
                <a href="{{ \Illuminate\Support\Facades\Storage::url($lesson->attachment_path) }}" target="_blank"
                   class="flex items-center gap-3 bg-white p-3 rounded-xl border border-slate-200 shadow-sm active:scale-95 transition-transform hover:border-indigo-200 group">
                    <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 group-hover:bg-blue-100 transition-colors">
                        <x-heroicon-s-document-text class="w-5 h-5" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-bold text-slate-800 truncate">Download File</div>
                        <div class="text-[10px] text-slate-500">PDF / Dokumen</div>
                    </div>
                    <x-heroicon-s-arrow-down-tray class="w-4 h-4 text-slate-400 group-hover:text-blue-500 transition-colors" />
                </a>
            @else
                <div class="flex items-center gap-2 text-slate-400 text-xs font-bold">
                    <x-heroicon-s-lock-closed class="w-4 h-4" />
                    <span>Download Terkunci</span>
                </div>
            @endif
        </div>
    @endif

    {{-- F. MARK AS COMPLETE (FIX: Support 'text' OR 'article') --}}
    @if($isTextType && !$isCompleted)
        <button id="btnMarkTextComplete" 
           class="w-full py-3.5 rounded-xl bg-[var(--theme)] text-white font-bold text-sm shadow-md active:scale-95 transition-transform flex items-center justify-center gap-2 mt-4 hover:shadow-lg">
            <x-heroicon-s-check class="w-5 h-5" />
            Tandai Selesai
        </button>
    @endif

    {{-- G. PROGRESS BAR --}}
    @if($lesson->type !== 'quiz')
        <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
            <div class="flex justify-between text-[11px] font-bold text-slate-500 mb-2">
                <span>Progress</span>
                <span id="progressPercent">{{ round($watchedPercent) }}%</span>
            </div>
            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                <div id="progressBar" class="h-full bg-[var(--theme)] rounded-full transition-all duration-500" style="width: {{ $watchedPercent }}%"></div>
            </div>
        </div>
    @endif

    {{-- H. COMMENTS --}}
    @if($hasCommentsAccess)
        <div class="bg-white rounded-2xl p-1 border border-slate-100 shadow-sm overflow-hidden">
            @include('student.app.comments')
        </div>
    @endif

  </div>

  {{-- 3. FLOATING ACTION BUTTONS (Tetap Beku/Sticky di Bawah) --}}
  {{-- [MODIFIKASI] bottom-[120px] untuk mengangkat tombol jauh di atas Nav Bar --}}
  <div class="fixed bottom-[120px] left-0 right-0 z-30 pointer-events-none px-6">
      <div class="mx-auto max-w-[480px] grid grid-cols-2 gap-3 pointer-events-auto">
          {{-- List Button --}}
          <a href="{{ $courseUrl }}" wire:navigate 
             class="flex items-center justify-center gap-2 py-3 rounded-xl bg-white border border-slate-200 text-slate-700 text-[13px] font-bold shadow-xl shadow-slate-200/40 active:scale-[0.96] transition-transform hover:bg-slate-50">
              <x-heroicon-s-list-bullet class="w-4 h-4 text-slate-400" />
              Daftar
          </a>

          {{-- Next Button (Dynamic State) --}}
          @if($nextLesson)
              @if($canProceed)
                  <a href="{{ $nextUrl }}" wire:navigate
                     class="flex items-center justify-center gap-2 py-3 rounded-xl text-white text-[13px] font-bold shadow-xl shadow-indigo-500/30 active:scale-[0.96] transition-transform bg-[var(--theme)] hover:opacity-90">
                      <span>Lanjut</span>
                      <x-heroicon-s-arrow-right class="w-4 h-4" />
                  </a>
              @else
                  <button onclick="window.__showToast('Selesaikan materi ini dulu ya!', 'warn')" 
                     class="flex items-center justify-center gap-2 py-3 rounded-xl bg-slate-300 text-white text-[13px] font-bold shadow-none cursor-not-allowed">
                      <span>Lanjut</span>
                      <x-heroicon-s-lock-closed class="w-4 h-4" />
                  </button>
              @endif
          @else
              <button disabled class="flex items-center justify-center gap-2 py-3 rounded-xl bg-emerald-500 text-white text-[13px] font-bold shadow-xl shadow-emerald-500/30">
                  <x-heroicon-s-star class="w-4 h-4" />
                  Selesai
              </button>
          @endif
      </div>
  </div>

  {{-- TOAST NOTIFICATION --}}
  <div id="toast" class="fixed top-24 left-1/2 -translate-x-1/2 z-[100] transition-all duration-300 opacity-0 translate-y-[-10px] pointer-events-none w-auto max-w-[300px]">
      <div id="toastInner" class="bg-slate-800 text-white px-4 py-2.5 rounded-full shadow-xl text-xs font-bold flex items-center justify-center gap-2 text-center">
          <span id="toastMsg">Notification</span>
      </div>
  </div>

</div>

{{-- JS LOGIC --}}
<script>
(function () {
  const lessonId = @json($lesson->id);
  const progressUrl = @json($progressUrl);
  const durationFallback = @json($durationFallback);
  const isVideo = @json($lesson->type === 'video');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

  // TOAST SYSTEM
  function showToast(msg, type = 'info') {
    const toast = document.getElementById('toast');
    const inner = document.getElementById('toastInner');
    const msgEl = document.getElementById('toastMsg');
    if (!toast || !inner || !msgEl) return;

    msgEl.innerText = msg;
    inner.className = `px-4 py-2.5 rounded-full shadow-xl text-xs font-bold flex items-center justify-center gap-2 text-center transition-colors ${
        type === 'ok' ? 'bg-emerald-600 text-white' : 
        type === 'warn' ? 'bg-amber-500 text-white' : 
        'bg-slate-800 text-white'
    }`;

    toast.classList.remove('opacity-0', 'translate-y-[-10px]');
    toast.classList.add('opacity-100', 'translate-y-0');

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-y-0');
        toast.classList.add('opacity-0', 'translate-y-[-10px]');
    }, 2500);
  }
  window.__showToast = showToast;

  // PROGRESS LOGIC
  async function sendProgress(data) {
    try {
      const res = await fetch(progressUrl, {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json', 
            'X-CSRF-TOKEN': csrfToken, 
            'Accept': 'application/json' 
        },
        body: JSON.stringify(data),
      });
      return await res.json();
    } catch (e) { return null; }
  }

  function setProgressUI(percent) {
    const pBar = document.getElementById('progressBar');
    const pText = document.getElementById('progressPercent');
    if (pBar) pBar.style.width = Math.max(0, Math.min(100, percent)) + '%';
    if (pText) pText.innerText = Math.round(percent) + '%';
  }

  function softRefresh() {
    if (window.Livewire?.navigate) return window.Livewire.navigate(window.location.href);
    window.location.href = window.location.href; // Fallback
  }

  // INIT
  function init() {
    if (window[`__lesson_bound_${lessonId}`]) return;
    window[`__lesson_bound_${lessonId}`] = true;

    const btnMarkComplete = document.getElementById('btnMarkTextComplete');
    const videoPlayer = document.getElementById('lessonPlayer');

    // Text Completion
    if (btnMarkComplete) {
      btnMarkComplete.addEventListener('click', async () => {
        btnMarkComplete.disabled = true;
        btnMarkComplete.style.opacity = '0.7';
        showToast('Menyimpan...', 'info');

        const res = await sendProgress({
          watched_seconds: durationFallback,
          duration_seconds: durationFallback,
          last_position_seconds: durationFallback,
        });

        if (res && res.status === 'success') {
          showToast('Selesai! 🎉', 'ok');
          setTimeout(() => softRefresh(), 300); // Reload agar button next aktif
        } else {
          showToast('Gagal menyimpan. Coba lagi.', 'warn');
          btnMarkComplete.disabled = false;
          btnMarkComplete.style.opacity = '1';
        }
      });
    }

    // Video Tracking
    if (isVideo && videoPlayer) {
      let lastSentAt = 0;
      let maxWatched = 0;

      videoPlayer.addEventListener('timeupdate', async () => {
        const now = Date.now();
        const current = videoPlayer.currentTime || 0;
        if (current > maxWatched) maxWatched = current;

        // Sync tiap 5 detik
        if (now - lastSentAt > 5000) {
          lastSentAt = now;
          const res = await sendProgress({
            watched_seconds: Math.round(maxWatched),
            duration_seconds: Math.round(videoPlayer.duration || durationFallback),
            last_position_seconds: Math.round(current),
          });
          if (res?.status === 'success' && res.watched_percent !== undefined) {
            setProgressUI(res.watched_percent);
          }
        }
      });

      videoPlayer.addEventListener('ended', async () => {
        await sendProgress({
          watched_seconds: Math.round(videoPlayer.duration || durationFallback),
          duration_seconds: Math.round(videoPlayer.duration || durationFallback),
          last_position_seconds: Math.round(videoPlayer.duration || durationFallback),
        });
        showToast('Video selesai! 🎬', 'ok');
        setTimeout(() => softRefresh(), 300); // Reload agar button next aktif
      });
    }
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
})();
</script>
@endsection