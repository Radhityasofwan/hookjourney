@extends('student.app.layout')

@section('title', $course->title ?? 'Course')

@section('content')
@php
    $totalLessons = $totalLessons ?? 0;
    $completedCount = $completedCount ?? 0;

    $percent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;

    $isCourseCompleted = $totalLessons > 0 && ($completedCount === $totalLessons);

    // hak akses sertifikat
    $canDownloadCertificate = (bool)($membership?->hasFeature('certificate') ?? false);

    // review status
    $hasReviewed = \App\Models\CourseReview::where('user_id', auth()->guard('student')->id())
        ->where('course_id', $course->id)
        ->exists();

    $cover = $course->cover_image_path
        ? \Illuminate\Support\Facades\Storage::url($course->cover_image_path)
        : 'https://ui-avatars.com/api/?name='.urlencode($course->title).'&background=random';
@endphp

{{-- Wrapper (mobile-first, padat) --}}
<div class="max-w-[900px] mx-auto space-y-3">

  {{-- Header card --}}
  <div class="card p-0 overflow-hidden">
    <div class="p-3 sm:p-4 flex gap-3 items-start">
      <div class="shrink-0">
        <img
          src="{{ $cover }}"
          alt="Cover"
          class="w-[84px] h-[84px] sm:w-[96px] sm:h-[96px] rounded-[18px] object-cover border border-gray-200"
        />
      </div>

      <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <h1 class="text-[16px] sm:text-[18px] font-black leading-tight truncate">
              {{ $course->title }}
            </h1>
            <div class="mt-1 text-[12px] text-gray-500 flex flex-wrap items-center gap-x-2 gap-y-1">
              <span class="inline-flex items-center gap-1">
                <x-heroicon-o-rectangle-stack class="w-4 h-4" />
                {{ $course->modules->count() }} Modul
              </span>
              <span class="text-gray-300">•</span>
              <span class="inline-flex items-center gap-1">
                <x-heroicon-o-play-circle class="w-4 h-4" />
                {{ $totalLessons }} Materi
              </span>
            </div>
          </div>

          {{-- Badge progress (compact) --}}
          <div class="shrink-0">
            <div class="inline-flex items-center gap-1 px-3 py-2 rounded-[14px] border border-gray-200 bg-gray-50 text-[12px] font-extrabold text-gray-900">
              <x-heroicon-o-chart-bar class="w-4 h-4" />
              {{ $percent }}%
            </div>
          </div>
        </div>

        {{-- Progress bar --}}
        <div class="mt-3">
          <div class="flex items-center justify-between text-[12px] font-extrabold">
            <span class="text-gray-700">Progress Belajar</span>
            <span class="text-gray-500">{{ $completedCount }}/{{ $totalLessons }}</span>
          </div>

          <div class="mt-2 h-2 rounded-full bg-gray-200 overflow-hidden">
            <div
              class="h-full rounded-full transition-[width] duration-500 ease-out"
              style="width: {{ $percent }}%; background: {{ $merchant->branding->theme_color ?? '#111827' }};"
            ></div>
          </div>
        </div>

        {{-- CTA row (padat, app-like) --}}
        <div class="mt-3 flex gap-2">
          @if($isCourseCompleted && $canDownloadCertificate)
            <a
              href="{{ route('student.app.certificate', ['merchant' => $merchant->slug, 'course' => $course->id]) }}"
              class="btn btn-primary w-full flex items-center justify-center gap-2"
              style="background:#166534;"
            >
              <x-heroicon-o-arrow-down-tray class="w-5 h-5" />
              Download Sertifikat
            </a>
          @endif

          @if($isCourseCompleted && !$hasReviewed)
            <button
              type="button"
              data-open-review
              class="btn w-full flex items-center justify-center gap-2"
              style="border:0;background:#fbbf24;color:#111827;"
            >
              <x-heroicon-o-star class="w-5 h-5" />
              Beri Ulasan
            </button>
          @elseif($hasReviewed)
            <div class="w-full rounded-[14px] border border-yellow-300 bg-yellow-50 px-3 py-2 text-[13px] font-extrabold text-yellow-800 text-center flex items-center justify-center gap-2">
              <x-heroicon-o-check-badge class="w-5 h-5" />
              Terima kasih atas ulasan Anda!
            </div>
          @endif
        </div>
      </div>
    </div>

    {{-- Optional: “next action” strip (biar terisi, minim empty space) --}}
    <div class="px-3 sm:px-4 pb-3 sm:pb-4">
      <div class="rounded-[16px] border border-gray-200 bg-gray-50 p-3 flex items-start gap-3">
        <div class="shrink-0 w-[36px] h-[36px] rounded-[14px] border border-gray-200 bg-white flex items-center justify-center">
          <x-heroicon-o-bolt class="w-5 h-5 text-gray-900" />
        </div>
        <div class="min-w-0">
          <div class="text-[13px] font-black text-gray-900 leading-tight">
            @if($isCourseCompleted)
              Kelas selesai — lanjut unduh sertifikat atau beri ulasan.
            @else
              Lanjutkan belajar untuk menyelesaikan kelas.
            @endif
          </div>
          <div class="mt-1 text-[12px] text-gray-500 leading-snug">
            Tap materi di bawah untuk membuka tanpa reload.
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Module list --}}
  <div class="space-y-3">
    @foreach($course->modules as $module)
      <div class="card p-0 overflow-hidden">
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between gap-3">
          <div class="min-w-0">
            <div class="text-[13px] font-black text-gray-900 truncate">
              {{ $module->title }}
            </div>
          </div>

          <div class="shrink-0 text-[12px] font-extrabold text-gray-500 inline-flex items-center gap-1">
            <x-heroicon-o-list-bullet class="w-4 h-4" />
            {{ $module->lessons->count() }}
          </div>
        </div>

        <div class="divide-y divide-gray-100">
          @foreach($module->lessons as $lesson)
            @php
              $p = $progress[$lesson->id] ?? null;
              $isDone = (bool)($p?->completed_at ?? false);

              $typeLabel = ucfirst($lesson->type);
            @endphp

            <a
              href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}"
              wire:navigate.prefetch
              class="block no-underline text-inherit"
            >
              <div
                class="px-4 py-3 flex items-center gap-3 transition duration-150"
                style="{{ $isDone ? 'background:#f0fdf4;' : 'background:#fff;' }}"
              >
                {{-- Left icon --}}
                <div class="shrink-0 w-[36px] h-[36px] rounded-[14px] border border-gray-200 bg-white flex items-center justify-center">
                  @if($isDone)
                    <x-heroicon-s-check-circle class="w-6 h-6" style="color:#166534;" />
                  @else
                    <x-heroicon-o-play-circle class="w-6 h-6 text-gray-400" />
                  @endif
                </div>

                {{-- Title --}}
                <div class="min-w-0 flex-1">
                  <div class="text-[13px] font-black text-gray-900 truncate">
                    {{ $lesson->title }}
                  </div>
                  <div class="mt-0.5 text-[12px] text-gray-500 inline-flex items-center gap-2">
                    <span class="inline-flex items-center gap-1">
                      <x-heroicon-o-tag class="w-4 h-4" />
                      {{ $typeLabel }}
                    </span>

                    @if($isDone)
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border border-green-200 bg-green-50 text-[11px] font-extrabold" style="color:#166534;">
                        <x-heroicon-o-check-badge class="w-4 h-4" />
                        Selesai
                      </span>
                    @else
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border border-gray-200 bg-gray-50 text-[11px] font-extrabold text-gray-600">
                        <x-heroicon-o-clock class="w-4 h-4" />
                        Belum
                      </span>
                    @endif
                  </div>
                </div>

                {{-- Chevron --}}
                <div class="shrink-0">
                  <x-heroicon-o-chevron-right class="w-5 h-5 text-gray-300" />
                </div>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</div>

{{-- Review Modal --}}
@if(!$hasReviewed)
  <div
    id="reviewModal"
    class="fixed inset-0 z-[100] hidden items-center justify-center p-4"
    aria-hidden="true"
  >
    {{-- Backdrop --}}
    <div id="reviewBackdrop" class="absolute inset-0 bg-black/50 opacity-0 transition-opacity duration-200"></div>

    {{-- Modal Card --}}
    <div
      id="reviewCard"
      class="relative w-full max-w-[420px] rounded-[18px] border border-gray-200 bg-white shadow-2xl opacity-0 translate-y-2 transition-all duration-200"
    >
      <div class="p-4">
        <button
          type="button"
          data-close-review
          class="absolute right-3 top-3 w-9 h-9 rounded-[14px] border border-gray-200 bg-gray-50 flex items-center justify-center"
          aria-label="Tutup"
        >
          <x-heroicon-o-x-mark class="w-5 h-5 text-gray-700" />
        </button>

        <div class="flex items-center gap-3">
          <div class="w-[42px] h-[42px] rounded-[16px] border border-gray-200 bg-gray-50 flex items-center justify-center">
            <x-heroicon-o-sparkles class="w-6 h-6 text-gray-900" />
          </div>
          <div class="min-w-0">
            <div class="text-[16px] font-black text-gray-900 leading-tight">Selamat!</div>
            <div class="text-[12px] text-gray-500 leading-snug">Kamu sudah menyelesaikan kelas ini.</div>
          </div>
        </div>

        <div class="mt-3 text-[13px] text-gray-600 leading-relaxed">
          Bagaimana pengalaman belajar kamu? Beri rating dan ulasan singkat ya.
        </div>

        <form
          class="mt-4"
          action="{{ route('student.app.course.review', ['merchant' => $merchant->slug, 'course' => $course->id]) }}"
          method="POST"
        >
          @csrf

          {{-- Rating --}}
          <div class="flex items-center justify-center gap-2 flex-row-reverse">
            @for($i=5; $i>=1; $i--)
              <input class="sr-only" type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" {{ $i===5 ? 'required' : '' }}>
              <label
                for="star{{ $i }}"
                class="cursor-pointer"
                style="transition: transform .12s ease;"
                aria-label="Bintang {{ $i }}"
              >
                <x-heroicon-s-star class="w-10 h-10 text-gray-300 hover:text-yellow-400" />
              </label>
            @endfor
          </div>

          {{-- CSS rating (simple & compatible) --}}
          <style>
            /* highlight selected star and all previous */
            #reviewModal input[type="radio"]:checked ~ label svg { color: #fbbf24 !important; }
            #reviewModal label:hover svg { color: #fbbf24 !important; }
            #reviewModal label:active { transform: scale(.98); }
          </style>

          {{-- Review text --}}
          <div class="mt-4">
            <textarea
              name="review"
              rows="3"
              required
              placeholder="Tulis pendapat jujur kamu..."
              class="w-full rounded-[14px] border border-gray-200 bg-white px-3 py-3 text-[13px] outline-none focus:border-gray-400"
            ></textarea>
          </div>

          <div class="mt-3">
            <button
              type="submit"
              class="btn btn-primary w-full flex items-center justify-center gap-2"
              style="background:{{ $merchant->branding->theme_color ?? '#111827' }};"
            >
              <x-heroicon-o-paper-airplane class="w-5 h-5" />
              Kirim Ulasan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endif

{{-- JS: modal open/close + auto trigger (compatible with wire:navigate) --}}
<script>
(function () {
  function openReviewModal() {
    const modal = document.getElementById('reviewModal');
    const backdrop = document.getElementById('reviewBackdrop');
    const card = document.getElementById('reviewCard');
    if (!modal || !backdrop || !card) return;

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    requestAnimationFrame(() => {
      backdrop.classList.remove('opacity-0');
      backdrop.classList.add('opacity-100');
      card.classList.remove('opacity-0', 'translate-y-2');
      card.classList.add('opacity-100', 'translate-y-0');
    });
  }

  function closeReviewModal() {
    const modal = document.getElementById('reviewModal');
    const backdrop = document.getElementById('reviewBackdrop');
    const card = document.getElementById('reviewCard');
    if (!modal || !backdrop || !card) return;

    backdrop.classList.remove('opacity-100');
    backdrop.classList.add('opacity-0');
    card.classList.remove('opacity-100', 'translate-y-0');
    card.classList.add('opacity-0', 'translate-y-2');

    setTimeout(() => {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }, 220);
  }

  function bindReviewHandlers() {
    document.querySelectorAll('[data-open-review]').forEach(el => {
      el.onclick = (e) => { e.preventDefault(); openReviewModal(); };
    });
    document.querySelectorAll('[data-close-review]').forEach(el => {
      el.onclick = (e) => { e.preventDefault(); closeReviewModal(); };
    });

    const backdrop = document.getElementById('reviewBackdrop');
    if (backdrop) backdrop.onclick = closeReviewModal;

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeReviewModal();
    });
  }

  // Auto trigger after completion (with delay) if not reviewed
  function autoTriggerReview() {
    const isCompleted = @json($isCourseCompleted);
    const reviewed = @json($hasReviewed);

    if (isCompleted && !reviewed) {
      setTimeout(() => openReviewModal(), 900);
    }
  }

  // initial
  document.addEventListener('DOMContentLoaded', () => {
    bindReviewHandlers();
    autoTriggerReview();
  });

  // when using wire:navigate, re-bind after navigation
  document.addEventListener('livewire:navigated', () => {
    bindReviewHandlers();
    autoTriggerReview();
  });
})();
</script>
@endsection
