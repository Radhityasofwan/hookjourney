@extends('student.app.layout')

@section('content')
@php
  $branding = $merchant->branding ?? null;
  $theme = $branding?->theme_color ?: '#111827';

  $progress = $progress ?? null;

  // Gunakan variabel $canTakeQuiz dari controller (mencakup Hard Cap + Package Plan)
  // Fallback ke false jika variabel tidak ada (safety)
  $quizFeatureOn = $canTakeQuiz ?? false;
  
  $quizRequired  = (bool) ($lesson->require_quiz_pass ?? false);
  $watchRequired = (bool) ($lesson->require_watch_full ?? false);

  $videoDone = (bool) ($progress?->video_completed_at ?? false);
  $quizDone  = (bool) ($progress?->quiz_passed_at ?? false);

  $canProceedServer = (!$watchRequired || $videoDone) && (!$quizRequired || $quizDone);

  $nextLesson = $nextLesson ?? null;
  $nextUrl = $nextLesson
    ? url("/{$merchant->slug}/app/lesson/{$nextLesson->id}")
    : url("/{$merchant->slug}/app");

  $lessonBase = url("/{$merchant->slug}/app/lesson/{$lesson->id}");
@endphp

<style>
  .hrow{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:10px}
  .tag{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:900;color:#6b7280}
  .btn{
    display:inline-flex; align-items:center; justify-content:center;
    width:100%; padding:12px 14px; border-radius:16px; border:1px solid #e5e7eb;
    text-decoration:none; font-weight:900; font-size:13px;
    background:#fff; color:#111827;
  }
  .btn-primary{background: {{ $theme }}; border-color: transparent; color:#fff}
  .btn-muted{background:#e5e7eb; border-color:#e5e7eb; color:#6b7280; cursor:not-allowed}
  .grid2{display:grid; grid-template-columns:1fr 1fr; gap:10px}
  .bar{height:10px;border-radius:999px;background:#f3f4f6;overflow:hidden;border:1px solid #e5e7eb}
  .bar > div{height:100%; background: {{ $theme }}; width:0%}
  .mini{font-size:12px;color:#6b7280;line-height:1.45}
  .section-title{font-weight:900;margin-bottom:10px}
  .pill{
    display:inline-flex; align-items:center; gap:6px;
    padding:6px 10px; border-radius:999px; border:1px solid #e5e7eb;
    font-size:12px; font-weight:800; color:#374151; background:#fff;
  }
  .qbox{border:1px solid #e5e7eb;border-radius:18px;padding:14px;background:#fff}
  .qopt{display:flex;gap:10px;align-items:flex-start;border:1px solid #e5e7eb;border-radius:14px;padding:10px}
  .qopt input{margin-top:3px}
</style>

<div style="display:flex;flex-direction:column;gap:12px;">

  <div class="hrow">
    <div style="min-width:0;">
      <div style="font-size:12px;color:#6b7280;">Lesson</div>
      <div style="font-size:18px;font-weight:900;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
        {{ $lesson->title ?? 'Lesson' }}
      </div>
      <div style="margin-top:6px;display:flex;gap:10px;flex-wrap:wrap;">
        <span class="pill">Level: {{ strtoupper($lesson->level ?? 'BASIC') }}</span>
        @if(($lesson->content_type ?? '') === 'video')
          <span class="pill">🎬 Video</span>
        @else
          <span class="pill">📄 Materi</span>
        @endif
        @if($watchRequired)
          <span class="pill">⏱️ Wajib tonton</span>
        @endif
        @if($quizRequired)
          <span class="pill">🧠 Wajib quiz</span>
        @endif
      </div>
    </div>

    <a href="{{ url("/{$merchant->slug}/app") }}"
      style="font-size:13px;color:#6b7280;text-decoration:none;white-space:nowrap;">
      ← Kembali
    </a>
  </div>

  {{-- CONTENT --}}
  @if(!empty($lesson->video_url))
    <div class="card" style="padding:0;overflow:hidden;">
      <div style="background:#000;">
        <video id="lessonVideo" controls playsinline preload="metadata" style="width:100%;display:block;">
          <source src="{{ $lesson->video_url }}" type="video/mp4">
        </video>
      </div>
      <div style="padding:12px 14px;">
        <div class="mini">Video progress akan tersimpan otomatis.</div>
      </div>
    </div>
  @else
    <div class="card">
      @if(!empty($lesson->content_html))
        <div style="font-size:14px;line-height:1.6;color:#111827;">
          {!! $lesson->content_html !!}
        </div>
      @else
        <div class="mini">Materi belum tersedia.</div>
      @endif
    </div>
  @endif

  {{-- PROGRESS --}}
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
      <div class="section-title">Progress</div>
      <div class="mini" id="watchedPercentText">{{ (float)($progress?->watched_percent ?? 0) }}%</div>
    </div>

    <div class="bar" style="margin-top:8px;">
      <div id="watchedPercentBar" style="width: {{ (float)($progress?->watched_percent ?? 0) }}%"></div>
    </div>

    <div style="margin-top:10px;display:flex;flex-direction:column;gap:6px;" class="mini">
      <div>• Video selesai: <b id="videoDoneLabel">{{ $watchRequired ? ($videoDone ? 'Ya' : 'Belum') : 'Tidak wajib' }}</b></div>
      <div>
        • Quiz lulus:
        <b id="quizPassedLabel">
          @if(!$quizRequired) Tidak wajib @else {{ $quizDone ? 'Ya' : 'Belum' }} @endif
        </b>
      </div>
    </div>
  </div>

  {{-- QUIZ --}}
  @if($quizRequired)
    <div class="qbox">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
        <div class="section-title" style="margin:0;">Quiz</div>
        <div class="mini">Wajib lulus</div>
      </div>

      @if(!$quizFeatureOn)
        <div style="margin-top:10px;border-radius:14px;border:1px solid #fde68a;background:#fffbeb;color:#92400e;padding:10px 12px;font-size:13px;">
          Fitur quiz <b>tidak tersedia</b> pada paket membership Anda.
        </div>
      @else
        <div id="quizAlreadyPassedBox"
            style="margin-top:10px;border-radius:14px;border:1px solid #bbf7d0;background:#ecfdf5;color:#065f46;padding:10px 12px;font-size:13px; {{ $quizDone ? '' : 'display:none;' }}">
          ✅ Kamu sudah lulus quiz untuk lesson ini.
        </div>

        <button id="btnStartQuiz"
          style="margin-top:10px; {{ $quizDone ? 'display:none;' : '' }}"
          class="btn btn-primary" type="button">
          Mulai Quiz
        </button>

        <div id="quizMsg" style="display:none;margin-top:10px;border-radius:14px;border:1px solid #e5e7eb;background:#f9fafb;color:#374151;padding:10px 12px;font-size:13px;"></div>

        <form id="quizForm" style="display:none;margin-top:12px;">
          <div id="quizTitle" style="font-weight:900;margin-bottom:10px;"></div>
          <div id="quizQuestions" style="display:flex;flex-direction:column;gap:10px;"></div>

          <button type="submit" id="btnSubmitQuiz" class="btn" style="margin-top:12px;background:#2563eb;border-color:#2563eb;color:#fff;">
            Submit Jawaban
          </button>

          <button type="button" id="btnCancelQuiz" class="btn" style="margin-top:8px;">
            Batal
          </button>

          <div id="quizResult" style="display:none;margin-top:10px;border-radius:14px;border:1px solid #e5e7eb;background:#f9fafb;color:#374151;padding:10px 12px;font-size:13px;"></div>
        </form>
      @endif
    </div>
  @endif

  {{-- ACTIONS --}}
  <div class="grid2">
    <a href="{{ url("/{$merchant->slug}/app") }}" class="btn">Kembali</a>

    <a id="btnNextLesson"
      href="{{ $nextUrl }}"
      data-next-url="{{ $nextUrl }}"
      class="btn {{ $canProceedServer ? 'btn-primary' : 'btn-muted' }}"
      @if(!$canProceedServer) aria-disabled="true" onclick="event.preventDefault();" @endif>
      {{ $nextLesson ? 'Next Lesson' : 'Selesai' }}
    </a>
  </div>

  <div class="mini">
    Catatan: tombol Next hanya aktif jika syarat terpenuhi. Backend tetap memvalidasi (aman).
  </div>

</div>

{{-- VIDEO PROGRESS TRACKING --}}
<script>
(function(){
  const video = document.getElementById('lessonVideo');
  if(!video) return;

  const base = @json($lessonBase);
  const watchedPercentText = document.getElementById('watchedPercentText');
  const watchedPercentBar = document.getElementById('watchedPercentBar');
  const videoDoneLabel = document.getElementById('videoDoneLabel');
  const btnNext = document.getElementById('btnNextLesson');

  const quizRequired = @json((bool) $quizRequired);
  const quizDoneServer = @json((bool) $quizDone);

  let lastSentAt = 0;
  let maxPos = 0;
  let lastPayload = null;

  function setNextEnabled(enabled){
    if(!btnNext) return;
    if(enabled){
      btnNext.classList.remove('btn-muted');
      btnNext.classList.add('btn-primary');
      btnNext.removeAttribute('aria-disabled');
      btnNext.onclick = null;
    }else{
      btnNext.classList.add('btn-muted');
      btnNext.classList.remove('btn-primary');
      btnNext.setAttribute('aria-disabled','true');
      btnNext.onclick = (e)=>e.preventDefault();
    }
  }

  async function sendProgress(force=false){
    const now = Date.now();
    if(!force && (now - lastSentAt) < 2500) return; // throttle

    const duration = Number(video.duration || 0);
    const pos = Number(video.currentTime || 0);
    maxPos = Math.max(maxPos, pos);

    if(duration <= 0) return;

    const payload = {
      watched_seconds: Math.round(maxPos),
      duration_seconds: Math.round(duration),
      last_position_seconds: Math.round(pos),
    };

    // dedupe payload
    const key = JSON.stringify(payload);
    if(!force && key === lastPayload) return;

    lastSentAt = now;
    lastPayload = key;

    try{
      const res = await window.fetchJson(`${base}/progress`, {
        method:'POST',
        body: JSON.stringify(payload),
      });

      const pct = Number(res?.watched_percent ?? 0);
      if(watchedPercentText) watchedPercentText.textContent = `${pct}%`;
      if(watchedPercentBar) watchedPercentBar.style.width = `${pct}%`;

      const videoCompleted = !!res?.video_completed_at;
      if(videoDoneLabel) videoDoneLabel.textContent = videoCompleted ? 'Ya' : 'Belum';

      // enable next if: video done + (quiz not required OR quiz passed)
      const quizOk = (!quizRequired) || (quizDoneServer || (document.getElementById('quizPassedLabel')?.textContent || '').toLowerCase().includes('ya'));
      setNextEnabled(videoCompleted && quizOk);

    }catch(e){
      // silent (agar UX tidak berisik)
    }
  }

  video.addEventListener('timeupdate', () => sendProgress(false));
  video.addEventListener('pause', () => sendProgress(true));
  video.addEventListener('ended', () => sendProgress(true));

  // first touch after metadata
  video.addEventListener('loadedmetadata', () => sendProgress(true));
})();
</script>

{{-- QUIZ JS --}}
@if($quizRequired && $quizFeatureOn)
<script>
(function(){
  const slug = @json($merchant->slug);
  const lessonId = @json($lesson->id);
  const base = `/${slug}/app/lesson/${lessonId}`;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const btnStart = document.getElementById('btnStartQuiz');
  const quizForm = document.getElementById('quizForm');
  const quizQuestions = document.getElementById('quizQuestions');
  const quizTitle = document.getElementById('quizTitle');
  const quizMsg = document.getElementById('quizMsg');
  const quizResult = document.getElementById('quizResult');

  const btnSubmit = document.getElementById('btnSubmitQuiz');
  const btnCancel = document.getElementById('btnCancelQuiz');

  const btnNext = document.getElementById('btnNextLesson');
  const quizPassedLabel = document.getElementById('quizPassedLabel');
  const videoDoneLabel = document.getElementById('videoDoneLabel');
  const alreadyPassedBox = document.getElementById('quizAlreadyPassedBox');

  let quizData = null;

  function setNextEnabled(enabled){
    if(!btnNext) return;
    if(enabled){
      btnNext.classList.remove('btn-muted');
      btnNext.classList.add('btn-primary');
      btnNext.removeAttribute('aria-disabled');
      btnNext.onclick = null;
    }else{
      btnNext.classList.add('btn-muted');
      btnNext.classList.remove('btn-primary');
      btnNext.setAttribute('aria-disabled','true');
      btnNext.onclick = (e)=>e.preventDefault();
    }
  }

  function showMsg(text, kind='info'){
    if(!quizMsg) return;
    quizMsg.style.display = 'block';
    quizMsg.style.borderColor = '#e5e7eb';
    quizMsg.style.background = '#f9fafb';
    quizMsg.style.color = '#374151';

    if(kind==='warn'){
      quizMsg.style.borderColor = '#fde68a';
      quizMsg.style.background = '#fffbeb';
      quizMsg.style.color = '#92400e';
    }
    if(kind==='error'){
      quizMsg.style.borderColor = '#fecaca';
      quizMsg.style.background = '#fff1f2';
      quizMsg.style.color = '#991b1b';
    }
    quizMsg.textContent = text;
  }
  function hideMsg(){ if(quizMsg) quizMsg.style.display='none'; }

  function showResult(text, passed){
    if(!quizResult) return;
    quizResult.style.display = 'block';
    if(passed){
      quizResult.style.borderColor = '#bbf7d0';
      quizResult.style.background = '#ecfdf5';
      quizResult.style.color = '#065f46';
    }else{
      quizResult.style.borderColor = '#fecaca';
      quizResult.style.background = '#fff1f2';
      quizResult.style.color = '#991b1b';
    }
    quizResult.textContent = text;
  }

  function resetQuizUI(){
    if(quizForm) quizForm.style.display='none';
    if(quizTitle) quizTitle.textContent='';
    if(quizQuestions) quizQuestions.innerHTML='';
    if(quizResult) quizResult.style.display='none';
    quizData = null;
  }

  async function fetchJson(url, opts={}){
    const res = await fetch(url, {
      credentials: 'same-origin',
      ...opts,
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(opts.headers || {}),
      },
    });

    if(res.status === 401) return { message: 'Unauthenticated. Login ulang.' };
    if(res.status === 403) return { message: 'Akses ditolak (Upgrade paket Anda).' };
    if(res.status === 419) return { message: 'CSRF expired (419). Refresh halaman.' };

    const text = await res.text();
    try { return text ? JSON.parse(text) : null; }
    catch(e){ return { message: 'Response bukan JSON. Cek laravel.log.' }; }
  }

  function normalize(payload){
    if(!payload) return null;
    if(payload.message && !payload.questions) return { locked:true, message:payload.message };
    const title = payload.title ?? payload.quiz?.title ?? 'Quiz';
    const questions = payload.questions ?? payload.data?.questions ?? [];
    return { title, questions };
  }

  function render(payload){
    const data = normalize(payload);
    if(!data) return showMsg('Gagal membaca quiz.', 'error');
    if(data.locked) return showMsg(data.message || 'Quiz terkunci.', 'warn');
    if(!Array.isArray(data.questions) || data.questions.length===0) return showMsg('Quiz kosong.', 'warn');

    quizData = data;
    if(quizTitle) quizTitle.textContent = data.title;
    if(quizQuestions) quizQuestions.innerHTML = '';

    data.questions.forEach((q, idx) => {
      const wrap = document.createElement('div');
      wrap.className = 'qbox';

      const qt = document.createElement('div');
      qt.style.fontWeight = '900';
      qt.style.marginBottom = '10px';
      qt.textContent = `${idx+1}. ${q.question ?? q.text ?? ''}`;
      wrap.appendChild(qt);

      (q.options || []).forEach(o => {
        const lab = document.createElement('label');
        lab.className = 'qopt';

        const inp = document.createElement('input');
        inp.type = 'radio';
        inp.name = `q_${q.id}`;
        inp.value = String(o.id);
        inp.required = true;

        const sp = document.createElement('div');
        sp.style.fontSize = '13px';
        sp.style.lineHeight = '1.4';
        sp.textContent = o.label ?? o.text ?? '';

        lab.appendChild(inp);
        lab.appendChild(sp);
        wrap.appendChild(lab);
      });

      quizQuestions.appendChild(wrap);
    });

    quizForm.style.display = 'block';
  }

  function collect(){
    const list = [];
    const map = {};
    (quizData?.questions || []).forEach(q => {
      const selected = document.querySelector(`input[name="q_${q.id}"]:checked`);
      if(selected){
        const optId = Number(selected.value);
        list.push({ question_id: Number(q.id), option_id: optId });
        map[String(q.id)] = optId;
      }
    });
    return { list, map, total: (quizData?.questions || []).length };
  }

  function afterPassed(score){
    if(quizPassedLabel) quizPassedLabel.textContent = 'Ya';
    if(btnStart) btnStart.style.display = 'none';
    if(alreadyPassedBox) alreadyPassedBox.style.display = 'block';

    const videoDoneNow = (videoDoneLabel?.textContent || '').trim().toLowerCase() === 'ya';
    setNextEnabled(videoDoneNow);
    showResult(videoDoneNow
      ? `✅ Lulus! Skor: ${score}. Next sudah aktif.`
      : `✅ Lulus! Skor: ${score}. Selesaikan video dulu untuk lanjut.`
    , true);
  }

  btnStart?.addEventListener('click', async () => {
    hideMsg();
    if(quizResult) quizResult.style.display = 'none';

    btnStart.disabled = true;
    btnStart.textContent = 'Memuat...';

    const payload = await fetchJson(`${base}/quiz`);

    btnStart.disabled = false;
    btnStart.textContent = 'Mulai Quiz';

    if(payload?.message) {
      showMsg(payload.message, 'warn');
      return;
    }

    btnStart.style.display = 'none';
    render(payload);
  });

  btnCancel?.addEventListener('click', () => {
    hideMsg();
    resetQuizUI();
    if(btnStart) btnStart.style.display = 'block';
  });

  quizForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideMsg();
    if(quizResult) quizResult.style.display = 'none';

    if(!quizData) return showMsg('Quiz belum dimuat.', 'warn');

    const { list, map, total } = collect();
    if(list.length !== total) return showMsg('Harap jawab semua pertanyaan.', 'warn');

    btnSubmit.disabled = true;
    btnSubmit.textContent = 'Mengirim...';

    // FIX: Send 'answers' as MAP so Laravel validation 'array' & foreach works correctly
    const res = await fetchJson(`${base}/quiz/submit`, {
      method:'POST',
      headers:{
        'Content-Type':'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify({ answers: map }),
    });

    btnSubmit.disabled = false;
    btnSubmit.textContent = 'Submit Jawaban';

    if(!res) return showMsg('Gagal submit quiz.', 'error');
    if(res.message && res.is_passed === undefined) return showMsg(res.message, 'warn');

    const score  = res.score ?? res.data?.score ?? 0;
    const passed = !!(res.is_passed ?? res.data?.is_passed ?? false);
    const msg    = res.message ?? res.data?.message ?? null;

    if(passed){
      resetQuizUI();
      afterPassed(score);
    }else{
      showResult(msg ? `❌ ${msg} (Skor: ${score})` : `❌ Belum lulus. Skor: ${score}. Coba lagi.`, false);
    }
  });

})();
</script>
@endif
@endsection