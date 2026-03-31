@extends('student.app.layout')

@section('title', 'Dashboard')

@section('content')
  @php
    $courseCount = ($courses ?? collect())->count();
  @endphp

  <div class="flex items-end justify-between gap-3 mb-3">
    <div class="min-w-0">
      <div class="text-[12px] text-gray-500">Kelas kamu</div>
      <div class="text-[18px] font-black leading-tight">Dashboard</div>
    </div>

    <div class="shrink-0">
      <span class="inline-flex items-center gap-2 px-3 py-2 rounded-[14px] border border-gray-200 bg-gray-50 text-[12px] font-extrabold text-gray-900">
        <x-lucide-library class="w-4 h-4" />
        {{ $courseCount }} Kelas
      </span>
    </div>
  </div>

  @if($courseCount === 0)
    <div class="card">
      <div class="flex items-start gap-3">
        <div class="shrink-0 w-[38px] h-[38px] rounded-[14px] border border-gray-200 bg-gray-50 flex items-center justify-center">
          <x-lucide-clock class="w-5 h-5 text-gray-700" />
        </div>
        <div class="min-w-0">
          <div class="font-black">Belum ada kelas</div>
          <div class="mt-1 text-[13px] text-gray-500 leading-relaxed">
            Merchant belum mempublikasikan course. Coba lagi nanti.
          </div>
        </div>
      </div>
    </div>
  @else
    <div class="flex flex-col gap-2">
      @foreach($courses as $c)
        <a
          href="/{{ $merchant->slug }}/app/course/{{ $c->id }}"
          wire:navigate.prefetch
          class="no-underline text-inherit"
        >
          <div class="card flex items-center justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
              <div class="shrink-0 w-[38px] h-[38px] rounded-[14px] border border-gray-200 bg-gray-50 flex items-center justify-center">
                <x-lucide-graduation-cap class="w-5 h-5 text-gray-800" />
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
              </div>
            </div>

            <div class="shrink-0 flex items-center gap-2">
              <span class="text-[11px] font-extrabold text-gray-400">Buka</span>
              <x-lucide-chevron-right class="w-5 h-5 text-gray-400" />
            </div>
          </div>
        </a>
      @endforeach
    </div>
  @endif
@endsection
