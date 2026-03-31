@extends('student.app.layout')

@section('content')
  <h1 class="text-lg font-semibold mb-2">{{ $lesson->title }}</h1>

  @if($lesson->content_type === 'video' && $lesson->video_url)
    <video id="player" class="w-full rounded-2xl bg-black" controls playsinline>
      <source src="{{ $lesson->video_url }}" type="video/mp4">
    </video>

    <div class="mt-3 text-sm text-gray-600">
      Progress: <span id="pct">{{ $progress->watched_percent }}</span>%
    </div>

    <script>
      const video = document.getElementById('player');
      const pctEl = document.getElementById('pct');

      function postProgress() {
        if (!video.duration || isNaN(video.duration)) return;

        const watched = Math.floor(video.currentTime);
        fetch('/{{ $merchant->slug }}/app/lesson/{{ $lesson->id }}/progress', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({
            watched_seconds: watched,
            duration_seconds: Math.floor(video.duration),
            last_position_seconds: watched
          })
        }).then(r => r.json()).then(d => {
          pctEl.textContent = d.watched_percent;
        });
      }

      let t = null;
      video?.addEventListener('timeupdate', () => {
        if (t) return;
        t = setTimeout(() => { t = null; postProgress(); }, 1500);
      });
    </script>
  @else
    <div class="rounded-2xl border p-4 text-sm text-gray-700">
      {!! nl2br(e($lesson->content_html ?? 'Materi belum diisi.')) !!}
    </div>
  @endif

  <div class="mt-4 text-xs text-gray-500">
    Catatan: tracking “full watch” stabil untuk video MP4 (HTML5 video). Untuk YouTube/Vimeo perlu integrasi API (nanti).
  </div>
@endsection
