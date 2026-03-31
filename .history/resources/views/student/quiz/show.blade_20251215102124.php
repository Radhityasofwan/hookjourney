@extends('student.app.layout')

@section('content')
@php
    // --- DATA PREPARATION ---
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    
    // Hitung RGB untuk keperluan transparansi warna
    $hex = ltrim($theme, '#');
    $r = hexdec(substr($hex,0,2)); $g = hexdec(substr($hex,2,2)); $b = hexdec(substr($hex,4,2));
    $themeRgb = "$r, $g, $b";

    $data = $payload ?? [];
@endphp

{{-- CSS Inline untuk gaya konsisten --}}
<style>
    :root {
        --primary: {{ $theme }};
        --primary-rgb: {{ $themeRgb }};
        --bg-soft: #f9fafb;
        --border-color: #e5e7eb;
        --text-main: #111827;
        --text-muted: #6b7280;
    }

    /* Container */
    .quiz-container {
        max-width: 700px;
        margin: 0 auto;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--text-main);
        padding-top: 2rem;
    }

    /* Header */
    .quiz-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    .quiz-title { font-size: 1.5rem; font-weight: 800; line-height: 1.2; margin-bottom: 0.25rem; }
    .quiz-meta { font-size: 0.875rem; color: var(--text-muted); }
    .btn-close {
        font-size: 0.875rem; font-weight: 500; color: var(--text-muted); 
        text-decoration: none; padding: 0.5rem 1rem; border-radius: 99px;
        background: #fff; border: 1px solid var(--border-color);
        transition: all 0.2s;
    }
    .btn-close:hover { background: var(--bg-soft); color: var(--text-main); }

    /* Card Wrapper */
    .quiz-card {
        background: #fff;
        border-radius: 1.5rem;
        box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
        overflow: hidden;
        min-height: 450px;
        display: flex;
        flex-direction: column;
        position: relative;
    }

    /* Progress Bar */
    .progress-track { height: 6px; background: #f3f4f6; width: 100%; }
    .progress-fill { height: 100%; background: var(--primary); transition: width 0.4s ease; }

    /* Content Area */
    .quiz-body { flex: 1; padding: 2rem; display: flex; flex-direction: column; justify-content: center; }
    
    /* Intro State */
    .intro-box { text-align: center; max-width: 400px; margin: 0 auto; }
    .intro-icon { 
        width: 80px; height: 80px; background: var(--bg-soft); color: var(--primary);
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
        margin: 0 auto 1.5rem;
    }

    /* Question State */
    .question-badge {
        display: inline-block; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.05em;
        text-transform: uppercase; color: var(--text-muted); margin-bottom: 1rem;
    }
    .question-text { font-size: 1.25rem; font-weight: 700; line-height: 1.5; margin-bottom: 2rem; }
    
    .option-label {
        display: flex; align-items: center; padding: 1rem 1.25rem; margin-bottom: 0.75rem;
        border: 2px solid var(--border-color); border-radius: 1rem; cursor: pointer;
        transition: all 0.2s; font-weight: 500;
    }
    .option-label:hover { border-color: #d1d5db; background: var(--bg-soft); }
    .option-label.selected {
        border-color: var(--primary); background: rgba(var(--primary-rgb), 0.05);
        color: var(--primary);
    }
    .option-radio {
        appearance: none; width: 1.25rem; height: 1.25rem; border: 2px solid #d1d5db;
        border-radius: 50%; margin-right: 1rem; display: grid; place-content: center;
        transition: all 0.2s;
    }
    .option-radio::before {
        content: ""; width: 0.65rem; height: 0.65rem; border-radius: 50%;
        background: var(--primary); transform: scale(0); transition: 0.1s transform ease-in-out;
    }
    .option-label.selected .option-radio { border-color: var(--primary); }
    .option-label.selected .option-radio::before { transform: scale(1); }

    /* Footer Navigation */
    .quiz-footer {
        padding: 1.5rem 2rem; border-top: 1px solid var(--border-color);
        background: #fdfdfd; display: flex; justify-content: space-between; align-items: center;
    }

    /* Buttons */
    .btn {
        padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.95rem;
        border: none; cursor: pointer; transition: all 0.2s;
    }
    .btn-primary {
        background: var(--primary); color: #fff;
        box-shadow: 0 4px 6px -1px rgba(var(--primary-rgb), 0.3);
    }
    .btn-primary:hover:not(:disabled) { filter: brightness(110%); transform: translateY(-1px); }
    .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
    
    .btn-text { background: transparent; color: var(--text-muted); }
    .btn-text:hover { color: var(--text-main); }

    /* Results */
    .result-score { font-size: 3rem; font-weight: 800; color: var(--primary); margin: 0.5rem 0; }
    .result-pass { color: #059669; }
    .result-fail { color: #dc2626; }

    /* Loader */
    .loader-overlay {
        position: absolute; inset: 0; background: rgba(255,255,255,0.9); backdrop-filter: blur(2px);
        z-index: 50; display: flex; align-items: center; justify-content: center;
    }
</style>

<div class="quiz-container" x-data="quizApp()">
    
    {{-- HEADER --}}
    <div class="quiz-header">
        <div>
            <h1 class="quiz-title">{{ $data['quiz']['title'] }}</h1>
            <p class="quiz-meta">Min. Lulus: {{ $data['quiz']['passing_score'] }}%</p>
        </div>
        <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}" class="btn-close">
            &times; Keluar
        </a>
    </div>

    {{-- MAIN CARD --}}
    <div class="quiz-card">
        
        {{-- Loading Overlay --}}
        <div x-show="loading" class="loader-overlay" style="display: none;">
            <svg class="animate-spin" style="width: 3rem; height: 3rem; color: var(--primary);" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>

        {{-- SCENE 1: INTRO --}}
        <div x-show="step === 'intro'" class="quiz-body">
            <div class="intro-box">
                <div class="intro-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                    </svg>
                </div>
                <h2 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem;">Sudah Bersedia?</h2>
                <p style="color: var(--text-muted); margin-bottom: 2rem;">
                    Terdapat <strong x-text="questions.length"></strong> soalan dalam kuiz ini. Pastikan anda menjawab dengan teliti untuk lulus.
                </p>
                <button @click="startQuiz()" class="btn btn-primary" style="width: 100%;">
                    Mula Sekarang
                </button>
            </div>
        </div>

        {{-- SCENE 2: QUESTIONS --}}
        <div x-show="step === 'question'" style="display: none; height: 100%; flex-direction: column;">
            {{-- Progress Bar --}}
            <div class="progress-track">
                <div class="progress-fill" :style="'width: ' + ((currentIndex + 1) / questions.length * 100) + '%'"></div>
            </div>

            <div class="quiz-body" style="justify-content: flex-start;">
                <div class="question-badge">
                    Soalan <span x-text="currentIndex + 1"></span> / <span x-text="questions.length"></span>
                </div>
                
                <h3 class="question-text" x-text="currentQuestion.question"></h3>

                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <template x-for="opt in currentQuestion.options" :key="opt.id">
                        <label class="option-label" :class="answers[currentQuestion.id] === opt.id ? 'selected' : ''">
                            <input type="radio" :name="'q_' + currentQuestion.id" :value="opt.id" 
                                   @change="selectAnswer(currentQuestion.id, opt.id)" 
                                   class="option-radio">
                            <span x-text="opt.label"></span>
                        </label>
                    </template>
                </div>
            </div>

            {{-- Footer Nav --}}
            <div class="quiz-footer">
                <button @click="prevQuestion()" x-show="currentIndex > 0" class="btn btn-text">
                    &larr; Sebelum
                </button>
                <div x-show="currentIndex === 0"></div> {{-- Spacer --}}

                <button x-show="currentIndex < questions.length - 1" 
                        @click="nextQuestion()" 
                        class="btn btn-primary"
                        :disabled="!answers[currentQuestion.id]">
                    Seterusnya &rarr;
                </button>

                <button x-show="currentIndex === questions.length - 1" 
                        @click="submitQuiz()" 
                        class="btn btn-primary"
                        :disabled="!answers[currentQuestion.id]">
                    Hantar Jawapan
                </button>
            </div>
        </div>

        {{-- SCENE 3: RESULT --}}
        <div x-show="step === 'result'" class="quiz-body" style="display: none; text-align: center;">
            <div x-show="result.is_passed">
                <div class="intro-icon" style="background: #ecfdf5; color: #059669;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h2 style="font-size: 1.5rem; font-weight: 700;">Tahniah, Anda Lulus!</h2>
                <div class="result-score result-pass" x-text="result.score + '%'"></div>
                <p style="color: var(--text-muted); margin-bottom: 2rem;">Markah Lulus: <span x-text="result.passing_score + '%'"></span></p>
                
                <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}" 
                   class="btn btn-primary" style="width: 100%; display: inline-block; text-decoration: none;">
                    Seterusnya &rarr;
                </a>
            </div>

            <div x-show="!result.is_passed">
                <div class="intro-icon" style="background: #fef2f2; color: #dc2626;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <h2 style="font-size: 1.5rem; font-weight: 700;">Belum Lulus</h2>
                <div class="result-score result-fail" x-text="result.score + '%'"></div>
                <p style="color: var(--text-muted); margin-bottom: 2rem;">
                    Anda memerlukan <strong><span x-text="result.passing_score"></span>%</strong> untuk lulus. Sila cuba lagi.
                </p>
                
                <button @click="window.location.reload()" class="btn btn-text" style="width: 100%; background: #f3f4f6; color: var(--text-main);">
                    Cuba Lagi
                </button>
            </div>
        </div>

    </div>
</div>

{{-- Alpine.js Logic --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('quizApp', () => ({
            step: 'intro', // States: intro, question, result
            loading: false,
            questions: @json($data['questions']),
            currentIndex: 0,
            answers: {},
            result: {},

            get currentQuestion() {
                return this.questions[this.currentIndex];
            },

            startQuiz() {
                this.step = 'question';
            },

            selectAnswer(qId, optId) {
                this.answers[qId] = optId;
            },

            nextQuestion() {
                if (this.currentIndex < this.questions.length - 1) {
                    this.currentIndex++;
                }
            },

            prevQuestion() {
                if (this.currentIndex > 0) {
                    this.currentIndex--;
                }
            },

            async submitQuiz() {
                if (!confirm('Adakah anda pasti mahu menghantar jawapan?')) return;

                this.loading = true;
                try {
                    const res = await fetch("{{ route('student.app.lesson.quiz.submit', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ answers: this.answers })
                    });

                    if (!res.ok) throw new Error('Gagal menghantar');

                    this.result = await res.json();
                    this.step = 'result';
                } catch (e) {
                    alert('Berlaku ralat rangkaian. Sila cuba lagi.');
                } finally {
                    this.loading = false;
                }
            }
        }));
    });
</script>
<script src="//unpkg.com/alpinejs" defer></script>
@endsection