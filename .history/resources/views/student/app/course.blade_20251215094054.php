@extends('student.app.layout')

@section('content')
  @php
    // Helper Ranking (Sama seperti di controller, untuk view logic)
    $getRank = fn($lvl) => match(strtolower($lvl ?? 'basic')) { 'pro','expert'=>3, 'intermediate'=>2, default=>1 };
    $userRank = $userRank ?? 1; // Dari controller
  @endphp

  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:10px;">
    <div style="min-width:0;">
      <div style="font-size:12px;color:#6b7280;">Course</div>
      <div style="font-size:18px;font-weight:900;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
        {{ $course->title }}
      </div>
      @if(!empty($course->subtitle))
        <div style="margin-top:4px;font-size:12px;color:#6b7280;line-height:1.35;">{{ $course->subtitle }}</div>
      @endif
    </div>
    <a href="{{ route('student.app.home', $merchant->slug) }}" style="font-size:13px;color:#6b7280;text-decoration:none;">← Kembali</a>
  </div>

  @foreach($course->modules as $m)
    <div class="card" style="margin-top:10px;">
      <div style="font-weight:900;margin-bottom:10px;">{{ $m->title }}</div>
      <div style="display:flex;flex-direction:column;gap:8px;">
        @foreach($m->lessons as $l)
          @php
            $p = $progress[$l->id] ?? null;
            $done = (bool) ($p && $p->completed_at);
            $isVideo = ($l->type === 'video');
            
            // Logic Gembok
            $lRank = $getRank($l->level);
            $isLocked = ($lRank > $userRank) && !$l->is_preview;
            
            // Badge Level
            $levelBadge = match($l->level) {
                'pro' => 'PRO',
                'intermediate' => 'INTER',
                default => 'BASIC'
            };
            $levelColor = match($l->level) {
                'pro' => '#7e22ce', // Purple
                'intermediate' => '#d97706', // Amber
                default => '#6b7280' // Gray
            };
          @endphp

          <a href="{{ $isLocked ? '#' : route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $l->id]) }}"
             style="text-decoration:none;color:inherit; {{ $isLocked ? 'cursor:not-allowed;opacity:0.6;' : '' }}"
             @if($isLocked) onclick="alert('Upgrade ke paket {{ $l->level }} untuk akses materi ini.'); return false;" @endif>
            
            <div style="border:1px solid #e5e7eb;border-radius:16px;padding:12px;display:flex;align-items:center;justify-content:space-between;gap:10px; background: {{ $isLocked ? '#f9fafb' : '#fff' }}">
              <div style="min-width:0;">
                <div style="font-weight:800;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; display:flex; align-items:center; gap:6px;">
                  @if($isLocked) 🔒 @endif
                  {{ $l->title }}
                </div>

                <div style="margin-top:4px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                  {{-- Level Badge --}}
                  <span style="font-size:10px;font-weight:800;color:{{ $levelColor }};border:1px solid {{ $levelColor }};padding:1px 4px;border-radius:4px;">
                    {{ $levelBadge }}
                  </span>

                  @if($isVideo) <span style="font-size:11px;color:#6b7280;">🎬 Video</span>
                  @else <span style="font-size:11px;color:#6b7280;">📄 Materi</span> @endif

                  @if($l->require_quiz_pass) <span style="font-size:11px;color:#6b7280;">🧠 Quiz</span> @endif
                  @if($l->is_preview) <span style="font-size:11px;color:#059669;font-weight:bold;">FREE</span> @endif
                </div>
              </div>

              <div style="text-align:right;flex:0 0 auto;">
                @if($isLocked)
                   <div style="font-size:12px;font-weight:900;color:#9ca3af;">Terkunci</div>
                @elseif($done)
                  <div style="font-size:12px;font-weight:900;color:#065f46;">Selesai</div>
                @else
                  <div style="font-size:12px;font-weight:900;color:#374151;">Buka</div>
                @endif
              </div>
            </div>
          </a>
        @endforeach
      </div>
    </div>
  @endforeach
  
  @if($course->modules->isEmpty())
    <div style="text-align:center;padding:40px;color:#6b7280;font-size:14px;">Belum ada materi.</div>
  @endif
@endsection