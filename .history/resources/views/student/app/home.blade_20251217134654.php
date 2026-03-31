@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courses = $courses ?? collect();
    $count = $courses->count();
    
    // [OPTIMASI SERVER] Definisi array statis di luar loop untuk hemat memori
    $gradients = [
        'from-blue-50 to-blue-100', 
        'from-violet-50 to-violet-100', 
        'from-emerald-50 to-emerald-100', 
        'from-amber-50 to-amber-100'
    ];
    $icons = [
        'text-blue-600', 
        'text-violet-600', 
        'text-emerald-600', 
        'text-amber-600'
    ];
  @endphp

  <!-- Section Title -->
  <div class="flex items-end justify-between px-1 mb-5" wire:transition.opacity>
      <div>
          <h2 class="text-[22px] font-black text-slate-900 tracking-tight leading-none">Kelas Saya</h2>
          <p class="text-[13px] font-medium text-slate-400 mt-1.5">Lanjutkan progress belajarmu</p>
      </div>
  </div>

  @if($count === 0)
    {{-- Empty State: Menggunakan BG Solid/Transparan ringan agar GPU Laptop tidak berat me-render blur berlebihan --}}
    <div class="flex flex-col items-center justify-center py-16 px-6 text-center rounded-[40px] bg-white border border-dashed border-slate-200" wire:transition.opacity>
        <div class="w-20 h-20 rounded-[28px] bg-slate-50 border border-slate-100 flex items-center justify-center mb-5 shadow-sm rotate-3">
            <x-heroicon-s-book-open class="w-9 h-9 text-slate-300" />
        </div>
        <h3 class="text-lg font-bold text-slate-900">Belum ada kelas</h3>
        <p class="text-sm text-slate-500 mt-2 max-w-[220px] leading-relaxed">
            Paket kamu belum memiliki akses ke kelas manapun saat ini.
        </p>
    </div>
  @else
    {{-- Grid List: Menggunakan transition opacity biasa agar muncul instan (snappy feel) --}}
    <div class="grid grid-cols-1 gap-4 pb-8" wire:transition.opacity>
      @foreach($courses as $index => $c)
        @php
            // Pastikan controller menggunakan withCount('modules') agar tidak N+1 Query
            $totalModules = $c->modules_count ?? 0;
            
            // Rotasi warna berdasarkan index loop
            $colorIdx = $index % 4;
            $bgGradient = $gradients[$colorIdx];
            $iconColor = $icons[$colorIdx];
        @endphp

        {{-- [OPTIMASI SERVER] Hapus '.hover' agar server tidak overload dengan prefetch request --}}
        <a href="/{{ $merchant->slug }}/app/course/{{ $c->id }}" 
           wire:navigate
           class="group relative bg-white p-5 rounded-[32px] shadow-[0_2px_15px_-3px_rgba(0,0,0,0.07)] border border-slate-100 active:scale-[0.98] transition-transform duration-200">
            
            <div class="flex items-start gap-5">
                <!-- Icon -->
                <div class="shrink-0 w-[72px] h-[72px] rounded-[24px] bg-gradient-to-br {{ $bgGradient }} border border-white/60 flex items-center justify-center shadow-inner">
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
                 <div class="flex items-center gap-3">
                     <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500 bg-slate-50 px-2.5 py-1.5 rounded-full">
                         <x-heroicon-s-list-bullet class="w-3.5 h-3.5 text-slate-400" />
                         <span>{{ $totalModules }} Modul</span>
                     </div>
                     <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500 bg-slate-50 px-2.5 py-1.5 rounded-full">
                         <x-heroicon-s-star class="w-3.5 h-3.5 text-amber-400" />
                         <span>Level {{ $c->level ?? 'Umum' }}</span>
                     </div>
                 </div>

                 <div class="w-9 h-9 rounded-full bg-slate-900 text-white flex items-center justify-center shadow-lg shadow-slate-900/20">
                     <x-heroicon-s-arrow-right class="w-4 h-4" />
                 </div>
            </div>
        </a>
      @endforeach
    </div>
  @endif
  
  <div class="h-24"></div>
@endsection