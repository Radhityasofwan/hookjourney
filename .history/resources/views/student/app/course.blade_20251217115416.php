@extends('student.app.layout')

@section('title', $course->title ?? 'Course')

@section('content')
@php
    $totalLessons = $totalLessons ?? 0;
    $completedCount = $completedCount ?? 0;

    $percent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;
    $isCourseCompleted = $totalLessons > 0 && ($completedCount === $totalLessons);

    // Hak akses fitur
    $canDownloadCertificate = (bool)($membership?->hasFeature('certificate') ?? false);

    // Review status check
    $hasReviewed = \App\Models\CourseReview::where('user_id', auth()->guard('student')->id())
        ->where('course_id', $course->id)
        ->exists();

    $cover = $course->cover_image_path
        ? \Illuminate\Support\Facades\Storage::url($course->cover_image_path)
        : 'https://ui-avatars.com/api/?name='.urlencode($course->title).'&background=random&color=fff';
@endphp

{{-- Wrapper --}}
<div class="space-y-5 pb-8">

  {{-- 1. HEADER CARD --}}
  <div class="relative bg-white p-5 rounded-[32px] shadow-[0_4px_20px_-12px_rgba(0,0,0,0.08)] border border-slate-100 overflow-hidden" wire:transition.fade>
      {{-- Background Decoration --}}
      <div class="absolute -right-6 -top-6 w-32 h-32 bg-[var(--theme)]/5 rounded-full blur-2xl"></div>

      <div class="relative z-10">
          <div class="flex gap-4 items-start">
              {{-- Cover Image --}}
              <div class="shrink-0">
                  <img src="{{ $cover }}" alt="Cover" class="w-[88px] h-[88px] rounded-[24px] object-cover shadow-sm border border-slate-100" />
              </div>

              {{-- Title & Meta --}}
              <div class="min-w-0 flex-1 py-1">
                  <h1 class="text-[18px] font-black leading-tight text-slate-900 line-clamp-2">
                      {{ $course->title }}
                  </h1>
                  
                  <div class="mt-2 flex flex-wrap items-center gap-2">
                      <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-50 border border-slate-100 text-[11px] font-bold text-slate-500">
                          <x-heroicon-s-rectangle-stack class="w-3.5 h-3.5 text-slate-400" />
                          {{ $course->modules->count() }} Modul
                      </div>
                      <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-50 border border-slate-100 text-[11px] font-bold text-slate-500">
                          <x-heroicon-s-play-circle class="w-3.5 h-3.5 text-slate-400" />
                          {{ $totalLessons }} Materi
                      </div>
                  </div>
              </div>
          </div>

          {{-- Progress Bar --}}
          <div class="mt-5">
              <div class="flex items-end justify-between mb-2">
                  <span class="text-[12px] font-bold text-slate-400">Progress Belajar</span>
                  <div class="flex items-center gap-1.5 text-[14px] font-black text-slate-800">
                      <span>{{ $percent }}%</span>
                      <span class="text-[11px] font-medium text-slate-400">({{ $completedCount }}/{{ $totalLessons }})</span>
                  </div>
              </div>
              <div class="h-2.5 w-full bg-slate-100 rounded-full overflow-hidden border border-slate-50">
                  <div class="h-full rounded-full transition-all duration-1000 ease-out relative overflow-hidden" 
                       style="width: {{ $percent }}%; background: var(--theme);">
                       <div class="absolute inset-0 bg-white/20 w-full h-full animate-[shimmer_2s_infinite]"></div>
                  </div>
              </div>
          </div>

          {{-- Action Buttons (Review / Cert) --}}
          @if($isCourseCompleted)
            <div class="mt-5 pt-4 border-t border-dashed border-slate-100 grid grid-cols-1 gap-3" wire:transition.slide.up>
                @if($canDownloadCertificate)
                    <a href="{{ route('student.app.certificate', ['merchant' => $merchant->slug, 'course' => $course->id]) }}"
                       class="flex items-center justify-center gap-2 w-full py-3 rounded-[18px] bg-emerald-600 text-white text-[13px] font-bold shadow-lg shadow-emerald-600/20 active:scale-[0.98] transition-all">
                        <x-heroicon-s-arrow-down-tray class="w-4 h-4" />
                        Download Sertifikat
                    </a>
                @endif

                @if(!$hasReviewed)
                    <button type="button" data-open-review
                       class="flex items-center justify-center gap-2 w-full py-3 rounded-[18px] bg-amber-400 text-amber-950 text-[13px] font-bold shadow-lg shadow-amber-400/20 active:scale-[0.98] transition-all">
                        <x-heroicon-s-star class="w-4 h-4" />
                        Beri Ulasan
                    </button>
                @else
                    <div class="w-full py-2.5 rounded-[18px] bg-amber-50 border border-amber-100 text-amber-700 text-[12px] font-bold text-center flex items-center justify-center gap-2">
                        <x-heroicon-s-check-badge class="w-4 h-4" />
                        Ulasan terkirim
                    </div>
                @endif
            </div>
          @endif
      </div>
  </div>

  {{-- 2. MODULE & LESSON LIST --}}
  <div class="space-y-4" wire:transition.stagger.50ms>
    @foreach($course->modules as $module)
      <div class="bg-white rounded-[28px] shadow-[0_4px_20px_-12px_rgba(0,0,0,0.05)] border border-slate-100 overflow-hidden">
        
        {{-- Module Header --}}
        <div class="px-5 py-4 bg-slate-50/50 border-b border-slate-100 flex items-center justify-between">
          <h3 class="text-[14px] font-black text-slate-800 truncate pr-4">{{ $module->title }}</h3>
          <span class="shrink-0 text-[11px] font-bold text-slate-400 bg-white px-2 py-1 rounded-full border border-slate-100 shadow-sm">
            {{ $module->lessons->count() }} Materi
          </span>
        </div>

        {{-- Lessons --}}
        <div class="divide-y divide-slate-50">
          @foreach($module->lessons as $lesson)
            @php
              $p = $progress[$lesson->id] ?? null;
              $isDone = (bool)($p?->completed_at ?? false);
              
              // Icon Selection based on Type
              $icon = match($lesson->type) {
                  'video' => 'play-circle',
                  'quiz' => 'clipboard-document-list',
                  default => 'document-text'
              };
            @endphp

            {{-- USE WIRE:NAVIGATE.HOVER FOR INSTANT LOAD --}}
            <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}"
               wire:navigate.hover
               class="flex items-center gap-4 px-5 py-3.5 hover:bg-slate-50 transition-colors active:bg-slate-100 group relative">
                
                {{-- Status Indicator Line --}}
                @if($isDone)
                    <div class="absolute left-0 top-0 bottom-0 w-1 bg-emerald-500 rounded-r-full"></div>
                @endif

                {{-- Icon --}}
                <div class="shrink-0 w-10 h-10 rounded-[14px] flex items-center justify-center transition-colors {{ $isDone ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400 group-hover:bg-slate-200' }}">
                    @if($isDone)
                        <x-heroicon-s-check-circle class="w-5 h-5" />
                    @else
                        {{-- Dynamic Icon Component --}}
                        @if($lesson->type == 'video') <x-heroicon-s-play-circle class="w-5 h-5"/>
                        @elseif($lesson->type == 'quiz') <x-heroicon-s-clipboard-document-list class="w-5 h-5"/>
                        @else <x-heroicon-s-document-text class="w-5 h-5"/>
                        @endif
                    @endif
                </div>

                {{-- Text Info --}}
                <div class="min-w-0 flex-1 py-0.5">
                  <div class="text-[13px] font-bold text-slate-900 group-hover:text-[var(--theme)] transition-colors truncate">
                      {{ $lesson->title }}
                  </div>
                  <div class="flex items-center gap-2 mt-0.5">
                      <span class="text-[11px] font-medium text-slate-400">{{ ucfirst($lesson->type) }}</span>
                      
                      @if($isDone)
                        <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded">Selesai</span>
                      @endif
                  </div>
                </div>

                {{-- Chevron --}}
                <x-heroicon-s-chevron-right class="w-4 h-4 text-slate-300 group-hover:text-slate-500" />
            </a>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>

</div>

{{-- REVIEW MODAL (Modern Glassmorphism) --}}
@if(!$hasReviewed)
  <div id="reviewModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" aria-hidden="true">
    {{-- Backdrop with Blur --}}
    <div id="reviewBackdrop" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>

    {{-- Modal Card --}}
    <div id="reviewCard" class="relative w-full max-w-[360px] bg-white rounded-[32px] shadow-2xl p-6 opacity-0 translate-y-4 scale-95 transition-all duration-300">
        
        {{-- Close Button --}}
        <button type="button" data-close-review class="absolute right-4 top-4 w-8 h-8 rounded-full bg-slate-50 text-slate-400 hover:bg-slate-100 hover:text-slate-600 flex items-center justify-center transition-colors">
            <x-heroicon-s-x-mark class="w-5 h-5" />
        </button>

        {{-- Header --}}
        <div class="text-center">
            <div class="w-16 h-16 rounded-[24px] bg-amber-50 text-amber-500 flex items-center justify-center mx-auto mb-4 shadow-sm rotate-3">
                <x-heroicon-s-star class="w-8 h-8" />
            </div>
            <h2 class="text-[18px] font-black text-slate-900">Suka materi ini?</h2>
            <p class="text-[13px] text-slate-500 mt-2 px-4 leading-relaxed">
                Beri rating bintang dan ulasan singkat untuk membantu kami berkembang.
            </p>
        </div>

        <form action="{{ route('student.app.course.review', ['merchant' => $merchant->slug, 'course' => $course->id]) }}" method="POST" class="mt-6">
            @csrf

            {{-- Star Rating Input --}}
            <div class="flex items-center justify-center gap-2 flex-row-reverse mb-6">
                @for($i=5; $i>=1; $i--)
                <input class="sr-only peer" type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" {{ $i===5 ? 'required' : '' }}>
                <label for="star{{ $i }}" class="cursor-pointer text-slate-200 peer-checked:text-amber-400 hover:text-amber-300 peer-hover:text-amber-300 transition-colors duration-200 transform active:scale-90">
                    <x-heroicon-s-star class="w-9 h-9" />
                </label>
                @endfor
            </div>

            {{-- Text Area --}}
            <div class="relative">
                <textarea name="review" rows="3" required placeholder="Tulis pengalaman belajarmu..." 
                    class="w-full rounded-[20px] bg-slate-50 border-0 focus:ring-2 focus:ring-[var(--theme)] text-sm px-4 py-3 placeholder-slate-400 resize-none"></textarea>
            </div>

            {{-- Submit --}}
            <button type="submit" class="w-full mt-4 py-3.5 rounded-[20px] bg-[var(--theme)] text-white text-sm font-bold shadow-lg shadow-indigo-500/20 active:scale-[0.98] transition-all">
                Kirim Ulasan
            </button>
        </form>
    </div>
  </div>
@endif

{{-- JS LOGIC (Tetap Vanilla untuk performa & kompatibilitas Livewire) --}}
<script>
(function () {
  // Animasi CSS untuk Star Rating sibling selector
  const style = document.createElement('style');
  style.innerHTML = `
    input[type="radio"]:checked ~ label { color: #fbbf24; }
  `;
  document.head.appendChild(style);

  function openReviewModal() {
    const modal = document.getElementById('reviewModal');
    const backdrop = document.getElementById('reviewBackdrop');
    const card = document.getElementById('reviewCard');
    if (!modal) return;

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    requestAnimationFrame(() => {
      backdrop.classList.remove('opacity-0');
      backdrop.classList.add('opacity-100');
      card.classList.remove('opacity-0', 'translate-y-4', 'scale-95');
      card.classList.add('opacity-100', 'translate-y-0', 'scale-100');
    });
  }

  function closeReviewModal() {
    const modal = document.getElementById('reviewModal');
    const backdrop = document.getElementById('reviewBackdrop');
    const card = document.getElementById('reviewCard');
    if (!modal) return;

    backdrop.classList.remove('opacity-100');
    backdrop.classList.add('opacity-0');
    card.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
    card.classList.add('opacity-0', 'translate-y-4', 'scale-95');

    setTimeout(() => {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }, 300);
  }

  function bindHandlers() {
    document.querySelectorAll('[data-open-review]').forEach(el => el.onclick = (e) => { e.preventDefault(); openReviewModal(); });
    document.querySelectorAll('[data-close-review]').forEach(el => el.onclick = (e) => { e.preventDefault(); closeReviewModal(); });
    const backdrop = document.getElementById('reviewBackdrop');
    if(backdrop) backdrop.onclick = closeReviewModal;
  }

  // Auto trigger
  function checkAutoTrigger() {
    if(@json($isCourseCompleted) && !@json($hasReviewed)) {
        setTimeout(openReviewModal, 1500); // Delay sedikit biar user lihat progress bar penuh dulu
    }
  }

  document.addEventListener('DOMContentLoaded', () => { bindHandlers(); checkAutoTrigger(); });
  document.addEventListener('livewire:navigated', () => { bindHandlers(); checkAutoTrigger(); });
})();
</script>

<div class="h-24"></div> {{-- Spacer Bottom Nav --}}
@endsection