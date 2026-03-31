@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    $data = $payload ?? [];
@endphp

{{-- CSS Inline untuk styling spesifik Quiz --}}
<style>
    /* Transisi Halus */
    .fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
    .fade-enter-from, .fade-leave-to { opacity: 0; }

    /* Custom Checkbox/Radio Colors */
    input[type="radio"]:checked, input[type="checkbox"]:checked {
        background-color: {{ $theme }};
        border-color: {{ $theme }};
        color: white; /* Fallback */
    }
    input[type="radio"]:focus, input[type="checkbox"]:focus {
        --tw-ring-color: {{ $theme }};
    }
</style>

<div class="max-w-2xl mx-auto py-8" x-data="quizApp()">
    
    {{-- HEADER --}}
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $data['quiz']['title'] }}</h1>
            <p class="text-sm text-gray-500 mt-1">
                Target Lulus: <span class="font-semibold text-gray-900">{{ $data['quiz']['passing_score'] }}%</span>
            </p>
        </div>
        <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}" 
           class="text-sm font-medium text-gray-500 hover:text-gray-900 flex items-center gap-1 transition">
            <span>Keluar</span> 
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </a>
    </div>

    {{-- QUIZ CARD --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden relative min-h-[450px] flex flex-col">
        
        {{-- Loading Overlay --}}
        <div x-show="loading" class="absolute inset-0 bg-white/90 z-50 flex items-center justify-center backdrop-blur-sm" style="display: none;">
            <svg class="animate-spin h-10 w-10 text-[{{ $theme }}]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
        </div>

        {{-- STATE: INTRO --}}
        <div x-show="step === 'intro'" class="p-8 text-center flex-1 flex flex-col items-center justify-center">
            <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mb-6 ring-1 ring-gray-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" /></svg>
            </div>
            <h2 class="text-xl font-bold mb-3 text-gray-900">Mulai Kuis</h2>
            <p class="text-gray-500 mb-8 max-w-sm mx-auto leading-relaxed text-sm">
                Terdapat <strong x-text="questions.length"></strong> pertanyaan. <br>
                Jawab dengan teliti, Anda bisa kembali ke soal sebelumnya jika ragu.
            </p>
            <button @click="startQuiz()" class="px-8 py-3 rounded-xl font-bold text-white transition transform hover:scale-105 shadow-lg shadow-[{{ $theme }}]/30" style="background-color: {{ $theme }}">
                Mulai Mengerjakan
            </button>
        </div>

        {{-- STATE: QUESTION --}}
        <div x-show="step === 'question'" class="flex flex-col flex-1" style="display: none;">
            <!-- Progress Bar -->
            <div class="h-1.5 bg-gray-100 w-full">
                <div class="h-full bg-[{{ $theme }}] transition-all duration-500 ease-out" :style="'width: ' + ((currentIndex + 1) / questions.length * 100) + '%'"></div>
            </div>

            <div class="p-6 md:p-8 flex-1 overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wide">
                        Soal <span x-text="currentIndex + 1"></span> / <span x-text="questions.length"></span>
                    </span>
                    <!-- Badge Tipe Soal -->
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded bg-gray-100 text-gray-500 uppercase tracking-wide" x-text="formatType(currentQuestion.type)"></span>
                </div>
                
                <h3 class="text-lg md:text-xl font-bold text-gray-900 mb-8 leading-relaxed" x-text="currentQuestion.question"></h3>

                <div class="space-y-3">
                    {{-- 1. SINGLE CHOICE & BOOLEAN (Radio) --}}
                    <template x-if="['single_choice', 'boolean'].includes(currentQuestion.type)">
                        <div class="space-y-3">
                            <template x-for="opt in currentQuestion.options" :key="opt.id">
                                <label class="flex items-start p-4 border rounded-xl cursor-pointer transition-all duration-200 group relative overflow-hidden" 
                                       :class="answers[currentQuestion.id] === opt.id ? 'border-[{{ $theme }}] ring-1 ring-[{{ $theme }}] bg-gray-50' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'">
                                    <div class="flex items-center h-5">
                                        <input type="radio" :name="'q_' + currentQuestion.id" :value="opt.id" 
                                               @change="setSingleAnswer(currentQuestion.id, opt.id)" 
                                               class="w-5 h-5 text-[{{ $theme }}] border-gray-300 focus:ring-[{{ $theme }}] transition">
                                    </div>
                                    <span class="ml-3 text-gray-700 font-medium group-hover:text-gray-900 text-sm md:text-base leading-snug select-none" x-text="opt.label"></span>
                                </label>
                            </template>
                        </div>
                    </template>

                    {{-- 2. MULTIPLE CHOICE (Checkbox) --}}
                    <template x-if="currentQuestion.type === 'multiple_choice'">
                        <div class="space-y-3">
                            <template x-for="opt in currentQuestion.options" :key="opt.id">
                                <label class="flex items-start p-4 border rounded-xl cursor-pointer transition-all duration-200 group" 
                                       :class="(answers[currentQuestion.id] || []).includes(opt.id) ? 'border-[{{ $theme }}] ring-1 ring-[{{ $theme }}] bg-gray-50' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'">
                                    <div class="flex items-center h-5">
                                        <input type="checkbox" :value="opt.id" 
                                               @change="toggleMultipleAnswer(currentQuestion.id, opt.id)" 
                                               class="w-5 h-5 rounded text-[{{ $theme }}] border-gray-300 focus:ring-[{{ $theme }}] transition">
                                    </div>
                                    <span class="ml-3 text-gray-700 font-medium group-hover:text-gray-900 text-sm md:text-base leading-snug select-none" x-text="opt.label"></span>
                                </label>
                            </template>
                            <p class="text-xs text-gray-500 italic mt-2 ml-1">Pilih satu atau lebih jawaban.</p>
                        </div>
                    </template>

                    {{-- 3. SHORT ANSWER (Input Text) --}}
                    <template x-if="currentQuestion.type === 'short_answer'">
                        <div>
                            <input type="text" 
                                   @input="setShortAnswer(currentQuestion.id, $event.target.value)"
                                   placeholder="Ketik jawaban Anda di sini..."
                                   class="w-full p-4 rounded-xl border border-gray-300 focus:border-[{{ $theme }}] focus:ring-[{{ $theme }}] text-gray-900 font-medium placeholder:text-gray-400 transition shadow-sm">
                            <p class="mt-2 text-xs text-gray-500 ml-1 flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Jawaban tidak peka huruf besar/kecil (case-insensitive).
                            </p>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Navigasi Footer -->
            <div class="p-6 border-t border-gray-100 flex justify-between items-center bg-gray-50/50">
                <button @click="prevQuestion()" x-show="currentIndex > 0" class="text-gray-500 hover:text-gray-900 font-medium text-sm flex items-center gap-1 px-3 py-2 rounded-lg hover:bg-gray-100 transition">
                    &larr; <span class="hidden sm:inline">Sebelumnya</span>
                </button>
                <div x-show="currentIndex === 0"></div>

                <button x-show="currentIndex < questions.length - 1" 
                        @click="nextQuestion()" 
                        class="px-6 py-2.5 rounded-xl bg-gray-900 text-white font-semibold text-sm hover:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed transition shadow-md"
                        :disabled="!hasAnswered(currentQuestion.id)">
                    Selanjutnya &rarr;
                </button>

                <button x-show="currentIndex === questions.length - 1" 
                        @click="submitQuiz()" 
                        class="px-6 py-2.5 rounded-xl text-white font-semibold text-sm shadow-md transition hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
                        style="background-color: {{ $theme }}"
                        :disabled="!hasAnswered(currentQuestion.id)">
                    Selesai & Kumpulkan
                </button>
            </div>
        </div>

        {{-- STATE: RESULT --}}
        <div x-show="step === 'result'" class="p-8 text-center flex-1 flex flex-col items-center justify-center" style="display: none;">
            <template x-if="result.is_passed">
                <div class="animate-fade-in-up">
                    <div class="w-24 h-24 bg-green-100 text-green-600 rounded-full flex items-center justify-center mb-6 mx-auto ring-4 ring-green-50">
                        <svg class="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h2 class="text-3xl font-extrabold text-gray-900 mb-2">Lulus!</h2>
                    <p class="text-gray-600 mb-8 text-lg">
                        Selamat! Skor Anda: <span class="font-bold text-green-600 text-xl" x-text="result.score"></span>
                    </p>
                    <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}" 
                       class="inline-block px-8 py-3 rounded-xl font-bold text-white transition hover:shadow-lg shadow-md" style="background-color: {{ $theme }}">
                        Lanjut Belajar
                    </a>
                </div>
            </template>

            <template x-if="!result.is_passed">
                <div class="animate-fade-in-up">
                    <div class="w-24 h-24 bg-red-100 text-red-600 rounded-full flex items-center justify-center mb-6 mx-auto ring-4 ring-red-50">
                        <svg class="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <h2 class="text-3xl font-extrabold text-gray-900 mb-2">Belum Lulus</h2>
                    <p class="text-gray-600 mb-8 text-lg">
                        Skor: <span class="font-bold text-red-600" x-text="result.score"></span>. 
                        Minimal: <span class="font-semibold text-gray-900" x-text="result.passing_score"></span>.
                    </p>
                    <button @click="location.reload()" class="px-8 py-3 rounded-xl font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition shadow-sm border border-gray-200">
                        Coba Lagi
                    </button>
                </div>
            </template>
        </div>

    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('quizApp', () => ({
            step: 'intro', // intro, question, result
            loading: false,
            questions: @json($data['questions']),
            currentIndex: 0,
            answers: {}, // Stores: {qId: val} (val can be int, array, or string)
            result: {},

            get currentQuestion() { return this.questions[this.currentIndex]; },

            formatType(type) {
                const map = { 'single_choice': 'Pilihan Ganda', 'multiple_choice': 'Banyak Jawaban', 'boolean': 'Benar/Salah', 'short_answer': 'Isian' };
                return map[type] || 'Soal';
            },

            startQuiz() { this.step = 'question'; },

            // --- ANSWER HANDLERS ---
            setSingleAnswer(qId, val) {
                this.answers[qId] = val;
            },
            toggleMultipleAnswer(qId, val) {
                if (!Array.isArray(this.answers[qId])) this.answers[qId] = [];
                const idx = this.answers[qId].indexOf(val);
                if (idx === -1) this.answers[qId].push(val);
                else this.answers[qId].splice(idx, 1);
                
                // Hapus key jika array kosong agar tombol disable aktif
                if (this.answers[qId].length === 0) delete this.answers[qId];
            },
            setShortAnswer(qId, text) {
                if (text.trim() === '') delete this.answers[qId];
                else this.answers[qId] = text;
            },

            // --- VALIDATION ---
            hasAnswered(qId) {
                const ans = this.answers[qId];
                if (Array.isArray(ans)) return ans.length > 0;
                return ans !== undefined && ans !== null && ans !== '';
            },

            // --- NAVIGATION ---
            nextQuestion() {
                if (this.currentIndex < this.questions.length - 1) this.currentIndex++;
            },
            prevQuestion() {
                if (this.currentIndex > 0) this.currentIndex--;
            },

            async submitQuiz() {
                if (!confirm('Yakin ingin mengumpulkan jawaban?')) return;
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
                    if (!res.ok) throw new Error('Network error');
                    this.result = await res.json();
                    this.step = 'result';
                } catch (e) {
                    alert('Gagal mengirim jawaban. Periksa koneksi internet Anda.');
                } finally {
                    this.loading = false;
                }
            }
        }));
    });
</script>
<script src="//unpkg.com/alpinejs" defer></script>
@endsection