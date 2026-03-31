@php
  $merchantSlug = $merchant->slug ?? '';
  $quizUrl = url("/{$merchantSlug}/app/lesson/{$lesson->id}/quiz");
  $quizSubmitUrl = url("/{$merchantSlug}/app/lesson/{$lesson->id}/quiz/submit");

  // kalau controller lesson kamu sudah ngirim nextUrl, pakai itu. kalau belum, fallback ke app home.
  $nextUrl = $nextUrl ?? url("/{$merchantSlug}/app");
  $alreadyPassed = (bool) ($progress?->quiz_passed_at ?? false);
@endphp

<section class="mt-4 border rounded-lg overflow-hidden">
  <div class="px-3 py-2 bg-gray-50 border-b flex items-center justify-between">
    <div class="font-semibold">Quiz</div>
    <div class="text-xs text-gray-600">
      Status:
      <span id="quizStatusText" class="font-medium">
        {{ $alreadyPassed ? 'Lulus' : 'Belum' }}
      </span>
    </div>
  </div>

  <div class="p-3">
    {{-- RESULT BOX --}}
    <div id="quizResultBox" class="hidden mb-3 rounded-md border p-3 text-sm"></div>

    {{-- START BUTTON --}}
    <div id="quizStartWrap" class="{{ $alreadyPassed ? 'hidden' : '' }}">
      <button
        type="button"
        id="quizStartBtn"
        class="w-full px-4 py-2 rounded-md bg-gray-900 text-white"
      >
        Mulai Quiz
      </button>
      <p class="text-xs text-gray-500 mt-2">
        Setelah lulus, tombol Next/Selesaikan akan aktif.
      </p>
    </div>

    {{-- QUIZ FORM --}}
    <form id="quizForm" class="hidden">
      <div id="quizTitle" class="font-semibold mb-2"></div>

      <div id="quizQuestions" class="space-y-4"></div>

      <button
        type="submit"
        id="quizSubmitBtn"
        class="mt-4 w-full px-4 py-2 rounded-md bg-blue-600 text-white disabled:opacity-50"
        disabled
      >
        Submit Jawaban
      </button>

      <button
        type="button"
        id="quizCancelBtn"
        class="mt-2 w-full px-4 py-2 rounded-md border"
      >
        Batal
      </button>
    </form>

    {{-- FALLBACK NEXT BUTTON (kalau di page kamu belum ada tombol next, ini bisa dipakai) --}}
    <a
      href="{{ $nextUrl }}"
      id="lessonNextBtnFallback"
      data-next-lesson
      class="mt-4 w-full inline-flex items-center justify-center px-4 py-2 rounded-md bg-green-600 text-white disabled:opacity-50 pointer-events-none opacity-50"
      aria-disabled="true"
    >
      Selesaikan Lesson / Next Lesson
    </a>

    <p class="text-xs text-gray-500 mt-2">
      Catatan: walau tombol aktif, backend tetap yang menentukan boleh lanjut atau tidak.
    </p>
  </div>
</section>

<script>
(function(){
  const quizUrl = @json($quizUrl);
  const quizSubmitUrl = @json($quizSubmitUrl);
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const alreadyPassed = @json($alreadyPassed);

  const startWrap = document.getElementById('quizStartWrap');
  const startBtn  = document.getElementById('quizStartBtn');

  const form = document.getElementById('quizForm');
  const titleEl = document.getElementById('quizTitle');
  const questionsEl = document.getElementById('quizQuestions');

  const submitBtn = document.getElementById('quizSubmitBtn');
  const cancelBtn = document.getElementById('quizCancelBtn');

  const resultBox = document.getElementById('quizResultBox');
  const statusText = document.getElementById('quizStatusText');

  // tombol next: dukung beberapa id yang mungkin sudah ada di page kamu
  const nextBtnCandidates = [
    document.querySelector('[data-next-lesson]'),     // fallback dari partial ini / atau tombol kamu kalau kamu pakai atribut ini
    document.getElementById('lessonNextBtn'),
    document.getElementById('nextLessonBtn'),
    document.getElementById('completeLessonBtn'),
  ].filter(Boolean);

  function setNextEnabled(enabled) {
    nextBtnCandidates.forEach(el => {
      if (!el) return;

      // kalau itu <button>
      if (el.tagName === 'BUTTON') {
        el.disabled = !enabled;
        el.classList.toggle('opacity-50', !enabled);
      }

      // kalau itu <a>
      if (el.tagName === 'A') {
        if (enabled) {
          el.classList.remove('pointer-events-none','opacity-50');
          el.removeAttribute('aria-disabled');
        } else {
          el.classList.add('pointer-events-none','opacity-50');
          el.setAttribute('aria-disabled','true');
        }
      }
    });
  }

  function showResult(type, html) {
    resultBox.classList.remove('hidden');
    resultBox.classList.remove('border-green-200','bg-green-50','text-green-900','border-red-200','bg-red-50','text-red-900','border-amber-200','bg-amber-50','text-amber-900');

    if (type === 'success') resultBox.classList.add('border-green-200','bg-green-50','text-green-900');
    if (type === 'danger')  resultBox.classList.add('border-red-200','bg-red-50','text-red-900');
    if (type === 'warn')    resultBox.classList.add('border-amber-200','bg-amber-50','text-amber-900');

    resultBox.innerHTML = html;
  }

  function resetQuizUI() {
    form.classList.add('hidden');
    questionsEl.innerHTML = '';
    titleEl.textContent = '';
    submitBtn.disabled = true;
  }

  async function fetchQuiz() {
    const res = await fetch(quizUrl, {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
    });

    if (res.status === 401) {
      showResult('warn', 'Kamu belum login. Silakan refresh / login ulang.');
      return null;
    }

    if (!res.ok) {
      const txt = await res.text();
      showResult('danger', 'Gagal load quiz. (' + res.status + ')<br><small class="break-all">' + (txt || '') + '</small>');
      return null;
    }

    return await res.json();
  }

  function renderQuiz(payload) {
    titleEl.textContent = payload?.quiz?.title || 'Quiz';

    const questions = payload?.questions || [];
    if (!questions.length) {
      showResult('warn', 'Quiz tidak memiliki pertanyaan.');
      return;
    }

    const html = questions.map((q, idx) => {
      const opts = q.options || [];
      const optHtml = opts.map(opt => `
        <label class="flex items-start gap-2 p-2 border rounded-md">
          <input type="radio"
            name="q_${q.id}"
            value="${opt.id}"
            class="mt-1"
            required
          />
          <span class="text-sm">${escapeHtml(opt.label)}</span>
        </label>
      `).join('');

      return `
        <div class="space-y-2">
          <div class="font-medium text-sm">${idx+1}. ${escapeHtml(q.question)}</div>
          <div class="space-y-2">${optHtml}</div>
        </div>
      `;
    }).join('');

    questionsEl.innerHTML = html;
    submitBtn.disabled = false;
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replaceAll('&','&amp;')
      .replaceAll('<','&lt;')
      .replaceAll('>','&gt;')
      .replaceAll('"','&quot;')
      .replaceAll("'","&#039;");
  }

  async function submitQuiz(answers) {
    const res = await fetch(quizSubmitUrl, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
      },
      credentials: 'same-origin',
      body: JSON.stringify({ answers }),
    });

    if (res.status === 401) {
      showResult('warn', 'Kamu belum login. Silakan refresh / login ulang.');
      return null;
    }

    if (res.status === 419) {
      showResult('warn', 'CSRF expired (419). Refresh halaman, lalu coba lagi.');
      return null;
    }

    if (!res.ok) {
      const txt = await res.text();
      showResult('danger', 'Submit gagal. (' + res.status + ')<br><small class="break-all">' + (txt || '') + '</small>');
      return null;
    }

    return await res.json();
  }

  // INIT
  setNextEnabled(alreadyPassed); // kalau sudah lulus dari server, tombol next langsung aktif

  startBtn?.addEventListener('click', async () => {
    resultBox.classList.add('hidden');

    startBtn.disabled = true;
    startBtn.classList.add('opacity-50');

    const payload = await fetchQuiz();

    startBtn.disabled = false;
    startBtn.classList.remove('opacity-50');

    if (!payload) return;

    startWrap.classList.add('hidden');
    form.classList.remove('hidden');

    renderQuiz(payload);
  });

  cancelBtn?.addEventListener('click', () => {
    resetQuizUI();
    startWrap.classList.remove('hidden');
  });

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();

    // kumpulkan jawaban
    const answers = {};
    const inputs = form.querySelectorAll('input[type="radio"]:checked');
    inputs.forEach(inp => {
      const qid = inp.name.replace('q_', '');
      answers[qid] = parseInt(inp.value, 10);
    });

    submitBtn.disabled = true;
    submitBtn.classList.add('opacity-50');

    const result = await submitQuiz(answers);

    submitBtn.disabled = false;
    submitBtn.classList.remove('opacity-50');

    if (!result) return;

    const passed = !!result.is_passed;
    const score = result.score ?? 0;
    const passing = result.passing_score ?? 0;

    if (passed) {
      statusText.textContent = 'Lulus';
      showResult('success', `<div class="font-semibold">✅ Lulus!</div><div>Skor: <b>${score}</b> (minimal ${passing})</div>`);
      resetQuizUI();
      setNextEnabled(true);
    } else {
      statusText.textContent = 'Belum';
      showResult('danger', `<div class="font-semibold">❌ Belum lulus</div><div>Skor: <b>${score}</b> (minimal ${passing})</div><div class="text-xs mt-2">Coba ulangi quiz.</div>`);
      // biarkan form tetap tampil untuk perbaiki pilihan
    }
  });
})();
</script>
