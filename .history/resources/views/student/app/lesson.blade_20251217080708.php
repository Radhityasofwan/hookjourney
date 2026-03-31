@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;

    // Theme color (fallback aman)
    $theme = $branding?->theme_color ?: '#111827';
    $hex = ltrim($theme, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $themeRgb = "{$r}, {$g}, {$b}";

    $progress = $progress ?? null;
    $videoDone = (bool) ($progress?->video_completed_at ?? false);
    $quizDone  = (bool) ($progress?->quiz_passed_at ?? false);
    $isCompleted = (bool) ($progress?->completed_at ?? false);

    $quiz = $quiz ?? null;
    $hasQuizData = !empty($quiz);
    $hasFile = !empty($lesson->attachment_path);

    // [LOGIC GATING]
    $watchRequired = ($lesson->type === 'video') && ($lesson->require_watch_full ?? false);
    $quizRequired  = ($lesson->type === 'quiz') || ($lesson->require_quiz_pass ?? false);

    // Hak akses fitur dari paket (di-pass dari controller)
    $hasQuizAccess = $canTakeQuiz ?? false;
    $hasVideoAccess = $canWatchVideo ?? true;
    $hasDownloadAccess = $canDownload ?? false;
    $hasCommentsAccess = $canViewComments ?? false;

    // Proceed ke next
    $canProceed = (!$watchRequired || $videoDone) && (!$quizRequired || $quizDone);

    $courseUrl = route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]);
    $nextUrl = $nextLesson
        ? route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $nextLesson->id])
        : $courseUrl;

    $progressUrl = route('student.app.lesson.progress', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
    $quizUrl = route('student.app.lesson.quiz', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);

    $watchedPercent = (float) ($progress->watched_percent ?? 0);
    $durationFallback = (int) (($lesson->duration_seconds ?? 0) > 0 ? $lesson->duration_seconds : 10);
@endphp

<div
  class="mx-auto w-full max-w-[860px] px-4 pb-28"
  style="--theme: {{ $theme }}; --theme-rgb: {{ $themeRgb }};"
>
  {{-- Sticky top header (feel app) --}}
  <div class="sticky top-0 z-30 -mx-4 px-4 pt-3 pb-3 bg-white/85 backdrop-blur border-b border-gray-200">
    <div class="flex items-center justify-between gap-3">
      <a
        href="{{ $courseUrl }}"
        wire:navigate
        class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700 hover:text-gray-900 active:scale-[0.99] transition"
      >
        <x-heroicon-o-chevron-left class="h-5 w-5" />
        <span>Materi</span>
      </a>

      <div class="flex items-center gap-2">
        <span class="text-xs font-semibold text-gray-500">
          {{ $lesson->module->title ?? 'Module' }}
        </span>

        @if($isCompleted)
          <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-1 text-xs font-extrabold text-emerald-700 border border-emerald-200">
            <x-heroicon-o-check-circle class="h-4 w-4" />
            SELESAI
          </span>
        @endif
      </div>
    </div>
  </div>

  {{-- Toast --}}
  <div id="toast"
       class="pointer-events-none fixed left-1/2 top-4 z-50 -translate-x-1/2 opacity-0 transition-opacity duration-200">
    <div id="toastInner"
         class="pointer-events-auto rounded-2xl bg-gray-900 text-white text-sm font-semibold px-4 py-3 shadow-lg">
      Notif
    </div>
  </div>

  {{-- Main card --}}
  <div class="mt-4 overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
    {{-- Video Area --}}
    @if($lesson->type === 'video' && $lesson->video_url)
      <div class="relative bg-black">
        @if($hasVideoAccess)
          <div class="aspect-video">
            <video
              id="lessonPlayer"
              class="h-full w-full"
              controls
              playsinline
              preload="metadata"
            >
              <source src="{{ $lesson->video_url }}" type="video/mp4">
            </video>
          </div>
        @else
          <div class="aspect-video flex flex-col items-center justify-center gap-2 bg-gray-50 text-center px-6">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-100 text-gray-500">
              <x-heroicon-o-lock-closed class="h-6 w-6" />
            </div>
            <div class="text-sm font-extrabold text-gray-800">Video Streaming tidak tersedia</div>
            <div class="text-xs text-gray-500 leading-relaxed max-w-[360px]">
              Paket Anda belum mendukung fitur ini. Hubungi admin/merchant untuk upgrade paket.
            </div>
          </div>
        @endif
      </div>
    @endif

    {{-- Content --}}
    <div class="p-5 sm:p-6">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <h1 class="text-[18px] sm:text-[20px] font-black tracking-tight text-gray-900">
            {{ $lesson->title }}
          </h1>

          <div class="mt-2 flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-bold text-gray-700">
              <x-heroicon-o-squares-2x2 class="h-4 w-4" />
              {{ $lesson->module->title ?? 'Module' }}
            </span>

            <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700 border border-indigo-100">
              @if($lesson->type === 'video')
                <x-heroicon-o-play-circle class="h-4 w-4" />
              @elseif($lesson->type === 'quiz')
                <x-heroicon-o-question-mark-circle class="h-4 w-4" />
              @else
                <x-heroicon-o-document-text class="h-4 w-4" />
              @endif
              {{ ucfirst($lesson->type) }}
            </span>

            @if($watchRequired)
              <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-extrabold text-amber-700 border border-amber-100">
                <x-heroicon-o-exclamation-triangle class="h-4 w-4" />
                Wajib tonton full
              </span>
            @endif

            @if($quizRequired)
              <span class="inline-flex items-center gap-1 rounded-full bg-orange-50 px-2.5 py-1 text-xs font-extrabold text-orange-700 border border-orange-100">
                <x-heroicon-o-shield-check class="h-4 w-4" />
                Wajib lulus kuis
              </span>
            @endif
          </div>
        </div>
      </div>

      @if(!empty($lesson->content_html))
        <div class="mt-5 border-t border-gray-100 pt-5 prose prose-gray max-w-none">
          {!! $lesson->content_html !!}
        </div>
      @endif

      {{-- Quiz intro (when lesson is quiz) --}}
      @if($lesson->type === 'quiz')
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
          <div class="flex items-start gap-3">
            <div class="mt-0.5 inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-white text-emerald-700 border border-emerald-100">
              <x-heroicon-o-academic-cap class="h-5 w-5" />
            </div>
            <div class="min-w-0">
              <div class="font-extrabold text-emerald-800">Evaluasi Pembelajaran</div>
              <div class="text-sm text-emerald-700 leading-relaxed">
                Silakan kerjakan kuis untuk menyelesaikan materi ini.
              </div>
            </div>
          </div>
        </div>
      @endif

      {{-- Attachment --}}
      @if($hasFile)
        <div class="mt-6">
          <div class="text-sm font-extrabold text-gray-900">Materi Tambahan</div>

          @if($hasDownloadAccess)
            <a
              href="{{ \Illuminate\Support\Facades\Storage::url($lesson->attachment_path) }}"
              target="_blank"
              class="mt-3 flex items-center gap-3 rounded-2xl border border-gray-200 bg-gray-50 p-4 hover:bg-white hover:border-[rgba(var(--theme-rgb),0.35)] transition active:scale-[0.99]"
            >
              <div class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-700 border border-indigo-100">
                <x-heroicon-o-arrow-down-tray class="h-5 w-5" />
              </div>
              <div class="min-w-0 flex-1">
                <div class="text-sm font-extrabold text-gray-900">Download Lampiran</div>
                <div class="text-xs text-gray-500">Klik untuk mengunduh file materi.</div>
              </div>
              <x-heroicon-o-chevron-right class="h-5 w-5 text-gray-400" />
            </a>
          @else
            <div class="mt-3 flex items-center gap-3 rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-4 opacity-90">
              <div class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-gray-100 text-gray-500">
                <x-heroicon-o-lock-closed class="h-5 w-5" />
              </div>
              <div class="min-w-0 flex-1">
                <div class="text-sm font-extrabold text-gray-700">Download terkunci</div>
                <div class="text-xs text-gray-500">Paket Anda tidak mendukung fitur ini.</div>
              </div>
            </div>
          @endif
        </div>
      @endif

      {{-- Text Complete Button --}}
      @if($lesson->type === 'text' && !$isCompleted)
        <div class="mt-6 rounded-2xl border border-gray-200 bg-gray-50 p-4 text-center">
          <div class="text-sm font-semibold text-gray-700">Sudah selesai membaca?</div>
          <button
            id="btnMarkTextComplete"
            class="mt-3 inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-2xl px-5 py-3 text-sm font-extrabold text-white shadow-sm transition active:scale-[0.99] disabled:opacity-60"
            style="background: var(--theme);"
          >
            <x-heroicon-o-check class="h-5 w-5" />
            Tandai Selesai
          </button>
        </div>
      @endif
    </div>

    {{-- Progress Bar (non-quiz) --}}
    @if($lesson->type !== 'quiz')
      <div class="border-t border-gray-100 bg-white px-5 py-4 sm:px-6">
        <div class="flex items-center justify-between text-xs font-extrabold text-gray-700">
          <span>Progress</span>
          <span id="progressPercent">{{ round($watchedPercent) }}%</span>
        </div>

        <div class="mt-2 h-2 w-full rounded-full bg-gray-200 overflow-hidden">
          <div
            id="progressBar"
            class="h-full rounded-full transition-[width] duration-500"
            style="width: {{ $watchedPercent }}%; background: var(--theme);"
          ></div>
        </div>
      </div>
    @endif
  </div>

  {{-- QUIZ SECTION (separate card) --}}
  @if($hasQuizData)
    <div class="mt-4 rounded-3xl border border-gray-200 bg-white p-5 sm:p-6 shadow-sm">
      <div class="flex items-start justify-between gap-3">
        <div>
          <div class="text-sm font-black text-gray-900">{{ $quiz->title ?? 'Kuis' }}</div>
          <div class="mt-1 text-xs text-gray-500 leading-relaxed">
            {{ $quizRequired ? 'Anda wajib lulus kuis ini untuk melanjutkan.' : 'Uji pemahaman Anda (opsional).' }}
          </div>
        </div>

        @if(!$quizRequired)
          <span class="shrink-0 inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-extrabold text-blue-700 border border-blue-100">
            Opsional
          </span>
        @else
          <span class="shrink-0 inline-flex items-center rounded-full bg-orange-50 px-2.5 py-1 text-xs font-extrabold text-orange-700 border border-orange-100">
            Wajib
          </span>
        @endif
      </div>

      <div class="mt-4">
        @if(!$hasQuizAccess)
          <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800 flex items-start gap-3">
            <x-heroicon-o-lock-closed class="h-5 w-5 mt-0.5" />
            <div>Fitur Kuis tidak tersedia di paket Anda.</div>
          </div>
        @elseif($quizDone)
          <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-extrabold text-emerald-800 flex items-start gap-3">
            <x-heroicon-o-check-badge class="h-5 w-5 mt-0.5" />
            <div>Selamat! Anda lulus kuis.</div>
          </div>
        @else
          <a
            href="{{ $quizUrl }}"
            wire:navigate
            class="inline-flex w-full items-center justify-center gap-2 rounded-2xl px-5 py-3 text-sm font-extrabold transition active:scale-[0.99]"
            style="border: 1px solid rgba(var(--theme-rgb),0.35); color: var(--theme); background: rgba(var(--theme-rgb),0.06);"
          >
            <x-heroicon-o-play class="h-5 w-5" />
            Mulai Kerjakan Kuis
          </a>
        @endif
      </div>
    </div>
  @endif

  {{-- DISKUSI / KOMENTAR --}}
  <div class="mt-4">
    @if($hasCommentsAccess)
      <div class="rounded-3xl border border-gray-200 bg-white p-5 sm:p-6 shadow-sm">
        @include('student.app.comments')
      </div>
    @else
      <div class="rounded-3xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-gray-500">
        <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white border border-gray-200 text-gray-500">
          <x-heroicon-o-chat-bubble-left-right class="h-6 w-6" />
        </div>
        <div class="mt-3 text-sm font-extrabold text-gray-700">Fitur Diskusi tidak tersedia</div>
        <div class="mt-1 text-xs text-gray-500">Paket Anda belum mendukung fitur ini.</div>
      </div>
    @endif
  </div>

  {{-- Bottom actions (sticky-ish) --}}
  <div class="mt-5">
    <div class="grid grid-cols-2 gap-3">
      <a
        href="{{ $courseUrl }}"
        wire:navigate
        class="inline-flex items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white px-4 py-3 text-sm font-extrabold text-gray-800 shadow-sm transition hover:bg-gray-50 active:scale-[0.99]"
      >
        <x-heroicon-o-list-bullet class="h-5 w-5" />
        Daftar Materi
      </a>

      @if($nextLesson)
        <a
          href="{{ $canProceed ? $nextUrl : '#' }}"
          wire:navigate
          @if(!$canProceed) aria-disabled="true" @endif
          class="inline-flex items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-extrabold text-white shadow-sm transition active:scale-[0.99]
                 {{ $canProceed ? '' : 'opacity-60' }}"
          style="background: var(--theme);"
          @if(!$canProceed)
            onclick="event.preventDefault(); window.__showToast?.('Selesaikan materi & kuis (jika wajib) untuk lanjut.','warn');"
          @endif
        >
          Materi Selanjutnya
          <x-heroicon-o-chevron-right class="h-5 w-5" />
        </a>
      @else
        <button
          type="button"
          disabled
          class="inline-flex items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-extrabold text-white shadow-sm"
          style="background: #10b981;"
        >
          <x-heroicon-o-sparkles class="h-5 w-5" />
          Kelas Selesai
        </button>
      @endif
    </div>
  </div>
</div>

<script>
(function () {
  const lessonId = @json($lesson->id);
  const progressUrl = @json($progressUrl);
  const durationFallback = @json($durationFallback);
  const isVideo = @json($lesson->type === 'video');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

  const nextUrl = @json($nextUrl);
  const canProceed = @json($canProceed);

  function showToast(msg, type = 'info') {
    const toast = document.getElementById('toast');
    const inner = document.getElementById('toastInner');
    if (!toast || !inner) return;

    inner.textContent = msg;

    // warna toast sederhana
    inner.classList.remove('bg-gray-900', 'bg-amber-600', 'bg-emerald-600');
    if (type === 'warn') inner.classList.add('bg-amber-600');
    else if (type === 'ok') inner.classList.add('bg-emerald-600');
    else inner.classList.add('bg-gray-900');

    toast.style.opacity = '1';
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => { toast.style.opacity = '0'; }, 1700);
  }
  window.__showToast = showToast;

  async function sendProgress(data) {
    try {
      const res = await fetch(progressUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
        },
        body: JSON.stringify(data),
      });
      return await res.json();
    } catch (e) {
      return null;
    }
  }

  function setProgressUI(percent) {
    const pBar = document.getElementById('progressBar');
    const pText = document.getElementById('progressPercent');
    if (pBar) pBar.style.width = Math.max(0, Math.min(100, percent)) + '%';
    if (pText) pText.innerText = Math.round(percent) + '%';
  }

  function softRefresh() {
    // Livewire v3 navigate (tanpa full reload)
    if (window.Livewire?.navigate) return window.Livewire.navigate(window.location.href);

    // fallback paling aman
    window.location.href = window.location.href;
  }

  function init() {
    // cegah double-binding saat wire:navigate
    const key = `__lesson_bound_${lessonId}`;
    if (window[key]) return;
    window[key] = true;

    const btnMarkComplete = document.getElementById('btnMarkTextComplete');
    const videoPlayer = document.getElementById('lessonPlayer');

    if (btnMarkComplete) {
      btnMarkComplete.addEventListener('click', async () => {
        btnMarkComplete.disabled = true;
        btnMarkComplete.classList.add('opacity-70');
        showToast('Menyimpan progress...', 'info');

        const res = await sendProgress({
          watched_seconds: durationFallback,
          duration_seconds: durationFallback,
          last_position_seconds: durationFallback,
        });

        if (res && res.status === 'success') {
          showToast('Progress tersimpan ✅', 'ok');

          // kalau setelah ini sudah boleh lanjut, boleh langsung arahkan (optional)
          // tapi untuk konsistensi state server, kita soft refresh dulu.
          setTimeout(() => softRefresh(), 350);
        } else {
          showToast('Gagal menyimpan. Coba lagi.', 'warn');
          btnMarkComplete.disabled = false;
          btnMarkComplete.classList.remove('opacity-70');
        }
      });
    }

    if (isVideo && videoPlayer) {
      let lastSentAt = 0;
      let maxWatched = 0;

      videoPlayer.addEventListener('timeupdate', async () => {
        const now = Date.now();
        const current = videoPlayer.currentTime || 0;
        if (current > maxWatched) maxWatched = current;

        // kirim tiap 5 detik
        if (now - lastSentAt > 5000) {
          lastSentAt = now;

          const res = await sendProgress({
            watched_seconds: Math.round(maxWatched),
            duration_seconds: Math.round(videoPlayer.duration || durationFallback),
            last_position_seconds: Math.round(current),
          });

          if (res && res.status === 'success' && typeof res.watched_percent !== 'undefined') {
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

        showToast('Video selesai ✅', 'ok');

        // refresh state (unlock next / mark complete) tanpa full reload
        setTimeout(() => softRefresh(), 350);
      });
    }
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
})();
</script>
@endsection
