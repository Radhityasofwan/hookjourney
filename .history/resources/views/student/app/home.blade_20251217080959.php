@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courses = $courses ?? collect();
    $count = $courses->count();
  @endphp

  <!-- SECTION TITLE -->
  <div class="flex items-center justify-between mb-5 px-1">
      <div>
          <h2 class="text-xl font-black text-slate-800 tracking-tight">Kelas Saya</h2>
          <p class="text-xs font-medium text-slate-400 mt-0.5">Lanjutkan pembelajaranmu</p>
      </div>
      <!-- Mini Badge -->
      <div class="px-3 py-1.5 rounded-[12px] bg-slate-100 border border-slate-200 text-xs font-bold text-slate-600">
          {{ $count }} Aktif
      </div>
  </div>

  @if($count === 0)
    <!-- EMPTY STATE -->
    <div class="flex flex-col items-center justify-center py-12 px-6 text-center border-2 border-dashed border-slate-200 rounded-[32px] bg-slate-50/50">
        <div class="w-16 h-16 rounded-[24px] bg-white border border-slate-200 flex items-center justify-center shadow-sm mb-4">
            <x-heroicon-o-inbox class="w-8 h-8 text-slate-300" />
        </div>
        <h3 class="text-base font-bold text-slate-900">Belum ada kelas</h3>
        <p class="text-xs text-slate-500 mt-2 max-w-[200px] leading-relaxed">
            Wah, sepertinya kamu belum terdaftar di kelas manapun saat ini.
        </p>
        <button onclick="window.location.reload()" class="mt-6 px-6 py-3 rounded-[16px] bg-white border border-slate-200 text-xs font-bold text-slate-700 shadow-sm active:scale-95 transition-transform">
            Refresh Data
        </button>
    </div>
  @else
    <!-- COURSE LIST -->
    <div class="flex flex-col gap-4">
      @foreach($courses as $c)
        <a href="/{{ $merchant->slug }}/app/course/{{ $c->id }}" 
           wire:navigate.prefetch
           class="group relative bg-white p-4 rounded-[28px] border border-slate-100 shadow-[0_4px_20px_-10px_rgba(0,0,0,0.05)] active:scale-[0.98] transition-all duration-200">
            
            <div class="flex items-start gap-4">
                <!-- Icon / Thumbnail -->
                <div class="shrink-0 w-[72px] h-[72px] rounded-[20px] bg-gradient-to-br from-slate-50 to-slate-100 border border-slate-200 flex items-center justify-center shadow-inner group-hover:shadow-md transition-shadow">
                    <x-heroicon-s-academic-cap class="w-8 h-8 text-slate-700 opacity-80" />
                </div>

                <!-- Info -->
                <div class="flex-1 min-w-0 pt-1">
                    <h3 class="text-[15px] font-bold text-slate-900 leading-tight line-clamp-2 group-hover:text-[var(--theme)] transition-colors">
                        {{ $c->title }}
                    </h3>
                    
                    @if(!empty($c->subtitle))
                        <p class="text-[12px] text-slate-500 mt-1 line-clamp-1">
                            {{ $c->subtitle }}
                        </p>
                    @endif

                    <!-- Meta Icons Row -->
                    <div class="mt-3 flex items-center gap-3 border-t border-dashed border-slate-100 pt-3">
                         <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-400">
                             <x-heroicon-s-play-circle class="w-3.5 h-3.5" />
                             <span>Materi</span>
                         </div>
                         <div class="w-1 h-1 rounded-full bg-slate-200"></div>
                         <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-400">
                             <x-heroicon-s-clipboard-document-list class="w-3.5 h-3.5" />
                             <span>Quiz</span>
                         </div>
                         
                         <!-- Status Badge (Optional logic) -->
                         <div class="ml-auto px-2 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold text-slate-500">
                             Buka
                         </div>
                    </div>
                </div>
            </div>
        </a>
      @endforeach
    </div>
  @endif
  
  <!-- Spacer for Bottom Nav -->
  <div class="h-24"></div>
@endsection