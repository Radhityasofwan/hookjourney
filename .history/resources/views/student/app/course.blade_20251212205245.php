@extends('student.app.layout')

@section('content')
  <h1 class="text-lg font-semibold">{{ $course->title }}</h1>
  <p class="text-sm text-gray-600 mb-4">{{ $course->subtitle }}</p>

  @foreach($modules as $m)
    <div class="mb-4">
      <div class="font-semibold mb-2">{{ $m->title }}</div>
      <div class="space-y-2">
        @foreach($lessonsByModule[$m->id] as $l)
          @php
            $p = $progress[$l->id] ?? null;
            $done = $p && $p->completed_at;
          @endphp
          <a href="/{{ $merchant->slug }}/app/lesson/{{ $l->id }}"
             class="flex items-center justify-between rounded-2xl border p-3">
            <div>
              <div class="font-medium">{{ $l->title }}</div>
              <div class="text-xs text-gray-600">{{ strtoupper($l->level) }}</div>
            </div>
            <div class="text-sm {{ $done ? 'text-green-600' : 'text-gray-500' }}">
              {{ $done ? 'Selesai' : 'Buka' }}
            </div>
          </a>
        @endforeach
      </div>
    </div>
  @endforeach
@endsection
