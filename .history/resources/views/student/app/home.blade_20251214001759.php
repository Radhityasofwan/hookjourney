@extends('student.app.layout')

@section('content')
  <div style="display:flex;align-items:end;justify-content:space-between;gap:12px;margin-bottom:12px;">
    <div>
      <div style="font-size:12px;color:#6b7280;">Kelas kamu</div>
      <div style="font-size:18px;font-weight:900;line-height:1.2;">Dashboard</div>
    </div>
  </div>

  @if(($courses ?? collect())->count() === 0)
    <div class="card">
      <div style="font-weight:900;">Belum ada kelas</div>
      <div style="margin-top:6px;color:#6b7280;font-size:13px;line-height:1.45;">
        Merchant belum mempublikasikan course. Coba lagi nanti.
      </div>
    </div>
  @else
    <div style="display:flex;flex-direction:column;gap:10px;">
      @foreach($courses as $c)
        <a href="/{{ $merchant->slug }}/app/course/{{ $c->id }}"
           style="text-decoration:none;color:inherit;">
          <div class="card" style="display:flex;gap:12px;align-items:center;justify-content:space-between;">
            <div style="min-width:0;">
              <div style="font-weight:900;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                {{ $c->title }}
              </div>
              @if(!empty($c->subtitle))
                <div style="margin-top:4px;font-size:12px;color:#6b7280;line-height:1.35;">
                  {{ $c->subtitle }}
                </div>
              @endif
            </div>
            <div style="font-size:18px;color:#9ca3af;">›</div>
          </div>
        </a>
      @endforeach
    </div>
  @endif
@endsection
