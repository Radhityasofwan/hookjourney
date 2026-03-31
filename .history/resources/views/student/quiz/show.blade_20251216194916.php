@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    if (! ($merchant->featureEnabled('pwa_branding') ?? false)) { $theme = '#111827'; }
    elseif ($branding && $branding->theme_color) { $theme = $branding->theme_color; }
    
    $quizData = $payload['quiz'] ?? [];
    $quizTitle = $quizData['title'] ?? 'Kuis';
    $passingScore = $quizData['passing_score'] ?? 70;
    $questions = $payload['questions'] ?? [];
    $totalQuestions = count($questions);

    // URL untuk kembali ke lesson (sebagai fallback default)
    $lessonUrl = route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
    
    // URL Course (untuk redirect jika Course Selesai)
    $courseUrl = route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]);
@endphp

<style>
    :root { --primary: {{ $theme }}; }
    .quiz-container { max-width: 700px; margin: 0 auto; padding-bottom: 6rem; }
    .quiz-header { position: sticky; top: 0; background: #fff; z-index: 30; padding: 1rem 0; border-bottom: 1px solid #f3f4f6; margin-bottom: 1.5rem; }
    .progress-bar-bg { height: 6px; background: #e5e7eb; border-radius: 99px; overflow: hidden; margin-top: 0.5rem; }
    .progress-bar-fill { height: 100%; background: var(--primary); width: 0%; transition: width 0.3s ease; }
    
    .q-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
    .q-text { font-size: 1.1rem; font-weight: 600; color: #111827; margin-bottom: 1.5rem; line-height: 1.5; white-space: pre-wrap; }
    
    .options-list { display: flex; flex-direction: column; gap: 0.75rem; }
    
    .option-item { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; border: 1px solid #d1d5db; border-radius: 0.75rem; cursor: pointer; transition: all 0.2s; background: #fff; user-select: none; }
    .option-item:hover { border-color: var(--primary); background: #f9fafb; }
    .option-item.selected { border-color: var(--primary); background: #eff6ff; box-shadow: 0 0 0 1px var(--primary); }
    
    .options-list.boolean { flex-direction: row; gap: 1rem; }
    .options-list.boolean .option-item { flex: 1; justify-content: center; font-weight: bold; text-align: center; }

    .option-radio, .option-checkbox { width: 1.25rem; height: 1.25rem; accent-color: var(--primary); }
    .text-answer-input { width: 100%; padding: 1rem; border: 1px solid #d1d5db; border-radius: 0.75rem; font-size: 1rem; outline: none; transition: border-color 0.2s; }
    .text-answer-input:focus { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(0,0,0,0.05); }
    
    .quiz-footer { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; border-top: 1px solid #e5e7eb; padding: 1rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.05); z-index: 40; }
    .btn { padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer; border: none; font-size: 0.9rem; transition: opacity 0.2s; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-secondary { background: #f3f4f6; color: #374151; }
    .btn:disabled { opacity: 0.5; cursor: not-allowed; background: #e5e7eb; color: #9ca3af; }
    
    #resultOverlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 50; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
    .result-card { background: #fff; width: 90%; max-width: 400px; padding: 2rem; border-radius: 1.5rem; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
    .result-icon { width: 80px; height: 80px; margin: 0 auto 1.5rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
    .result-icon.pass { background: #dcfce7; color: #166534; }
    .result-icon.fail { background: #fee2e2; color: #991b1b; }
    .result-score { font-size: 3rem; font-weight: 800; line-height: 1; margin-bottom: 0.5rem; }
    svg { width: 100%; height: 100%; } 
</style>

<div class="quiz-container">
    <div class="quiz-header">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
            <div>
                <h1 style="font-size: 1.1rem; font-weight: 700; margin:0;">{{ $quizTitle }}</h1>
                <span style="font-size: 0.8rem; color: #6b7280;">Target: {{ $passingScore }}%</span>
            </div>
            <a href="{{ $lessonUrl }}" style="color: #ef4444; font-size: 0.85rem; font-weight: 600; text-decoration: none;">Keluar</a>
        </div>
        <div class="progress-bar-bg"><div id="progressBar" class="progress-bar-fill"></div></div>
        <div style="text-align: right; font-size: 0.75rem; color: #6b7280; margin-top: 6px;">Soal <span id="currentNum">1</span> / {{ $totalQuestions }}</div>
    </div>

    <form id="quizForm">
        @foreach($questions as $index => $q)
            <div class="q-card question-step" id="q_step_{{ $index }}" style="{{ $index > 0 ? 'display:none;' : '' }}" data-index="{{ $index }}">
                <div class="q-text">{{ ($index + 1) }}. {!! nl2br(e($q['question'])) !!}</div>
                
                <div class="options-list {{ $q['type'] === 'boolean' ? 'boolean' : '' }}">
                    @if($q['type'] === 'short_answer')
                        <input type="text" name="answers[{{ $q['id'] }}]" class="text-answer-input" placeholder="Ketik jawaban Anda..." autocomplete="off">
                    @else
                        @php
                            $options = $q['options'];
                            if (empty($options) && $q['type'] === 'boolean') {
                                // Inject default boolean options sebagai ARRAY agar konsisten
                                $options = [
                                    ['id' => 'True', 'label' => 'Benar'],
                                    ['id' => 'False', 'label' => 'Salah']
                                ];
                            }
                        @endphp

                        @if(empty($options) || count($options) === 0)
                            <div style="color: #ef4444; font-style: italic; background: #fee2e2; padding: 1rem; border-radius: 0.5rem;">Opsi tidak tersedia.</div>
                        @else
                            @foreach($options as $opt)
                                @php
                                    $optId = is_object($opt) ? ($opt->id ?? $opt->label) : ($opt['id'] ?? $opt['label']);
                                    $optLabel = is_object($opt) ? $opt->label : $opt['label'];
                                @endphp
                                <label class="option-item" onclick="selectOption(this, '{{ $q['type'] }}')">
                                    @if($q['type'] === 'multiple_choice')
                                        <input type="checkbox" name="answers[{{ $q['id'] }}][]" value="{{ $optId }}" class="option-checkbox">
                                    @else
                                        <input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $optId }}" class="option-radio">
                                    @endif
                                    <span style="flex: 1; font-size: 0.95rem;">{{ $optLabel }}</span>
                                </label>
                            @endforeach
                        @endif
                    @endif
                </div>
            </div>
        @endforeach
    </form>
</div>

<div class="quiz-footer">
    <button type="button" id="btnPrev" class="btn btn-secondary" disabled>Sebelumnya</button>
    <button type="button" id="btnNext" class="btn btn-primary">Selanjutnya</button>
</div>

<div id="resultOverlay">
    <div class="result-card">
        <div id="resIcon" class="result-icon"></div>
        <div id="resTitle" style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;"></div>
        <div class="result-score"><span id="resScore">0</span><span style="font-size: 1.5rem; color: #9ca3af;">%</span></div>
        <p id="resMsg" style="color: #6b7280; margin-bottom: 1.5rem;"></p>
        <button id="resultButton" onclick="window.location.href='{{ $lessonUrl }}'" class="btn btn-primary" style="width: 100%;">Kembali ke Materi</button>
    </div>
</div>

<script>
    const totalQuestions = {{ $totalQuestions }};
    let currentIndex = 0;
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    const progressBar = document.getElementById('progressBar');
    const currentNum = document.getElementById('currentNum');
    const quizForm = document.getElementById('quizForm');
    const submitUrl = "{{ route('student.app.lesson.quiz.submit', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";
    
    // URL Course dan Lesson dari PHP
    const courseUrl = "{{ route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]) }}"; 
    const lessonUrl = "{{ $lessonUrl }}"; 
    const csrfToken = "{{ csrf_token() }}";

    function updateView() {
        document.querySelectorAll('.question-step').forEach((el, idx) => {
            el.style.display = idx === currentIndex ? 'block' : 'none';
        });
        const progress = totalQuestions > 0 ? ((currentIndex + 1) / totalQuestions) * 100 : 0;
        if(progressBar) progressBar.style.width = progress + '%';
        if(currentNum) currentNum.innerText = currentIndex + 1;
        btnPrev.disabled = currentIndex === 0;
        btnNext.innerText = currentIndex === totalQuestions - 1 ? 'Selesai & Kumpulkan' : 'Selanjutnya';
    }

    window.selectOption = function(labelEl, type) {
        const input = labelEl.querySelector('input');
        if (!input) return;
        if (type !== 'multiple_choice') {
            const parent = labelEl.closest('.options-list');
            parent.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
            labelEl.classList.add('selected');
            input.checked = true;
        } else {
            setTimeout(() => {
                if(input.checked) labelEl.classList.add('selected');
                else labelEl.classList.remove('selected');
            }, 0);
        }
    }

    btnPrev.addEventListener('click', () => { if (currentIndex > 0) { currentIndex--; updateView(); } });
    btnNext.addEventListener('click', async () => {
        if (currentIndex < totalQuestions - 1) { currentIndex++; updateView(); } 
        else { if(confirm('Apakah Anda yakin ingin mengumpulkan jawaban?')) { await submitQuiz(); } }
    });

    async function submitQuiz() {
        btnNext.disabled = true; btnNext.innerText = 'Mengirim...';
        const formData = new FormData(quizForm);
        const answers = {};
        for (let [key, value] of formData.entries()) {
            const match = key.match(/answers\[(\d+)\]/);
            if (match) {
                const qId = match[1];
                if (key.includes('[]')) { if (!answers[qId]) answers[qId] = []; answers[qId].push(value); } 
                else { answers[qId] = value; }
            }
        }
        try {
            const response = await fetch(submitUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ answers: answers })
            });
            const result = await response.json();
            if (response.ok) { showResult(result); } 
            else { alert('Gagal mengirim: ' + (result.message || 'Error.')); btnNext.disabled = false; btnNext.innerText = 'Selesai & Kumpulkan'; }
        } catch (error) { console.error(error); alert('Koneksi bermasalah.'); btnNext.disabled = false; btnNext.innerText = 'Selesai & Kumpulkan'; }
    }

    function showResult(res) {
        document.getElementById('resultOverlay').style.display = 'flex';
        document.getElementById('resScore').innerText = res.score;
        const icon = document.getElementById('resIcon');
        const title = document.getElementById('resTitle');
        const msg = document.getElementById('resMsg');
        const resultButton = document.getElementById('resultButton'); // Ambil tombol hasil

        // Logic Kuis Lulus/Gagal
        if (res.is_passed) {
            icon.className = 'result-icon pass';
            icon.innerHTML = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>';
            title.innerText = 'Lulus!'; title.style.color = '#166534'; msg.innerText = 'Selamat! Anda lulus kuis ini.';
        } else {
            icon.className = 'result-icon fail';
            icon.innerHTML = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>';
            title.innerText = 'Belum Lulus'; title.style.color = '#991b1b'; msg.innerText = `Minimal skor ${res.passing_score}%. Coba lagi.`;
        }

        // [FIX UTAMA] Redirect ke Course jika Course Selesai
        if (res.course_completed) {
            resultButton.innerText = 'Lihat Hasil Akhir & Beri Ulasan';
            resultButton.onclick = () => {
                // Redirect ke Course, Course.blade.php akan memicu modal review
                window.location.href = courseUrl; 
            };
        } else {
            // Default: Kembali ke Lesson
            resultButton.innerText = 'Kembali ke Materi';
            resultButton.onclick = () => {
                window.location.href = lessonUrl;
            };
        }
    }

    if (totalQuestions > 0) updateView();
    else { document.querySelector('.quiz-container').innerHTML = '<div style="text-align:center;padding:2rem;color:#6b7280;">Belum ada soal.</div>'; document.querySelector('.quiz-footer').style.display = 'none'; }
</script>
@endsection