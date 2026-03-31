@extends('student.app.layout')

@section('title', $course->title ?? 'Course')

@section('content')
@php
    $totalLessons = $totalLessons ?? 0;
    $completedCount = $completedCount ?? 0;

    $percent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;
    $isCourseCompleted = $totalLessons > 0 && ($completedCount === $totalLessons);

    $canDownloadCertificate = (bool)($membership?->hasFeature('certificate') ?? false);

    $hasReviewed = \App\Models\CourseReview::where('user_id', auth()->guard('student')->id())
        ->where('course_id', $course->id)
        ->exists();

    $cover = $course->cover_image_path
        ? \Illuminate\Support\Facades\Storage::url($course->cover_image_path)
        : 'https://ui-avatars.com/api/?name='.urlencode($course->title).'&background=random&color=fff';
    
    // Warna tema dinamis
    $accentColor = $merchant->branding->theme_color ?? '#4f46e5';
@endphp

{{-- Main Container --}}
<div class="space-y-6 pb-24">

  {{-- 1. IMMERSIVE HEADER CARD --}}
  <div class="relative w-full rounded-[36px] overflow-hidden shadow-[0_8px_30px_rgba(0,0,0,0.06)]" wire:transition.opacity>
      
      {{-- [OPTIMASI GPU] Background Blur Statis (Tanpa animasi transform scale yang berat) --}}
      <div class="absolute inset-0 bg-cover bg-center opacity-25 blur-[16px]" 
           style="background-image: url('{{ $cover }}');"></div>
      
      {{-- Overlay Glass --}}
      <div class="absolute inset-0 bg-white/85 backdrop-blur-sm"></div>

      <div class="relative z-10 p-6">
          <div class="flex flex-col items-center text-center">
              {{-- Cover Image --}}
              <div class="relative mb-4">
                  <div class="absolute inset-0 bg-black/10 blur-lg rounded-[24px] translate-y-2"></div>
                  <img src="{{ $cover }}" alt="Cover" class="relative w-24 h-24 rounded-[24px] object-cover border-[3px] border-white shadow-sm" loading="lazy" />
                  
                  {{-- Completion Badge --}}
                  @if($isCourseCompleted)
                    <div class="absolute -right-2 -bottom-2 bg-yellow-400 text-yellow-950 p-1.5 rounded-full border-[3px] border-white shadow-sm animate-bounce-short">
                        <x-heroicon-s-star class="w-5 h-5" />
                    </div>
                  @endif
              </div>

              {{-- Title --}}
              <h1 class="text-[20px] font-black leading-tight text-slate-900 tracking-tight">
                  {{ $course->title }}
              </h1>

              {{-- Meta Pill --}}
              <div class="mt-3 flex items-center justify-center gap-2">
                  <span class="px-3 py-1 rounded-full bg-white/60 border border-slate-200/50 text-[11px] font-bold text-slate-600 backdrop-blur-sm shadow-sm">
                      {{ $course->modules->count() }} Modul
                  </span>
                  <span class="px-3 py-1 rounded-full bg-white/60 border border-slate-200/50 text-[11px] font-bold text-slate-600 backdrop-blur-sm shadow-sm">
                      {{ $totalLessons }} Materi
                  </span>
              </div>
          </div>

          {{-- Progress Section --}}
          <div class="mt-6 bg-white/60 backdrop-blur-sm rounded-[24px] p-4 border border-white/50 shadow-sm">
              <div class="flex justify-between items-end mb-2">
                  <span class="text-[12px] font-bold text-slate-500 uppercase tracking-wider">Progress</span>
                  <span class="text-[14px] font-black text-slate-800">{{ $percent }}%</span>
              </div>
              <div class="h-3 w-full bg-slate-200/70 rounded-full overflow-hidden">
                  <div class="h-full rounded-full transition-all duration-1000 ease-out relative" 
                       style="width: {{ $percent }}%; background: {{ $accentColor }}; box-shadow: 0 0 10px {{ $accentColor }}40;">
                       <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/30 to-transparent w-full h-full animate-[shimmer_2s_infinite]"></div>
                  </div>
              </div>
          </div>

          {{-- Action Buttons --}}
          @if($isCourseCompleted)
            <div class="mt-4 grid grid-cols-2 gap-3" wire:transition.opacity>
                @if($canDownloadCertificate)
                    <a href="{{ route('student.app.certificate', ['merchant' => $merchant->slug, 'course' => $course->id]) }}"
                       class="col-span-2 flex items-center justify-center gap-2 py-3.5 rounded-[20px] bg-slate-900 text-white text-[13px] font-bold shadow-lg shadow-slate-900/20 active:scale-[0.98] transition-all">
                        <x-heroicon-m-academic-cap class="w-5 h-5 text-white/80" />
                        Ambil Sertifikat
                    </a>
                @endif

                @if(!$hasReviewed)
                    <button type="button" data-open-review
                       class="col-span-2 flex items-center justify-center gap-2 py-3.5 rounded-[20px] bg-amber-400 text-amber-950 text-[13px] font-bold shadow-lg shadow-amber-400/20 active:scale-[0.98] transition-all">
                        <x-heroicon-s-star class="w-5 h-5" />
                        Beri Ulasan
                    </button>
                @else
                    <div class="col-span-2 py-3 rounded-[20px] bg-green-50 border border-green-100 text-green-700 text-[12px] font-bold text-center flex items-center justify-center gap-2">
                        <x-heroicon-s-check-circle class="w-5 h-5" />
                        Ulasan Terkirim
                    </div>
                @endif
            </div>
          @endif
      </div>
  </div>

  {{-- 2. LEARNING TIMELINE --}}
  {{-- [OPTIMASI UX] Gunakan opacity biasa agar muncul cepat tanpa jeda stagger yang lama --}}
  <div class="space-y-6" wire:transition.opacity>
    @foreach($course->modules as $module)
      <div class="relative">
        
        {{-- Sticky Module Header --}}
        <div class="sticky top-[88px] z-20 mb-4 pt-2">
            <div class="inline-flex items-center gap-3 px-4 py-2.5 bg-white/95 backdrop-blur-md border border-slate-200/60 rounded-full shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)]">
                <div class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-black text-slate-500">
                    {{ $loop->iteration }}
                </div>
                <h3 class="text-[13px] font-black text-slate-800 truncate max-w-[220px]">
                    {{ $module->title }}
                </h3>
            </div>
        </div>

        <div class="relative pl-4 space-y-0.5">
            {{-- Connector Line --}}
            <div class="absolute left-[27px] top-4 bottom-4 w-0.5 bg-slate-100 rounded-full -z-10"></div>

            @foreach($module->lessons as $lesson)
                @php
                  $p = $progress[$lesson->id] ?? null;
                  $isDone = (bool)($p?->completed_at ?? false);
                  
                  // Deteksi "Next Lesson"
                  // Logika sederhana: jika lesson ini belum selesai, dan lesson sebelumnya selesai (atau ini lesson pertama)
                  $isNext = false;
                  if (!$isDone) {
                      // Cek jika lesson sebelumnya di modul yang sama sudah selesai
                      $prevLessonId = $module->lessons[$loop->index - 1]->id ?? null;
                      if (!$prevLessonId) {
                          // Lesson pertama di modul ini. Cek modul sebelumnya? 
                          // Untuk simplifikasi UI list, kita anggap 'Next' jika belum selesai dan ini urutan yg wajar.
                          // Kita bisa pakai logika sederhana: Lesson pertama yang belum selesai adalah Next.
                          // Namun di blade loop ini agak kompleks tanpa iterator global.
                          // Kita pakai visual style standar saja agar performa render cepat.
                          $isNext = true; // Placeholder logic, bisa diperbaiki di controller jika butuh presisi 'Next' state
                      } else {
                          $isNext = (bool)($progress[$prevLessonId]->completed_at ?? false);
                      }
                  }
                  
                  // Style Icon
                  $iconBg = $isDone ? 'bg-emerald-500 border-emerald-500' : 'bg-white border-slate-200';
                  $iconColor = $isDone ? 'text-white' : 'text-slate-300';
                  
                  // Jika next, beri highlight sedikit
                  if ($isNext && !$isDone) {
                      $iconBg = 'bg-white border-slate-900';
                      $iconColor = 'text-slate-900';
                  }
                @endphp

                {{-- [OPTIMASI SERVER] Gunakan wire:navigate (bukan .hover) untuk mencegah request berlebihan saat scrolling --}}
                <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}"
                   wire:navigate
                   class="group relative flex items-center gap-4 p-3 pr-4 rounded-[24px] transition-all duration-200 active:scale-[0.98] {{ $isNext && !$isDone ? 'bg-white shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] border border-slate-100 z-10' : 'hover:bg-slate-50' }}">
                    
                    {{-- Timeline Node --}}
                    <div class="relative shrink-0 w-[26px] h-[26px] rounded-full border-[2px] flex items-center justify-center shadow-sm z-10 transition-colors duration-200 {{ $iconBg }}">
                        @if($isDone)
                            <x-heroicon-s-check class="w-3.5 h-3.5 {{ $iconColor }}" />
                        @elseif($lesson->type == 'video')
                            <x-heroicon-s-play class="w-3 h-3 {{ $iconColor }} ml-0.5" />
                        @elseif($lesson->type == 'quiz')
                            <div class="w-1.5 h-1.5 rounded-sm bg-current {{ $iconColor }}"></div>
                        @else
                            <div class="w-1.5 h-1.5 rounded-full bg-current {{ $iconColor }}"></div>
                        @endif
                    </div>

                    {{-- Card Content --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-start gap-2">
                            <h4 class="text-[14px] font-bold leading-snug {{ $isDone ? 'text-slate-500' : 'text-slate-900' }} group-hover:text-[var(--theme)] transition-colors line-clamp-2">
                                {{ $lesson->title }}
                            </h4>
                            
                            {{-- Type Icon (Mini) --}}
                            @if($lesson->type == 'video')
                                <x-heroicon-m-video-camera class="w-4 h-4 text-slate-300 shrink-0" />
                            @elseif($lesson->type == 'quiz')
                                <x-heroicon-m-clipboard-document-list class="w-4 h-4 text-slate-300 shrink-0" />
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
      </div>
    @endforeach
  </div>

</div>

{{-- REVIEW MODAL (Glassy Overlay) --}}
@if(!$hasReviewed)
  <div id="reviewModal" class="fixed inset-0 z-[100] hidden items-center justify-center px-4" aria-hidden="true" style="touch-action: none;">
    <div id="reviewBackdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>

    <div id="reviewCard" class="relative w-full max-w-[340px] bg-white rounded-[32px] p-6 shadow-2xl opacity-0 translate-y-8 scale-95 transition-all duration-300 overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-24 bg-gradient-to-b from-amber-50 to-transparent -z-10"></div>

        <button type="button" data-close-review class="absolute right-4 top-4 w-8 h-8 rounded-full bg-white text-slate-400 shadow-sm border border-slate-100 flex items-center justify-center active:scale-90 transition-transform">
            <x-heroicon-s-x-mark class="w-5 h-5" />
        </button>

        <div class="text-center pt-2">
            <div class="w-16 h-16 mx-auto bg-white rounded-2xl shadow-[0_8px_20px_rgba(251,191,36,0.25)] flex items-center justify-center border border-amber-50 mb-4 rotate-3">
                <x-heroicon-s-star class="w-8 h-8 text-amber-400 drop-shadow-sm" />
            </div>
            <h3 class="text-[18px] font-black text-slate-800">Suka materi ini?</h3>
            <p class="text-[13px] text-slate-500 mt-2 leading-relaxed">
                Bantu kami dengan rating & ulasan jujur kamu ya!
            </p>
        </div>

        <form action="{{ route('student.app.course.review', ['merchant' => $merchant->slug, 'course' => $course->id]) }}" method="POST" class="mt-6">
            @csrf
            <div class="flex justify-center gap-1.5 mb-6 flex-row-reverse">
                @for($i=5; $i>=1; $i--)
                <input class="sr-only peer" type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" {{ $i===5 ? 'required' : '' }}>
                <label for="star{{ $i }}" class="cursor-pointer text-slate-200 peer-checked:text-amber-400 hover:text-amber-300 peer-hover:text-amber-300 transition-all duration-200 active:scale-110">
                    <x-heroicon-s-star class="w-10 h-10 drop-shadow-sm" />
                </label>
                @endfor
            </div>

            <textarea name="review" rows="3" required placeholder="Tulis pengalamanmu..." class="w-full rounded-[20px] bg-slate-50 border-transparent focus:border-amber-400 focus:bg-white focus:ring-0 text-sm p-4 placeholder-slate-400 resize-none transition-all"></textarea>

            <button type="submit" class="w-full mt-4 py-3.5 rounded-[20px] bg-slate-900 text-white text-sm font-bold shadow-xl shadow-slate-900/20 active:scale-[0.98] transition-all">
                Kirim Ulasan
            </button>
        </form>
    </div>
  </div>
@endif

<script>
(function () {
  // CSS Injection
  const style = document.createElement('style');
  style.innerHTML = `input[type="radio"]:checked ~ label { color: #fbbf24; filter: drop-shadow(0 0 2px rgba(251, 191, 36, 0.5)); }`;
  document.head.appendChild(style);

  // Modal Logic
  const toggleModal = (show) => {
    const m = document.getElementById('reviewModal'), b = document.getElementById('reviewBackdrop'), c = document.getElementById('reviewCard');
    if (!m) return;
    
    if (show) {
      m.classList.remove('hidden'); m.classList.add('flex');
      requestAnimationFrame(() => {
        b.classList.remove('opacity-0'); b.classList.add('opacity-100');
        c.classList.remove('opacity-0', 'translate-y-8', 'scale-95');
        c.classList.add('opacity-100', 'translate-y-0', 'scale-100');
      });
    } else {
      b.classList.remove('opacity-100'); b.classList.add('opacity-0');
      c.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
      c.classList.add('opacity-0', 'translate-y-8', 'scale-95');
      setTimeout(() => { m.classList.add('hidden'); m.classList.remove('flex'); }, 300);
    }
  };

  const init = () => {
    document.querySelectorAll('[data-open-review]').forEach(e => e.onclick = (ev) => { ev.preventDefault(); toggleModal(true); });
    document.querySelectorAll('[data-close-review]').forEach(e => e.onclick = (ev) => { ev.preventDefault(); toggleModal(false); });
    const bd = document.getElementById('reviewBackdrop'); if(bd) bd.onclick = () => toggleModal(false);
    
    // Auto trigger check
    if(@json($isCourseCompleted) && !@json($hasReviewed)) setTimeout(() => toggleModal(true), 1200);
  };

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', init);
})();
</script>
@endsection