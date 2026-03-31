@extends('student.app.layout')

@section('content')
@php
    // --- LOGIC WARNA SESUAI PwaManifestController ---
    // 1. Ambil data branding
    $branding = $merchant->branding;

    // 2. Cek apakah merchant punya akses fitur Custom Branding
    // (Penting: agar merchant yang tidak beli add-on branding tidak bisa ganti warna)
    $hasCustomBranding = $merchant->featureEnabled('pwa_branding');

    // 3. Default Values (Fallback ke #111827 sesuai Controller)
    $theme = '#111827'; 

    // 4. Override jika punya akses & data ada
    if ($hasCustomBranding && $branding) {
        $theme = $branding->theme_color ?: $theme;
    }
    
    // --- DATA KUIS ---
    $quizTitle = $payload['quiz']['title'] ?? 'Kuis';
    $passingScore = $payload['quiz']['passing_score'] ?? 70;
    $questions = $payload['questions'] ?? [];
    $totalQuestions = count($questions);
@endphp

<style>
    :root { 
        --primary: {{ $theme }}; 
    }
    .quiz-container { max-width: 700px; margin: 0 auto; padding-bottom: 5rem; /* Tambah padding bawah agar tidak ketutup footer */ }
    
    /* Progress Bar */
    .quiz-header { position: sticky; top: 0; background: #fff; z-index: 30; padding: 1rem 0; border-bottom: 1px solid #f3f4f6; margin-bottom: 1.5rem; }
    .progress-bar-bg { height: 6px; background: #e5e7eb; border-radius: 99px; overflow: hidden; margin-top: 0.5rem; }
    .progress-bar-fill { height: 100%; background: var(--primary); width: 0%; transition: width 0.3s ease; }

    /* Question Card */
    .q-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
    .q-text { font-size: 1.1rem; font-weight: 600; color: #111827; margin-bottom: 1.5rem; line-height: 1.5; }
    
    /* Options */
    .option-item { 
        display: flex; align-items: center; gap: 0.75rem; 
        padding: 1rem; border: 1px solid #d1d5db; border-radius: 0.75rem; 
        margin-bottom: 0.75rem; cursor: pointer; transition: all 0.2s; 
        background: #fff;
    }
    .option-item:hover { border-color: var(--primary); background: #f9fafb; }
    .option-item.selected { border-color: var(--primary); background: #eff6ff; box-shadow: 0 0 0 1px var(--primary); }
    
    /* Inputs */
    .option-radio, .option-checkbox { width: 1.25rem; height: 1.25rem; accent-color: var(--primary); }
    
    /* Footer */
    .quiz-footer { 
        position: fixed; bottom: 0; left: 0; right: 0; 
        background: #fff; border-top: 1px solid #e5e7eb; padding: 1rem; 
        display: flex; justify-content: space-between; align-items: center; 
        box-shadow: 0 -4px 6px -1px rgba(0,0,0,0.05); 
        z-index: 40; /* Z-index tinggi agar di atas bottom nav app */
    }
    
    .btn { padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer; border: none; font-size: 0.9rem; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-secondary { background: #f3f4f6; color: #374151; }
    .btn:disabled { opacity: 0.5; cursor: not-allowed; background: #9ca3af; color: #e5e7eb; }

    /* Result Overlay */
    #resultOverlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 50; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
    .result-card { background: #fff; width: 90%; max-width: 400px; padding: 2rem; border-radius: 1.5rem; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
    .result-icon { width: 80px; height: 80px; margin: 0 auto 1.5rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
    .result-icon.pass { background: #dcfce7; color: #166534; }
    .result-icon.fail { background: #fee2e2; color: #991b1b; }
    .result-score { font-size: 3rem; font-weight: 800; line-height: 1; margin-bottom: 0.5rem; }
    
    /* Helper icons styling to prevent huge icons */
    svg { width: 100%; height: 100%; } 
</style>

<div class="quiz-container">
    {{-- Header --}}
    <div class="quiz-header">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
            <div>
                <h1 style="font-size: 1.25rem; font-weight: 700;">{{ $quizTitle }}</h1>
                <span style="font-size: 0.8rem; color: #6b7280;">Target Lulus: {{ $passingScore }}%</span>
            </div>
            <a href="{{ url()->previous() }}" style="color: #ef4444; font-size: 0.9rem; font-weight: 500; text-decoration: none;">Keluar</a>
        </div>
        
        <div class="progress-bar-bg">
            <div id="progressBar" class="progress-bar-fill"></div>
        </div>
        <div style="text-align: right; font-size: 0.75rem; color: #6b7280; margin-top: 4px;">
            Soal <span id="currentNum">1</span> dari {{ $totalQuestions }}
        </div>
    </div>

    {{-- Question Container --}}
    <form id="quizForm">
        @foreach($questions as $index => $q)
            <div class="q-card question-step" id="q_step_{{ $index }}" style="{{ $index > 0 ? 'display:none;' : '' }}" data-index="{{ $index }}">
                <div class="q-text">{!! nl2br(e($q['question'])) !!}</div>
                
                <div class="options-list">
                    @foreach($q['options'] as $opt)
                        <label class="option-item" onclick="selectOption(this, '{{ $q['type'] }}')">
                            @if($q['type'] === 'multiple_choice')
                                <input type="checkbox" name="answers[{{ $q['id'] }}][]" value="{{ $opt['id'] }}" class="option-checkbox">
                            @else
                                <input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $opt['id'] }}" class="option-radio">
                            @endif
                            <span style="flex: 1;">{{ $opt['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </form>
</div>

{{-- Footer Nav --}}
<div class="quiz-footer">
    <button type="button" id="btnPrev" class="btn btn-secondary" disabled>Sebelumnya</button>
    <button type="button" id="btnNext" class="btn btn-primary">Selanjutnya</button>
</div>

{{-- Result Modal --}}
<div id="resultOverlay">
    <div class="result-card">
        <div id="resIcon" class="result-icon"></div>
        <div id="resTitle" style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;"></div>
        <div class="result-score"><span id="resScore">0</span><span style="font-size: 1.5rem; color: #9ca3af;">%</span></div>
        <p id="resMsg" style="color: #6b7280; margin-bottom: 1.5rem;"></p>
        <button onclick="window.location.href='{{ url()->previous() }}'" class="btn btn-primary" style="width: 100%;">Kembali ke Materi</button>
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
    const csrfToken = "{{ csrf_token() }}";

    function updateView() {
        // Show active question
        document.querySelectorAll('.question-step').forEach((el, idx) => {
            el.style.display = idx === currentIndex ? 'block' : 'none';
        });

        // Update Progress
        const progress = ((currentIndex + 1) / totalQuestions) * 100;
        progressBar.style.width = progress + '%';
        currentNum.innerText = currentIndex + 1;

        // Button States
        btnPrev.disabled = currentIndex === 0;
        btnNext.innerText = currentIndex === totalQuestions - 1 ? 'Selesai & Kumpulkan' : 'Selanjutnya';
    }

    // Handle Option Styling (Highlight selected)
    window.selectOption = function(labelEl, type) {
        const input = labelEl.querySelector('input');
        
        if (type !== 'multiple_choice') {
            // Radio: Clear siblings
            const parent = labelEl.closest('.options-list');
            parent.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
            labelEl.classList.add('selected');
        } else {
            // Checkbox: Toggle
            // Need small timeout because click triggers before input change propagation
            setTimeout(() => {
                if(input.checked) labelEl.classList.add('selected');
                else labelEl.classList.remove('selected');
            }, 10);
        }
    }

    // Navigation
    btnPrev.addEventListener('click', () => {
        if (currentIndex > 0) {
            currentIndex--;
            updateView();
        }
    });

    btnNext.addEventListener('click', async () => {
        if (currentIndex < totalQuestions - 1) {
            currentIndex++;
            updateView();
        } else {
            // SUBMIT
            await submitQuiz();
        }
    });

    async function submitQuiz() {
        btnNext.disabled = true;
        btnNext.innerText = 'Mengirim...';

        // Collect Data Form manually to handle arrays correctly if needed
        const formData = new FormData(quizForm);
        const data = {};
        
        // Convert FormData to JSON structure expected by Controller
        // Controller expects: { answers: { qId: val, qId2: [val1, val2] } }
        const answers = {};
        for (let [key, value] of formData.entries()) {
            // key format: answers[123] or answers[123][]
            const match = key.match(/answers\[(\d+)\]/);
            if (match) {
                const qId = match[1];
                if (key.includes('[]')) {
                    if (!answers[qId]) answers[qId] = [];
                    answers[qId].push(value);
                } else {
                    answers[qId] = value;
                }
            }
        }

        try {
            const response = await fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ answers: answers })
            });

            const result = await response.json();

            if (response.ok) {
                showResult(result);
            } else {
                alert('Terjadi kesalahan: ' + (result.message || 'Gagal mengirim jawaban.'));
                btnNext.disabled = false;
                btnNext.innerText = 'Selesai & Kumpulkan';
            }
        } catch (error) {
            alert('Gagal terhubung ke server.');
            btnNext.disabled = false;
            btnNext.innerText = 'Selesai & Kumpulkan';
        }
    }

    function showResult(res) {
        const overlay = document.getElementById('resultOverlay');
        const icon = document.getElementById('resIcon');
        const title = document.getElementById('resTitle');
        const score = document.getElementById('resScore');
        const msg = document.getElementById('resMsg');

        overlay.style.display = 'flex';
        score.innerText = res.score;

        if (res.is_passed) {
            icon.className = 'result-icon pass';
            icon.innerHTML = '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:40px;height:40px;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>';
            title.innerText = 'Lulus!';
            title.style.color = '#166534';
            msg.innerText = 'Selamat! Anda telah memenuhi standar kelulusan.';
        } else {
            icon.className = 'result-icon fail';
            icon.innerHTML = '<svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:40px;height:40px;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>';
            title.innerText = 'Belum Lulus';
            title.style.color = '#991b1b';
            msg.innerText = `Skor minimal adalah ${res.passing_score}%. Silakan coba lagi.`;
        }
    }

    // Init
    updateView();
</script>
@endsection