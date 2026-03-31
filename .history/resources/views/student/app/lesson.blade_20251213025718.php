@extends('student.app.layout')

@section('content')
@php
  // progress bisa null kalau belum pernah update
  $progress = $progress ?? null;

  $quizFeatureOn = ($merchant ?? null) && $merchant->featureEnabled('quiz');
  $quizRequired  = (bool) ($lesson->require_quiz_pass ?? false);

  // tombol lanjut idealnya aktif kalau video complete + (quiz tidak wajib atau quiz sudah lulus)
  $videoDone = (bool) ($progress?->video_completed_at ?? false);
  $quizDone  = (bool) ($progress?->quiz_passed_at ?? false);

  $canProceedServer = $videoDone && (!$quizRequired || $quizDone);

  // next lesson (optional) - controller boleh pass $nextLesson
  $nextLesson = $nextLesson ?? null;
  $nextUrl = $nextLesson
    ? url("/{$merchant->slug}/app/lesson/{$nextLesson->id}")
    : url("/{$merchant->slug}/app"); // fallback
@endphp

<div class="space-y-4">

  {{-- Header --}}
  <div class="flex items-start justify-between gap-3">
    <div class="min-w-0">
      <div class="text-xs text-gray-500">Lesson</div>
      <h1 class="text-lg font-semibold leading-tight truncate">{{ $lesson->title ?? 'Lesson' }}</h1>
      @if(!empty($lesson->description))
        <div class="text-sm text-gray-600 mt-1">{{ $lesson->description }}</div>
      @endif
    </div>

    <a href="{{ url("/{$merchant->slug}/app") }}"
       class="text-sm text-gray-600 hover:text-gray-900">
      ← Kembali
    </a>
  </div>

  {{-- (Opsional) Video / Materi --}}
  @if(!empty($lesson->video_url))
    <div class="rounded-2xl overflow-hidden border bg-black">
      <video id="lessonVideo" class="w-full" controls playsinline preload="metadata">
        <source src="{{ $lesson->video_url }}" type="video/mp4">
      </video>
    </div>
  @endif

  {{-- Status progress ringkas --}}
  <div class="rounded-2xl border bg-white p-4">
    <div class="flex items-center justify-between">
      <div class="text-sm font-medium text-gray-900">Progress</div>
      <div class="text-xs text-gray-500">
        {{ (float)($progress?->watched_percent ?? 0) }}%
      </div>
    </div>

    <div class="mt-2 h-2 rounded-full bg-gray-100 overflow-hidden">
      <div class="h-full bg-gray-900" style="width: {{ (float)($progress?->watched_percent ?? 0) }}%"></div>
    </div>

    <div class="mt-3 text-xs text-gray-600 space-y-1">
      <div>• Video selesai: <span class="font-medium">{{ $videoDone ? 'Ya' : 'Belum' }}</span></div>
      @if($quizRequired)
        <div>• Quiz lulus: <span class="font-medium" id="quizPassedLabel">{{ $quizDone ? 'Ya' : 'Belum' }}</span></div>
      @else
        <div>• Quiz: <span class="font-medium">Tidak wajib</span></div>
      @endif
    </div>
  </div>

  {{-- QUIZ BLOCK --}}
  @if($quizRequired)
    <div class="rounded-2xl border bg-white p-4 space-y-3">
      <div class="flex items-center justify-between">
        <div class="text-sm font-semibold text-gray-900">Quiz</div>
        <div class="text-xs text-gray-500">Wajib lulus</div>
      </div>

      @if(!$quizFeatureOn)
        <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">
          Fitur quiz sedang <b>nonaktif</b>. Lesson ini terkunci sampai fitur quiz diaktifkan.
        </div>
      @else
        {{-- Start button --}}
        <button id="btnStartQuiz"
          class="w-full rounded-xl bg-gray-900 text-white px-4 py-2.5 text-sm font-medium">
          Mulai Quiz
        </button>

        {{-- Loading / error --}}
        <div id="quizMsg" class="hidden rounded-xl border p-3 text-sm"></div>

        {{-- Quiz container --}}
        <form id="quizForm" class="hidden space-y-4">
          <div id="quizTitle" class="text-sm font-semibold text-gray-900"></div>
          <div id="quizQuestions" class="space-y-4"></div>

          <button type="submit"
            class="w-full rounded-xl bg-blue-600 text-white px-4 py-2.5 text-sm font-medium">
            Submit Jawaban
          </button>

          <div id="quizResult" class="hidden rounded-xl border p-3 text-sm"></div>
        </form>
      @endif
    </div>
  @endif

  {{-- ACTIONS --}}
  <div class="grid grid-cols-2 gap-3">
    <a href="{{ url("/{$merchant->slug}/app") }}"
       class="rounded-xl border bg-white px-4 py-2.5 text-center text-sm font-medium text-gray-700">
      Kembali
    </a>

    <a id="btnNextLesson"
       href="{{ $nextUrl }}"
       data-next-url="{{ $nextUrl }}"
       class="rounded-xl px-4 py-2.5 text-center text-sm font-medium text-white {{ $canProceedServer ? 'bg-emerald-600' : 'bg-gray-400 cursor-not-allowed' }}"
       @if(!$canProceedServer) aria-disabled="true" onclick="event.preventDefault();" @endif>
      {{ $nextLesson ? 'Next Lesson' : 'Selesaikan Lesson' }}
    </a>
  </div>

</div>

{{-- QUIZ JS (minimal, stabil) --}}
@if($quizRequired && ($merchant ?? null) && $merchant->featureEnabled('quiz'))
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
  const btnNext = document.getElementById('btnNextLesson');
  const quizPassedLabel = document.getElementById('quizPassedLabel');

  let quizData = null;
  let quizPassedClient = false;

  function showMsg(text, kind='info'){
    quizMsg.classList.remove('hidden');
    quizMsg.classList.remove('border-amber-200','bg-amber-50','text-amber-900','border-red-200','bg-red-50','text-red-900','border-gray-200','bg-gray-50','text-gray-800');
    if(kind==='warn'){
      quizMsg.classList.add('border-amber-200','bg-amber-50','text-amber-900');
    }else if(kind==='error'){
      quizMsg.classList.add('border-red-200','bg-red-50','text-red-900');
    }else{
      quizMsg.classList.add('border-gray-200','bg-gray-50','text-gray-800');
    }
    quizMsg.textContent = text;
  }

  function hideMsg(){ quizMsg.classList.add('hidden'); }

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

    // kalau auth/session habis, backend akan 401/302
    if(res.status === 401){
      showMsg('Sesi kamu habis. Silakan login lagi.', 'warn');
      return null;
    }

    // kalau bukan JSON valid, biar kelihatan errornya
    const text = await res.text();
    try { return JSON.parse(text); } catch(e){
      showMsg('Response tidak valid (bukan JSON). Cek server log untuk detail.', 'error');
      return null;
    }
  }

  function renderQuiz(data){
    quizData = data;
    quizTitle.textContent = data?.title ? data.title : 'Quiz';

    quizQuestions.innerHTML = '';
    (data?.questions || []).forEach((q, idx) => {
      const wrap = document.createElement('div');
      wrap.className = 'rounded-2xl border p-3';

      const qTitle = document.createElement('div');
      qTitle.className = 'text-sm font-semibold text-gray-900';
      qTitle.textContent = `${idx+1}. ${q.question}`;
      wrap.appendChild(qTitle);

      const optWrap = document.createElement('div');
      optWrap.className = 'mt-3 space-y-2';

      (q.options || []).forEach((o) => {
        const label = document.createElement('label');
        label.className = 'flex items-center gap-2 text-sm text-gray-800 cursor-pointer';

        const input = document.createElement('input');
        input.type = 'radio';
        input.name = `q_${q.id}`;
        input.value = String(o.id);
        input.className = 'h-4 w-4';

        const span = document.createElement('span');
        span.textContent = o.label;

        label.appendChild(input);
        label.appendChild(span);
        optWrap.appendChild(label);
      });

      wrap.appendChild(optWrap);
      quizQuestions.appendChild(wrap);
    });

    quizForm.classList.remove('hidden');
  }

  function collectAnswers(){
    const answers = [];
    (quizData?.questions || []).forEach((q) => {
      const selected = document.querySelector(`input[name="q_${q.id}"]:checked`);
      if(selected){
        answers.push({ question_id: q.id, option_id: Number(selected.value) });
      }
    });
    return answers;
  }

  function setNextEnabled(){
    // jangan bikin bypass: ini cuma UI, backend tetap nge-lock.
    btnNext.classList.remove('bg-gray-400','cursor-not-allowed');
    btnNext.classList.add('bg-emerald-600');
    btnNext.onclick = null;
    btnNext.removeAttribute('aria-disabled');
  }

  btnStart?.addEventListener('click', async () => {
    hideMsg();
    quizResult.classList.add('hidden');

    btnStart.disabled = true;
    btnStart.textContent = 'Memuat...';

    const data = await fetchJson(`${base}/quiz`);
    btnStart.disabled = false;
    btnStart.textContent = 'Mulai Quiz';

    if(!data){
      showMsg('Gagal memuat quiz.', 'error');
      return;
    }

    if(data.message && !data.questions){
      showMsg(data.message, 'warn');
      return;
    }

    renderQuiz(data);
  });

  quizForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideMsg();
    quizResult.classList.add('hidden');

    if(!quizData){
      showMsg('Quiz belum dimuat.', 'warn');
      return;
    }

    const answers = collectAnswers();
    if(answers.length !== (quizData.questions || []).length){
      showMsg('Harap jawab semua pertanyaan dulu.', 'warn');
      return;
    }

    const payload = { answers };

    const res = await fetchJson(`${base}/quiz/submit`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify(payload),
    });

    if(!res){
      showMsg('Gagal submit quiz. Coba refresh halaman.', 'error');
      return;
    }

    // format respons backend bisa kamu sesuaikan: minimal score & is_passed
    const score = res.score ?? res.data?.score ?? 0;
    const passed = !!(res.is_passed ?? res.data?.is_passed ?? false);

    quizResult.classList.remove('hidden');
    quizResult.classList.remove('border-emerald-200','bg-emerald-50','text-emerald-900','border-red-200','bg-red-50','text-red-900');
    if(passed){
      quizResult.classList.add('border-emerald-200','bg-emerald-50','text-emerald-900');
      quizResult.textContent = `✅ Lulus! Skor kamu: ${score}`;
      quizPassedClient = true;
      if(quizPassedLabel) quizPassedLabel.textContent = 'Ya';

      // UI enable tombol lanjut (backend tetap yang mengunci)
      setNextEnabled();
    }else{
      quizResult.classList.add('border-red-200','bg-red-50','text-red-900');
      quizResult.textContent = `❌ Belum lulus. Skor kamu: ${score}. Coba lagi ya.`;
    }
  });

})();
</script>
@endif
@endsection
