@extends('student.app.layout')

@section('content')
  <h1 class="text-lg font-semibold mb-3">Kelas Kamu</h1>

  <div class="space-y-3">
    @foreach($courses as $c)
      <a href="/{{ $merchant->slug }}/app/course/{{ $c->id }}"
         class="block rounded-2xl border p-4 hover:bg-gray-50">
        <div class="font-medium">{{ $c->title }}</div>
        <div class="text-sm text-gray-600 mt-1">{{ $c->subtitle }}</div>
      </a>
    @endforeach
  </div>
@endsection
