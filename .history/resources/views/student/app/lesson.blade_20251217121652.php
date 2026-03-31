@extends('student.app.layout')

@section('title', $lesson->title ?? 'Materi')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#4f46e5'; // Default indigo
    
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

    // Determine Proceed State
    $canProceed = (!$watchRequired || $videoDone) && (!$quizRequired || $quizDone);
@endphp

{{-- Page Container: Padding bawah ditambah (pb-48) agar konten paling bawah tidak ketutup tombol yang melayang --}}
<div class="pb-48 relative" style="--theme: {{ $theme }};">

  {{-- 1. STICKY APP HEADER (Glassmorphism) --}}
  <div class="sticky top-0 z-40 -mx-6 px-6 py-3 bg-white/90 backdrop-blur-xl border-b border-slate-200/60 transition-all duration-300">
    <div class="flex items-center justify-between">
      {{-- Back Button --}}
      <a href="{{ $courseUrl }}" wire:navigate.hover class="flex items-center justify-center w-10 h-10 -ml-2 rounded-full hover:bg-slate-100 active:scale-90 transition-all text-slate-600">
        <x-heroicon-s-chevron-left class="w-6 h-6" />
      </a>

      {{-- Context Title --}}
      <div class="flex-1 text-center px-4">
        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">
            {{ $lesson->module->title ?? 'Modul' }}
        </div>
        @if($isCompleted)
            <div class="flex items-center justify-center gap-1 text-[12px] font-black text-emerald-600">
                <x-heroicon-s-check-circle class="w-3.5 h-3.5" />
                <span>Selesai</span>
            </div>
        @else
            <div class="text-[12px] font-black text-slate-800 truncate">
                Materi Belajar
            </div>
        @endif
      </div>

      {{-- Spacer --}}
      <div class="w-8"></div> 
    </div>
  </div>

  {{-- 2. MAIN CONTENT --}}
  <div class="mt-5 space-y-6" wire:transition.fade>

    {{-- A. TITLE & META --}}
    <div class="space-y-3 px-1">
        <h1 class="text-[22px] font-black leading-tight text-slate-900 tracking-tight">
            {{ $lesson->title }}
        </h1>
        
        <div class="flex flex-wrap gap-2">
            {{-- Type Badge --}}
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-bold text-slate-600">
                @if($lesson->type === 'video') <x-heroicon-s-play-circle class="w-3.5 h-3.5" />
                @elseif($lesson->type === 'quiz') <x-heroicon-s-clipboard-document-list class="w-3.5 h-3.5" />
                @else <x-heroicon-s-document-text class="w-3.5 h-3.5" />
                @endif
                {{ ucfirst($lesson->type) }}
            </span>

            {{-- Requirement Badges --}}
            @if($watchRequired)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-100 text-[11px] font-bold text-amber-700">
                    <x-heroicon-s-eye class="w-3.5 h-3.5" />
                    Wajib Tonton
                </span>
            @endif
            @if($quizRequired)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 border border-orange-100 text-[11px] font-bold text-orange-700">
                    <x-heroicon-s-star class="w-3.5 h-3.5" />
                    Wajib Lulus
                </span>
            @endif
        </div>
    </div>

    {{-- B. VIDEO PLAYER (Immersive) --}}
    @if($lesson->type === 'video' && $lesson->video_url)
      <div class="relative w-full rounded-[28px] overflow-hidden shadow-xl shadow-slate-200 bg-slate-900">
        @if($hasVideoAccess)
          <div class="aspect-video relative">
            <video id="lessonPlayer" class="w-full h-full object-cover" controls playsinline preload="metadata">
              <source src="{{ $lesson->video_url }}" type="video/mp4">
            </video>
          </div>
        @else
          {{-- Locked State --}}
          <div class="aspect-video flex flex-col items-center justify-center p-6 text-center bg-slate-100">
            <div class="w-12 h-12 rounded-2xl bg-slate-200 flex items-center justify-center mb-3">
                <x-heroicon-s-lock-closed class="w-6 h-6 text-slate-400" />
            </div>
            <h3 class="text-sm font-bold text-slate-800">Video Terkunci</h3>
            <p class="text-xs text-slate-500 mt-1">Paket Anda tidak mendukung streaming video.</p>
          </div>
        @endif
      </div>
    @endif

    {{-- C. CONTENT CARD (Text/HTML) --}}
    @if(!empty($lesson->content_html))
      <div class="bg-white rounded-[32px] p-6 shadow-[0_4px_20px_-12px_rgba(0,0,0,0.06)] border border-slate-100">
          <div class="prose prose-slate prose-sm max-w-none prose-img:rounded-[20px] prose-headings:font-bold prose-a:text-[var(--theme)]">
              {!! $lesson->content_html !!}
          </div>
      </div>
    @endif

    {{-- D. QUIZ SECTION --}}
    @if($lesson->type === 'quiz' && $hasQuizData)
        <div class="bg-gradient-to-br from-indigo-50 to-white rounded-[32px] p-6 border border-indigo-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-100/50 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none"></div>
            
            <div class="flex items-start gap-4 relative z-10">
                <div class="w-12 h-12 rounded-[20px] bg-white shadow-sm flex items-center justify-center text-indigo-600 border border-indigo-50 shrink-0">
                    <x-heroicon-s-academic-cap class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="text-lg font-black text-slate-900 leading-tight">Waktunya Kuis!</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        {{ $quizRequired ? 'Selesaikan kuis ini untuk membuka materi selanjutnya.' : 'Uji pemahamanmu dengan kuis singkat ini.' }}
                    </p>
                </div>
            </div>

            <div class="mt-6">
                @if(!$hasQuizAccess)
                    <div class="p-3 rounded-[18px] bg-slate-100 border border-slate-200 text-xs font-bold text-slate-500 text-center">
                        Akses Kuis Dibatasi
                    </div>
                @elseif($quizDone)
                    <div class="flex items-center gap-3 p-4 rounded-[22px] bg-emerald-50 border border-emerald-100">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <x-heroicon-s-check class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="text-sm font-bold text-emerald-800">Kamu Lulus!</div>
                            <div class="text-[11px] text-emerald-600">Skor tinggi tercatat.</div>
                        </div>
                    </div>
                @else
                    <a href="{{ $quizUrl }}" wire:navigate class="flex items-center justify-center gap-2 w-full py-3.5 rounded-[22px] bg-indigo-600 text-white text-sm font-bold shadow-lg shadow-indigo-600/20 active:scale-[0.98] transition-all">
                        <x-heroicon-s-play class="w-4 h-4" />
                        Mulai Kerjakan
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- E. ATTACHMENT FILE --}}
    @if($hasFile)
        <div class="bg-slate-50 rounded-[28px] p-5 border border-slate-100">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Lampiran</h3>
            @if($hasDownloadAccess)
                <a href="{{ \Illuminate\Support\Facades\Storage::url($lesson->attachment_path) }}" target="_blank"
                   class="flex items-center gap-4 bg-white p-3 rounded-[20px] shadow-sm border border-slate-100 active:scale-[0.98] transition-transform">
                    <div class="w-10 h-10 rounded-[14px] bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <x-heroicon-s-document-text class="w-5 h-5" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-bold text-slate-800 truncate">Download Materi</div>
                        <div class="text-[11px] text-slate-400">PDF / Dokumen Pendukung</div>
                    </div>
                    <x-heroicon-s-arrow-down-tray class="w-5 h-5 text-slate-300" />
                </a>
            @else
                <div class="flex items-center gap-3 p-3 opacity-60">
                    <x-heroicon-s-lock-closed class="w-5 h-5 text-slate-400" />
                    <span class="text-xs font-bold text-slate-500">Download Terkunci</span>
                </div>
            @endif
        </div>
    @endif

    {{-- F. MARK AS COMPLETE (Text Only) --}}
    @if($lesson->type === 'text' && !$isCompleted)
        <button id="btnMarkTextComplete" 
           class="w-full py-4 rounded-[24px] bg-[var(--theme)] text-white font-bold text-sm shadow-xl shadow-indigo-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
            <x-heroicon-s-check-circle class="w-5 h-5" />
            Saya Sudah Membaca
        </button>
    @endif

    {{-- G. PROGRESS BAR (Sticky Bottom Context) --}}
    @if($lesson->type !== 'quiz')
        <div class="bg-white rounded-[24px] p-4 border border-slate-100 shadow-sm">
            <div class="flex justify-between text-[11px] font-bold text-slate-500 mb-2">
                <span>Progress Materi</span>
                <span id="progressPercent">{{ round($watchedPercent) }}%</span>
            </div>
            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                <div id="progressBar" class="h-full bg-[var(--theme)] rounded-full transition-all duration-500" style="width: {{ $watchedPercent }}%"></div>
            </div>
        </div>
    @endif

    {{-- H. COMMENTS --}}
    @if($hasCommentsAccess)
        <div class="bg-white rounded-[32px] p-1 border border-slate-100 shadow-sm">
            @include('student.app.comments')
        </div>
    @endif

  </div>

  {{-- 3. FLOATING ACTION BUTTONS (Raised Position) --}}
  {{-- Posisi dinaikkan ke bottom-[100px] (kira-kira) agar berada DI ATAS navbar utama --}}
  <div class="fixed bottom-[calc(6rem+env(safe-area-inset-bottom))] left-0 right-0 z-30 pointer-events-none px-6">
      <div class="mx-auto max-w-[580px] grid grid-cols-2 gap-4 pointer-events-auto">
          {{-- List Button --}}
          <a href="{{ $courseUrl }}" wire:navigate.hover 
             class="flex items-center justify-center gap-2 py-3.5 rounded-[24px] bg-white border border-slate-200 text-slate-700 text-[13px] font-bold shadow-xl shadow-slate-200/40 active:scale-[0.96] transition-transform">
              <x-heroicon-s-list-bullet class="w-5 h-5 text-slate-400" />
              Daftar
          </a>

          {{-- Next Button --}}
          @if($nextLesson)
              <a href="{{ $canProceed ? $nextUrl : '#' }}" 
                 wire:navigate.hover
                 class="flex items-center justify-center gap-2 py-3.5 rounded-[24px] text-white text-[13px] font-bold shadow-xl shadow-indigo-500/30 active:scale-[0.96] transition-transform {{ $canProceed ? 'bg-[var(--theme)]' : 'bg-slate-300 cursor-not-allowed' }}"
                 @if(!$canProceed) onclick="window.__showToast('Selesaikan materi ini dulu ya!','warn'); return false;" @endif>
                  <span>Lanjut</span>
                  <x-heroicon-s-arrow-right class="w-4 h-4" />
              </a>
          @else
              <button disabled class="flex items-center justify-center gap-2 py-3.5 rounded-[24px] bg-emerald-500 text-white text-[13px] font-bold shadow-xl shadow-emerald-500/30">
                  <x-heroicon-s-star class="w-4 h-4" />
                  Selesai
              </button>
          @endif
      </div>
  </div>

  {{-- TOAST NOTIFICATION --}}
  <div id="toast" class="fixed top-20 left-1/2 -translate-x-1/2 z-[100] transition-all duration-300 opacity-0 translate-y-[-20px] pointer-events-none">
      <div id="toastInner" class="bg-slate-900/90 backdrop-blur-md text-white px-5 py-3 rounded-full shadow-2xl text-xs font-bold flex items-center gap-2">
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
    
    if (!toast) return;

    msgEl.innerText = msg;
    
    // Style adjustments
    inner.className = `backdrop-blur-md px-5 py-3 rounded-full shadow-2xl text-xs font-bold flex items-center gap-2 transition-colors ${
        type === 'ok' ? 'bg-emerald-600/90 text-white' : 
        type === 'warn' ? 'bg-amber-500/90 text-white' : 
        'bg-slate-900/90 text-white'
    }`;

    toast.classList.remove('opacity-0', 'translate-y-[-20px]');
    toast.classList.add('opacity-100', 'translate-y-0');

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-y-0');
        toast.classList.add('opacity-0', 'translate-y-[-20px]');
    }, 2500);
  }
  window.__showToast = showToast;

  async function sendProgress(data) {
    try {
      const res = await fetch(progressUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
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
    window.location.href = window.location.href;
  }

  function init() {
    if (window[`__lesson_bound_${lessonId}`]) return;
    window[`__lesson_bound_${lessonId}`] = true;

    const btnMarkComplete = document.getElementById('btnMarkTextComplete');
    const videoPlayer = document.getElementById('lessonPlayer');

    // TEXT COMPLETE
    if (btnMarkComplete) {
      btnMarkComplete.addEventListener('click', async () => {
        btnMarkComplete.disabled = true;
        btnMarkComplete.style.opacity = '0.7';
        showToast('Menyimpan progress...', 'info');

        const res = await sendProgress({
          watched_seconds: durationFallback,
          duration_seconds: durationFallback,
          last_position_seconds: durationFallback,
        });

        if (res && res.status === 'success') {
          showToast('Progress tersimpan! 🎉', 'ok');
          setTimeout(() => softRefresh(), 500);
        } else {
          showToast('Gagal menyimpan. Coba lagi.', 'warn');
          btnMarkComplete.disabled = false;
          btnMarkComplete.style.opacity = '1';
        }
      });
    }

    // VIDEO PLAYER
    if (isVideo && videoPlayer) {
      let lastSentAt = 0;
      let maxWatched = 0;

      videoPlayer.addEventListener('timeupdate', async () => {
        const now = Date.now();
        const current = videoPlayer.currentTime || 0;
        if (current > maxWatched) maxWatched = current;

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
        setTimeout(() => softRefresh(), 500);
      });
    }
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
})();
</script>
@endsection