@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courseCount = ($courses ?? collect())->count();
  @endphp

  {{-- Header (rapat, app-like, minim space kosong) --}}
  <div class="flex items-end justify-between gap-3 mb-3">
    <div class="min-w-0">
      <div class="text-[12px] text-gray-500">Kelas kamu</div>
      <div class="text-[18px] font-black leading-tight tracking-[-0.01em]">Dashboard</div>
    </div>

    <div class="shrink-0">
      <span class="inline-flex items-center gap-2 px-3 py-2 rounded-[14px] border border-gray-200 bg-gray-50 text-[12px] font-extrabold text-gray-900">
        <x-lucide-library class="w-4 h-4 text-gray-800" />
        {{ $courseCount }} Kelas
      </span>
    </div>
  </div>

  @if($courseCount === 0)
    {{-- Empty state (tetap “terisi”, tidak kosong) --}}
    <div class="card">
      <div class="flex items-start gap-3">
        <div class="shrink-0 w-[40px] h-[40px] rounded-[14px] border border-gray-200 bg-gray-50 flex items-center justify-center">
          <x-heroicon-o-clock class="w-5 h-5 text-gray-800" />
        </div>

        <div class="min-w-0">
          <div class="font-black text-[14px]">Belum ada kelas</div>
          <div class="mt-1 text-[13px] text-gray-500 leading-relaxed">
            Merchant belum mempublikasikan course. Coba lagi nanti.
          </div>

          <div class="mt-3 flex items-center gap-2">
            <div class="inline-flex items-center gap-2 px-3 py-2 rounded-[14px] border border-gray-200 bg-white text-[12px] font-extrabold text-gray-900">
              <x-heroicon-o-arrow-path class="w-4 h-4 text-gray-700" />
              Tarik untuk refresh
            </div>
            <div class="text-[12px] text-gray-400">
              (atau buka lagi nanti)
            </div>
          </div>
        </div>
      </div>
    </div>
  @else
    {{-- List --}}
    <div class="flex flex-col gap-2">
      @foreach($courses as $c)
        <a
          href="/{{ $merchant->slug }}/app/course/{{ $c->id }}"
          wire:navigate.prefetch
          class="no-underline text-inherit block"
        >
          {{-- Card item (hover/tap micro interaction) --}}
          <div
            class="card flex items-center justify-between gap-3"
            style="transition: transform .14s ease, box-shadow .14s ease;"
            onmouseenter="this.style.transform='translateY(-1px)';"
            onmouseleave="this.style.transform='translateY(0px)';"
          >
            <div class="flex items-start gap-3 min-w-0">
              {{-- Icon tile --}}
              <div class="shrink-0 w-[40px] h-[40px] rounded-[14px] border border-gray-200 bg-gray-50 flex items-center justify-center">
                <x-heroicon-o-academic-cap class="w-5 h-5 text-gray-900" />
              </div>

              <div class="min-w-0">
                <div class="font-black text-[14px] truncate">
                  {{ $c->title }}
                </div>

                @if(!empty($c->subtitle))
                  <div class="mt-1 text-[12px] text-gray-500 leading-snug line-clamp-2">
                    {{ $c->subtitle }}
                  </div>
                @else
                  <div class="mt-1 text-[12px] text-gray-500 leading-snug">
                    Lanjutkan belajar sekarang
                  </div>
                @endif

                {{-- Quick meta row (biar terasa “terisi”) --}}
                <div class="mt-2 flex flex-wrap items-center gap-2">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-gray-200 bg-white text-[11px] font-extrabold text-gray-700">
                    <x-heroicon-o-play-circle class="w-4 h-4 text-gray-700" />
                    Materi
                  </span>

                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-gray-200 bg-white text-[11px] font-extrabold text-gray-700">
                    <x-heroicon-o-clipboard-document-check class="w-4 h-4 text-gray-700" />
                    Quiz
                  </span>

                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-gray-200 bg-white text-[11px] font-extrabold text-gray-700">
                    <x-heroicon-o-chat-bubble-left-ellipsis class="w-4 h-4 text-gray-700" />
                    Diskusi
                  </span>
                </div>
              </div>
            </div>

            {{-- Right side --}}
            <div class="shrink-0 flex items-center gap-2">
              <span class="text-[11px] font-extrabold text-gray-400">Buka</span>
              <x-heroicon-o-chevron-right class="w-5 h-5 text-gray-400" />
            </div>
          </div>
        </a>
      @endforeach
    </div>
  @endif
@endsection
