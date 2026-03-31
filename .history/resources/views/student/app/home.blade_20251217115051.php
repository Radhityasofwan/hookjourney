@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courses = $courses ?? collect();
    $count = $courses->count();
  @endphp

  <!-- Section Title -->
  <div class="flex items-end justify-between px-1 mb-5" wire:transition.fade>
      <div>
          <h2 class="text-[22px] font-black text-slate-800 tracking-tight leading-none">Kelas Saya</h2>
          <p class="text-[13px] font-medium text-slate-400 mt-1.5">Lanjutkan progress belajarmu</p>
      </div>
  </div>

  @if($count === 0)
    <div class="flex flex-col items-center justify-center py-16 px-6 text-center rounded-[40px] bg-white/60 border border-dashed border-slate-200/60 backdrop-blur-sm" wire:transition.scale.origin.center>
        <div class="w-20 h-20 rounded-[28px] bg-white border border-slate-100 flex items-center justify-center mb-5 shadow-[0_10px_30px_-10px_rgba(0,0,0,0.05)] rotate-3">
            <x-heroicon-s-book-open class="w-9 h-9 text-slate-300" />
        </div>
        <h3 class="text-lg font-bold text-slate-900">Belum ada kelas</h3>
        <p class="text-sm text-slate-500 mt-2 max-w-[220px] leading-relaxed">
            Paket kamu belum memiliki akses ke kelas manapun saat ini.
        </p>
    </div>
  @else
    <div class="grid grid-cols-1 gap-4 pb-8" wire:transition.stagger.50ms>
      @foreach($courses as $c)
        @php
            $totalModules = $c->modules_count ?? 0;
            // Mock color based on ID for variety
            $colors = ['from-blue-50 to-blue-100', 'from-violet-50 to-violet-100', 'from-emerald-50 to-emerald-100', 'from-amber-50 to-amber-100'];
            $bgGradient = $colors[$c->id % count($colors)];
            $iconColor = ['text-blue-600', 'text-violet-600', 'text-emerald-600', 'text-amber-600'][$c->id % count($colors)];
        @endphp

        <a href="/{{ $merchant->slug }}/app/course/{{ $c->id }}" 
           wire:navigate.hover
           class="group relative bg-white p-5 rounded-[32px] shadow-[0_4px_20px_-12px_rgba(0,0,0,0.08)] border border-slate-100 active:scale-[0.97] transition-all duration-300 hover:shadow-lg">
            
            <div class="flex items-start gap-5">
                <!-- Icon with Dynamic Gradient -->
                <div class="shrink-0 w-[72px] h-[72px] rounded-[24px] bg-gradient-to-br {{ $bgGradient }} border border-white/50 flex items-center justify-center shadow-inner group-hover:scale-105 transition-transform duration-300">
                    <x-heroicon-s-academic-cap class="w-8 h-8 {{ $iconColor }}" />
                </div>

                <div class="flex-1 min-w-0 py-1.5">
                    <h3 class="text-[17px] font-bold text-slate-900 leading-snug line-clamp-2 group-hover:text-[var(--theme)] transition-colors">
                        {{ $c->title }}
                    </h3>
                    
                    @if(!empty($c->subtitle))
                        <p class="text-[13px] text-slate-500 mt-1 line-clamp-1 font-medium">
                            {{ $c->subtitle }}
                        </p>
                    @endif
                </div>
            </div>

            <!-- Meta Footer -->
            <div class="mt-5 pt-4 border-t border-dashed border-slate-100 flex items-center justify-between">
                 <div class="flex items-center gap-4">
                     <div class="flex items-center gap-1.5 text-[12px] font-bold text-slate-400 bg-slate-50 px-2.5 py-1 rounded-full">
                         <x-heroicon-s-list-bullet class="w-3.5 h-3.5 text-slate-400" />
                         <span>{{ $totalModules }} Modul</span>
                     </div>
                     <div class="flex items-center gap-1.5 text-[12px] font-bold text-slate-400 bg-slate-50 px-2.5 py-1 rounded-full">
                         <x-heroicon-s-star class="w-3.5 h-3.5 text-amber-400" />
                         <span>Level {{ $c->level ?? 'Umum' }}</span>
                     </div>
                 </div>

                 <div class="w-9 h-9 rounded-full bg-slate-900 text-white flex items-center justify-center shadow-lg shadow-slate-900/20 group-hover:scale-110 group-active:translate-x-1 transition-all">
                     <x-heroicon-s-arrow-right class="w-4 h-4" />
                 </div>
            </div>
        </a>
      @endforeach
    </div>
  @endif
  
  <div class="h-24"></div>
@endsection