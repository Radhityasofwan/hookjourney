@extends('student.app.layout')

@section('content')
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:10px;">
    <div style="min-width:0;">
      <div style="font-size:12px;color:#6b7280;">Course</div>

      <div style="font-size:18px;font-weight:900;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
        {{ $course->title }}
      </div>

      @if(!empty($course->subtitle))
        <div style="margin-top:4px;font-size:12px;color:#6b7280;line-height:1.35;">
          {{ $course->subtitle }}
        </div>
      @endif
    </div>

    <a href="/{{ $merchant->slug }}/app"
       style="font-size:13px;color:#6b7280;text-decoration:none;white-space:nowrap;">
      ← Kembali
    </a>
  </div>

  @foreach($modules as $m)
    <div class="card" style="margin-top:10px;">
      <div style="font-weight:900;margin-bottom:10px;">
        {{ $m->title }}
      </div>

      <div style="display:flex;flex-direction:column;gap:8px;">
        @foreach(($lessonsByModule[$m->id] ?? []) as $l)
          @php
            $p = $progress[$l->id] ?? null;
            $done = (bool) ($p && $p->completed_at);
            $level = strtoupper($l->level ?? 'BASIC');
            $isVideo = (($l->content_type ?? '') === 'video') || !empty($l->video_url);
          @endphp

          <a href="/{{ $merchant->slug }}/app/lesson/{{ $l->id }}"
             style="text-decoration:none;color:inherit;">
            <div style="border:1px solid #e5e7eb;border-radius:16px;padding:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
              <div style="min-width:0;">
                <div style="font-weight:800;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                  {{ $l->title }}
                </div>

                <div style="margin-top:4px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                  <span style="font-size:11px;font-weight:900;color:#6b7280;">
                    {{ $level }}
                  </span>

                  @if($isVideo)
                    <span style="font-size:11px;color:#6b7280;">🎬 Video</span>
                  @else
                    <span style="font-size:11px;color:#6b7280;">📄 Materi</span>
                  @endif

                  @if(!empty($l->require_quiz_pass))
                    <span style="font-size:11px;color:#6b7280;">🧠 Quiz</span>
                  @endif
                </div>
              </div>

              <div style="text-align:right;flex:0 0 auto;">
                @if($done)
                  <div style="font-size:12px;font-weight:900;color:#065f46;">Selesai</div>
                @else
                  <div style="font-size:12px;font-weight:900;color:#374151;">Buka</div>
                @endif
                <div style="font-size:18px;color:#9ca3af;line-height:1;">›</div>
              </div>
            </div>
          </a>
        @endforeach
      </div>
    </div>
  @endforeach
@endsection
