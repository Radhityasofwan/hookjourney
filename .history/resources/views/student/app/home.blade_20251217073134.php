@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courseCount = ($courses ?? collect())->count();
  @endphp

  {{-- Section header: lebih besar & lega --}}
  <div class="flex items-end justify-between gap-4 mb-4">
    <div class="min-w-0">
      <div class="text-[13px] text-gray-500">Kelas kamu</div>
      <div class="text-[22px] font-black leading-tight tracking-[-0.02em]">Dashboard</div>
    </div>

    <div class="shrink-0">
      <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[16px] border border-gray-200 bg-gray-50 text-[13px] font-extrabold text-gray-900">
        <x-lucide-bar-chart-3 class="w-5 h-5 text-gray-800" />
        {{ $courseCount }} Kelas
      </span>
    </div>
  </div>

  @if($courseCount === 0)
    <div class="card">
      <div class="flex items-start gap-4">
        <div class="shrink-0 w-[48px] h-[48px] rounded-[18px] border border-gray-200 bg-gray-50 flex items-center justify-center">
          <x-heroicon-o-clock class="w-6 h-6 text-gray-900" />
        </div>

        <div class="min-w-0">
          <div class="font-black text-[16px]">Belum ada kelas</div>
          <div class="mt-2 text-[14px] text-gray-500 leading-relaxed">
            Merchant belum mempublikasikan course. Coba lagi nanti.
          </div>

          <div class="mt-4 flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[16px] border border-gray-200 bg-white text-[13px] font-extrabold text-gray-900">
              <x-heroicon-o-arrow-path class="w-5 h-5 text-gray-800" />
              Tarik untuk refresh
            </span>
            <span class="text-[13px] text-gray-400">(atau buka lagi nanti)</span>
          </div>
        </div>
      </div>
    </div>
  @else
    <div class="flex flex-col gap-3">
      @foreach($courses as $c)
        <a
          href="/{{ $merchant->slug }}/app/course/{{ $c->id }}"
          wire:navigate.prefetch
          class="no-underline text-inherit block"
        >
          <div class="card flex items-center justify-between gap-4">
            <div class="flex items-start gap-4 min-w-0">
              {{-- Icon tile lebih besar --}}
              <div class="shrink-0 w-[52px] h-[52px] rounded-[20px] border border-gray-200 bg-gray-50 flex items-center justify-center">
                <x-heroicon-o-academic-cap class="w-7 h-7 text-gray-900" />
              </div>

              <div class="min-w-0">
                <div class="font-black text-[16px] truncate">
                  {{ $c->title }}
                </div>

                @if(!empty($c->subtitle))
                  <div class="mt-2 text-[14px] text-gray-500 leading-snug line-clamp-2">
                    {{ $c->subtitle }}
                  </div>
                @else
                  <div class="mt-2 text-[14px] text-gray-500 leading-snug">
                    Lanjutkan belajar sekarang
                  </div>
                @endif

                {{-- Quick meta: lebih lega & elegan --}}
                <div class="mt-4 flex flex-wrap items-center gap-2">
                  <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border border-gray-200 bg-white text-[13px] font-extrabold text-gray-700">
                    <x-heroicon-o-play-circle class="w-5 h-5 text-gray-700" />
                    Materi
                  </span>

                  <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border border-gray-200 bg-white text-[13px] font-extrabold text-gray-700">
                    <x-heroicon-o-clipboard-document-check class="w-5 h-5 text-gray-700" />
                    Quiz
                  </span>

                  <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border border-gray-200 bg-white text-[13px] font-extrabold text-gray-700">
                    <x-heroicon-o-chat-bubble-left-ellipsis class="w-5 h-5 text-gray-700" />
                    Diskusi
                  </span>
                </div>
              </div>
            </div>

            <div class="shrink-0 flex items-center gap-3">
              <span class="text-[13px] font-extrabold text-gray-400">Buka</span>
              <x-heroicon-o-chevron-right class="w-6 h-6 text-gray-400" />
            </div>
          </div>
        </a>
      @endforeach
    </div>
  @endif
@endsection
