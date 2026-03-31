@extends('student.app.layout')

@section('title', $payload['quiz']['title'] ?? 'Kuis')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#4f46e5'; 
    
    $quizData = $payload['quiz'] ?? [];
    $quizTitle = $quizData['title'] ?? 'Kuis';
    $passingScore = $quizData['passing_score'] ?? 70;
    $questions = $payload['questions'] ?? [];
    $totalQuestions = count($questions);

    // URL Navigasi
    $lessonUrl = route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]);
    $courseUrl = route('student.app.course', ['merchant' => $merchant->slug, 'course' => $lesson->module->course_id]);
@endphp

{{-- 
    [OPTIMASI LAYOUT] 
    - pb-48: Padding bawah diperbesar agar konten soal terakhir tidak tertutup tombol yang melayang tinggi.
--}}
<div class="pb-48 relative min-h-screen bg-slate-50" style="--theme: {{ $theme }};">

    {{-- 1. STICKY HEADER (Progress & Meta) --}}
    <div class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-slate-200/60 transition-all duration-300 shadow-sm">
        <div class="px-6 py-4">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-3">
                    <a href="{{ $lessonUrl }}" wire:navigate class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-rose-50 hover:text-rose-500 transition-colors">
                        <x-heroicon-s-x-mark class="w-5 h-5" />
                    </a>
                    <div>
                        <h1 class="text-[14px] font-black text-slate-900 leading-tight truncate max-w-[200px]">
                            {{ $quizTitle }}
                        </h1>
                        <p class="text-[10px] font-medium text-slate-400">
                            Target: <span class="text-slate-600 font-bold">{{ $passingScore }}%</span>
                        </p>
                    </div>
                </div>
                <div class="text-[12px] font-bold text-slate-400">
                    <span id="currentNum" class="text-[var(--theme)] text-[14px]">1</span>/<span class="text-[10px]">{{ $totalQuestions }}</span>
                </div>
            </div>

            {{-- Progress Bar --}}
            <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                <div id="progressBar" class="h-full bg-[var(--theme)] rounded-full transition-all duration-500 ease-out shadow-[0_0_10px_var(--theme)]" style="width: 0%"></div>
            </div>
        </div>
    </div>

    {{-- 2. QUESTION CARDS --}}
    <div class="px-6 mt-6">
        <form id="quizForm">
            @foreach($questions as $index => $q)
                <div class="question-step hidden opacity-0 scale-95 transition-all duration-300 ease-out" id="q_step_{{ $index }}" data-index="{{ $index }}">
                    
                    {{-- Question Text --}}
                    <div class="bg-white p-6 rounded-[28px] shadow-[0_8px_30px_-10px_rgba(0,0,0,0.05)] border border-slate-100 mb-6">
                        <h2 class="text-[16px] font-bold text-slate-800 leading-relaxed">
                            {!! nl2br(e($q['question'])) !!}
                        </h2>
                    </div>
                    
                    {{-- Options List --}}
                    <div class="space-y-3 options-list {{ $q['type'] === 'boolean' ? 'grid grid-cols-2 gap-3 space-y-0' : '' }}">
                        @if($q['type'] === 'short_answer')
                            <textarea name="answers[{{ $q['id'] }}]" rows="3" 
                                class="w-full rounded-[20px] bg-white border border-slate-200 focus:border-[var(--theme)] focus:ring-0 text-[14px] p-4 shadow-sm placeholder:text-slate-400 resize-none transition-all"
                                placeholder="Ketik jawaban Anda di sini..."></textarea>
                        @else
                            @php
                                $options = $q['options'];
                                if (empty($options) && $q['type'] === 'boolean') {
                                    $options = [
                                        ['id' => 'True', 'label' => 'Benar'],
                                        ['id' => 'False', 'label' => 'Salah']
                                    ];
                                }
                            @endphp

                            @if(empty($options) || count($options) === 0)
                                <div class="p-4 rounded-[20px] bg-rose-50 border border-rose-100 text-rose-600 text-xs font-bold text-center">
                                    Opsi jawaban tidak tersedia.
                                </div>
                            @else
                                @foreach($options as $opt)
                                    @php
                                        $optId = is_object($opt) ? ($opt->id ?? $opt->label) : ($opt['id'] ?? $opt['label']);
                                        $optLabel = is_object($opt) ? $opt->label : $opt['label'];
                                        $inputType = $q['type'] === 'multiple_choice' ? 'checkbox' : 'radio';
                                    @endphp
                                    
                                    <label class="option-item group relative flex items-center p-4 rounded-[20px] bg-white border border-slate-200 cursor-pointer transition-all active:scale-[0.98] select-none hover:border-[var(--theme)] hover:shadow-md hover:bg-slate-50"
                                           onclick="selectOption(this, '{{ $q['type'] }}')">
                                        
                                        <input type="{{ $inputType }}" name="answers[{{ $q['id'] }}]{{ $inputType === 'checkbox' ? '[]' : '' }}" 
                                               value="{{ $optId }}" 
                                               class="peer sr-only">
                                        
                                        {{-- Custom Indicator --}}
                                        <div class="w-6 h-6 rounded-full border-2 border-slate-300 peer-checked:border-[var(--theme)] peer-checked:bg-[var(--theme)] flex items-center justify-center transition-all mr-4 shrink-0 group-hover:border-[var(--theme)] relative">
                                            <div class="w-2.5 h-2.5 bg-white rounded-full opacity-0 peer-checked:opacity-100 transition-opacity scale-0 peer-checked:scale-100 duration-200"></div>
                                        </div>

                                        <span class="text-[14px] font-medium text-slate-700 peer-checked:font-bold peer-checked:text-slate-900 flex-1 leading-snug">
                                            {{ $optLabel }}
                                        </span>

                                        {{-- Active Border --}}
                                        <div class="absolute inset-0 rounded-[20px] border-2 border-[var(--theme)] opacity-0 peer-checked:opacity-100 pointer-events-none transition-opacity"></div>
                                    </label>
                                @endforeach
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </form>
    </div>

    {{-- 3. FLOATING ACTION BAR (Raised Position) --}}
    <div class="fixed bottom-[120px] left-0 right-0 px-6 z-30 pointer-events-none">
        <div class="mx-auto max-w-[480px] flex items-center gap-4 pointer-events-auto">
            <button type="button" id="btnPrev" disabled 
                class="w-14 h-14 rounded-full flex items-center justify-center bg-white border border-slate-200 shadow-xl shadow-slate-200/40 text-slate-400 disabled:opacity-50 transition-all active:scale-90 hover:bg-slate-50">
                <x-heroicon-s-arrow-left class="w-6 h-6" />
            </button>
            
            <button type="button" id="btnNext" 
                class="flex-1 h-14 rounded-[28px] bg-[var(--theme)] text-white font-bold text-[14px] shadow-xl shadow-indigo-500/30 flex items-center justify-center gap-2 active:scale-[0.98] transition-all hover:shadow-indigo-500/50 hover:-translate-y-0.5">
                <span>Selanjutnya</span>
                <x-heroicon-s-arrow-right class="w-5 h-5" />
            </button>
        </div>
    </div>

    {{-- 4. CONFIRMATION MODAL --}}
    <div id="confirmModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md opacity-0 transition-opacity duration-300" id="confBackdrop"></div>
        <div class="relative w-full max-w-[320px] bg-white rounded-[32px] p-6 text-center shadow-2xl scale-90 opacity-0 transition-all duration-300 translate-y-4" id="confCard">
            <div class="w-16 h-16 mx-auto rounded-full bg-indigo-50 flex items-center justify-center mb-4 text-indigo-600 shadow-sm border border-indigo-100">
                <x-heroicon-s-paper-airplane class="w-8 h-8 -rotate-12 ml-1 mt-1" />
            </div>
            <h3 class="text-[18px] font-black text-slate-900 mb-2">Kumpulkan Jawaban?</h3>
            <p class="text-[13px] text-slate-500 font-medium leading-relaxed mb-6 px-2">
                Pastikan semua soal sudah terjawab dengan benar sebelum mengirim.
            </p>
            <div class="flex gap-3">
                <button id="btnConfCancel" class="flex-1 py-3.5 rounded-[20px] bg-slate-50 border border-slate-100 text-slate-600 font-bold text-[13px] active:scale-95 transition-all hover:bg-slate-100">
                    Periksa Lagi
                </button>
                <button id="btnConfSubmit" class="flex-1 py-3.5 rounded-[20px] bg-[var(--theme)] text-white font-bold text-[13px] shadow-lg shadow-indigo-500/20 active:scale-95 transition-all hover:opacity-90">
                    Ya, Kirim
                </button>
            </div>
        </div>
    </div>

    {{-- 5. RESULT OVERLAY --}}
    <div id="resultOverlay" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md opacity-0 transition-opacity duration-300" id="resBackdrop"></div>
        <div class="relative w-full max-w-[340px] bg-white rounded-[40px] p-8 text-center shadow-2xl scale-90 opacity-0 transition-all duration-300 translate-y-8" id="resCard">
            <div id="resIconBg" class="w-24 h-24 mx-auto rounded-full flex items-center justify-center mb-6 shadow-xl animate-[bounce_1s_infinite]">
                <div id="resIcon" class="w-12 h-12"></div>
            </div>
            <h2 id="resTitle" class="text-[24px] font-black text-slate-900 leading-none mb-2"></h2>
            <div class="flex items-end justify-center gap-1 mb-4">
                <span id="resScore" class="text-[56px] font-black text-slate-800 leading-none tracking-tighter">0</span>
                <span class="text-[24px] font-bold text-slate-400 mb-2">%</span>
            </div>
            <p id="resMsg" class="text-[13px] text-slate-500 font-medium leading-relaxed px-2 mb-8"></p>
            <button id="resultButton" class="w-full py-4 rounded-[24px] bg-slate-900 text-white font-bold text-[14px] shadow-xl shadow-slate-900/20 active:scale-95 transition-all flex items-center justify-center gap-2">
                <span>Lanjutkan</span>
                <x-heroicon-s-arrow-right class="w-4 h-4" />
            </button>
        </div>
    </div>

</div>

<script>
(function() {
    // --- DATA & CONFIG ---
    const totalQuestions = {{ $totalQuestions }};
    const submitUrl = "{{ route('student.app.lesson.quiz.submit', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}";
    const courseUrl = "{{ $courseUrl }}"; 
    const lessonUrl = "{{ $lessonUrl }}"; 
    const csrfToken = "{{ csrf_token() }}";
    let currentIndex = 0;

    // --- SOUND EFFECTS (Custom URL - Direct & Clean) ---
    const sfx = {
        win: new Audio('https://laundry.matik.id/wp-content/uploads/2025/12/success-340660.mp3'),
        lose: new Audio('https://laundry.matik.id/wp-content/uploads/2025/12/error-mistake-sound-effect-incorrect-answer-437420.mp3')
    };

    // Preload
    sfx.win.load();
    sfx.lose.load();

    // --- AUDIO UNLOCKER ---
    let audioUnlocked = false;
    const unlockAudio = () => {
        if(audioUnlocked) return;
        
        // Pancing browser dengan play & pause instan
        Object.values(sfx).forEach(audio => {
            audio.muted = true;
            const p = audio.play();
            if(p !== undefined) {
                p.then(() => {
                    audio.pause();
                    audio.currentTime = 0;
                    audio.muted = false; // Unmute untuk nanti
                }).catch(() => {});
            }
        });
        
        audioUnlocked = true;
        document.removeEventListener('click', unlockAudio);
        document.removeEventListener('touchstart', unlockAudio);
    };

    // Pasang listener di dokumen untuk memastikan unlock
    document.addEventListener('click', unlockAudio);
    document.addEventListener('touchstart', unlockAudio);


    // --- HELPER: GET ELEMENTS SAFELY ---
    const getEl = (id) => document.getElementById(id);

    // --- HELPER: MODAL ANIMATIONS ---
    function toggleModal(overlayId, backdropId, cardId, show) {
        const overlay = getEl(overlayId);
        const backdrop = getEl(backdropId);
        const card = getEl(cardId);
        
        if(!overlay || !backdrop || !card) return;

        if(show) {
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                card.classList.remove('opacity-0', 'scale-90', 'translate-y-4', 'translate-y-8');
            });
        } else {
            backdrop.classList.add('opacity-0');
            card.classList.add('opacity-0', 'scale-90', 'translate-y-4');
            setTimeout(() => {
                overlay.classList.remove('flex');
                overlay.classList.add('hidden');
            }, 300);
        }
    }

    // --- QUIZ LOGIC ---
    function updateView() {
        const steps = document.querySelectorAll('.question-step');
        const prev = getEl('btnPrev');
        const next = getEl('btnNext');
        const bar = getEl('progressBar');
        const num = getEl('currentNum');

        steps.forEach((el, idx) => {
            if (idx === currentIndex) {
                el.classList.remove('hidden');
                setTimeout(() => el.classList.remove('opacity-0', 'scale-95'), 50);
            } else {
                el.classList.add('opacity-0', 'scale-95');
                setTimeout(() => el.classList.add('hidden'), 200);
            }
        });

        const progress = totalQuestions > 0 ? ((currentIndex + 1) / totalQuestions) * 100 : 0;
        if(bar) bar.style.width = `${progress}%`;
        if(num) num.innerText = currentIndex + 1;

        if(prev) {
            prev.disabled = currentIndex === 0;
            prev.style.opacity = currentIndex === 0 ? '0.5' : '1';
        }
        
        if(next) {
            if (currentIndex === totalQuestions - 1) {
                next.innerHTML = `<span>Selesai</span> <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>`;
                next.className = next.className.replace('bg-[var(--theme)]', 'bg-emerald-600 shadow-emerald-500/30'); 
            } else {
                next.innerHTML = `<span>Selanjutnya</span> <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>`;
                next.className = next.className.replace('bg-emerald-600 shadow-emerald-500/30', 'bg-[var(--theme)]');
            }
        }
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    window.selectOption = function(labelEl, type) {
        const input = labelEl.querySelector('input');
        if (!input) return;
        
        if (type !== 'multiple_choice') {
            const parent = labelEl.closest('.options-list');
            parent.querySelectorAll('.option-item input').forEach(inp => inp.checked = false);
            input.checked = true;
        }
    };

    const btnPrev = getEl('btnPrev');
    const btnNext = getEl('btnNext');

    if(btnPrev) btnPrev.onclick = () => { if (currentIndex > 0) { currentIndex--; updateView(); } };
    
    if(btnNext) btnNext.onclick = () => {
        if (currentIndex < totalQuestions - 1) { 
            currentIndex++; updateView(); 
        } else { 
            toggleModal('confirmModal', 'confBackdrop', 'confCard', true);
        }
    };

    // --- CONFIRMATION HANDLERS ---
    const btnCancel = getEl('btnConfCancel');
    const btnSubmit = getEl('btnConfSubmit');

    if(btnCancel) btnCancel.onclick = () => toggleModal('confirmModal', 'confBackdrop', 'confCard', false);
    
    if(btnSubmit) btnSubmit.onclick = async () => {
        toggleModal('confirmModal', 'confBackdrop', 'confCard', false);
        await submitQuiz();
    };

    async function submitQuiz() {
        const nextBtn = getEl('btnNext');
        if(nextBtn) {
            nextBtn.disabled = true; 
            nextBtn.innerHTML = `<svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;
        }
        
        const form = getEl('quizForm');
        const formData = new FormData(form);
        const answers = {};
        
        for (let [key, value] of formData.entries()) {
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
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ answers: answers })
            });
            const result = await response.json();
            
            if (response.ok) { 
                showResult(result); 
            } else { 
                alert('Gagal: ' + (result.message || 'Error.')); 
                if(nextBtn) nextBtn.disabled = false; 
                updateView(); 
            }
        } catch (error) { 
            console.error(error); 
            alert('Koneksi bermasalah.'); 
            if(nextBtn) nextBtn.disabled = false; 
            updateView();
        }
    }

    function showResult(res) {
        toggleModal('resultOverlay', 'resBackdrop', 'resCard', true);

        const scoreEl = getEl('resScore');
        if(scoreEl) scoreEl.innerText = res.score;
        
        const iconBg = getEl('resIconBg');
        const icon = getEl('resIcon');
        const title = getEl('resTitle');
        const msg = getEl('resMsg');
        const btnRes = getEl('resultButton');

        if (res.is_passed) {
            // Play Success Sound
            sfx.win.currentTime = 0;
            sfx.win.play().catch(e => console.log('Sound blocked', e));

            if(iconBg) iconBg.className = "w-24 h-24 mx-auto rounded-full flex items-center justify-center mb-6 shadow-xl shadow-emerald-200 bg-emerald-100 animate-[bounce_1s_infinite]";
            if(icon) icon.innerHTML = '<svg class="w-12 h-12 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>';
            if(title) { title.innerText = 'Luar Biasa!'; title.className = "text-[24px] font-black text-emerald-600 leading-none mb-2"; }
            if(msg) msg.innerText = 'Selamat! Anda telah menyelesaikan kuis ini dengan baik.';
        } else {
            // Play Fail Sound
            sfx.lose.currentTime = 0;
            sfx.lose.play().catch(e => console.log('Sound blocked', e));

            if(iconBg) iconBg.className = "w-24 h-24 mx-auto rounded-full flex items-center justify-center mb-6 shadow-xl shadow-rose-200 bg-rose-100";
            if(icon) icon.innerHTML = '<svg class="w-12 h-12 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>';
            if(title) { title.innerText = 'Belum Lulus'; title.className = "text-[24px] font-black text-rose-600 leading-none mb-2"; }
            if(msg) msg.innerText = `Skor minimal ${ {{ $passingScore }} }%. Jangan menyerah, pelajari materi lagi ya!`;
        }

        if(btnRes) {
            if (res.course_completed) {
                btnRes.innerHTML = '<span>Ambil Sertifikat</span> <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
                btnRes.onclick = () => window.location.href = courseUrl;
            } else {
                btnRes.innerHTML = '<span>Kembali ke Materi</span> <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>';
                btnRes.onclick = () => window.location.href = lessonUrl;
            }
        }
    }

    // Init View
    if (totalQuestions > 0) {
        updateView();
    } else {
        const f = getEl('quizForm');
        if(f) f.innerHTML = '<div class="p-8 text-center text-slate-400 font-medium">Belum ada soal untuk kuis ini.</div>';
        const next = getEl('btnNext');
        if(next) next.style.display = 'none';
    }

})();
</script>
@endsection