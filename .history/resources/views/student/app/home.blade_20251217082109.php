@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courses = $courses ?? collect();
    $count = $courses->count();
  @endphp

  <!-- Section Title -->
  <div class="flex items-end justify-between px-1 mb-5">
      <div>
          <h2 class="text-xl font-black text-slate-800 tracking-tight">Kelas Saya</h2>
          <p class="text-[13px] font-medium text-slate-400 mt-1">Daftar pembelajaran aktif</p>
      </div>
  </div>

  @if($count === 0)
    <div class="flex flex-col items-center justify-center py-16 px-6 text-center rounded-[40px] bg-white border border-dashed border-slate-200">
        <div class="w-20 h-20 rounded-[28px] bg-slate-50 border border-slate-100 flex items-center justify-center mb-5 rotate-3">
            <x-heroicon-s-book-open class="w-8 h-8 text-slate-300" />
        </div>
        <h3 class="text-lg font-bold text-slate-900">Belum ada kelas</h3>
        <p class="text-sm text-slate-500 mt-2 max-w-[220px] leading-relaxed">
            Paket kamu belum memiliki akses ke kelas manapun saat ini.
        </p>
    </div>
  @else
    <div class="flex flex-col gap-5">
      @foreach($courses as $c)
        @php
            // Logic Sederhana untuk status UI (Data real dari relasi LessonProgress agak berat ditaruh di loop view jika tidak di eager load)
            $totalModules = $c->modules_count ?? 0; // Pastikan controller me-load withCount('modules')
        @endphp

        <a href="/{{ $merchant->slug }}/app/course/{{ $c->id }}" 
           wire:navigate.prefetch
           class="group relative bg-white p-5 rounded-[36px] shadow-[0_10px_40px_-10px_rgba(0,0,0,0.06)] border border-slate-100 active:scale-[0.98] transition-all duration-300">
            
            <div class="flex items-start gap-5">
                <!-- Icon with Squircle Shape -->
                <div class="shrink-0 w-[72px] h-[72px] rounded-[24px] bg-gradient-to-br from-slate-50 to-slate-100 border border-slate-200 flex items-center justify-center shadow-inner">
                    <x-heroicon-s-academic-cap class="w-8 h-8 text-slate-700" />
                </div>

                <div class="flex-1 min-w-0 py-1">
                    <h3 class="text-[16px] font-bold text-slate-900 leading-snug line-clamp-2 group-hover:text-[var(--theme)] transition-colors">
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
                     <div class="flex items-center gap-1.5 text-[12px] font-bold text-slate-400">
                         <x-heroicon-s-list-bullet class="w-4 h-4 text-slate-300" />
                         <span>{{ $totalModules }} Modul</span>
                     </div>
                     <div class="flex items-center gap-1.5 text-[12px] font-bold text-slate-400">
                         <x-heroicon-s-star class="w-4 h-4 text-slate-300" />
                         <span>Level {{ $c->level ?? 'Umum' }}</span>
                     </div>
                 </div>

                 <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center shadow-lg shadow-slate-900/20 group-hover:scale-110 transition-transform">
                     <x-heroicon-s-arrow-right class="w-4 h-4" />
                 </div>
            </div>
        </a>
      @endforeach
    </div>
  @endif
  
  <div class="h-24"></div>
@endsection