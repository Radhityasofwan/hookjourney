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
    <div class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-slate-200/60 transition-all duration-300">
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
                <div id="progressBar" class="h-full bg-[var(--theme)] rounded-full transition-all duration-500 ease-out" style="width: 0%"></div>
            </div>
        </div>
    </div>

    {{-- 2. QUESTION CARDS --}}
    <div class="px-6 mt-6">
        <form id="quizForm">
            @foreach($questions as $index => $q)
                <div class="question-step hidden opacity-0 transition-opacity duration-300" id="q_step_{{ $index }}" data-index="{{ $index }}">
                    
                    {{-- Question Text --}}
                    <div class="bg-white p-6 rounded-[28px] shadow-[0_4px_20px_-12px_rgba(0,0,0,0.06)] border border-slate-100 mb-6">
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
                                    
                                    <label class="option-item group relative flex items-center p-4 rounded-[20px] bg-white border border-slate-200 cursor-pointer transition-all active:scale-[0.98] select-none hover:border-[var(--theme)] hover:shadow-md"
                                           onclick="selectOption(this, '{{ $q['type'] }}')">
                                        
                                        <input type="{{ $inputType }}" name="answers[{{ $q['id'] }}]{{ $inputType === 'checkbox' ? '[]' : '' }}" 
                                               value="{{ $optId }}" 
                                               class="peer sr-only">
                                        
                                        {{-- Custom Radio/Checkbox Indicator --}}
                                        <div class="w-5 h-5 rounded-full border-2 border-slate-300 peer-checked:border-[var(--theme)] peer-checked:bg-[var(--theme)] flex items-center justify-center transition-all mr-4 shrink-0 group-hover:border-[var(--theme)]">
                                            <div class="w-2 h-2 bg-white rounded-full opacity-0 peer-checked:opacity-100 transition-opacity"></div>
                                        </div>

                                        <span class="text-[14px] font-medium text-slate-700 peer-checked:font-bold peer-checked:text-slate-900 flex-1">
                                            {{ $optLabel }}
                                        </span>

                                        {{-- Active State BG (Visual Enhancement) --}}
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
                <x-heroicon-s-arrow-left class="w-5 h-5" />
            </button>
            
            <button type="button" id="btnNext" 
                class="flex-1 h-14 rounded-[28px] bg-[var(--theme)] text-white font-bold text-[14px] shadow-xl shadow-indigo-500/30 flex items-center justify-center gap-2 active:scale-[0.98] transition-all hover:shadow-indigo-500/50 hover:-translate-y-0.5">
                <span>Selanjutnya</span>
                <x-heroicon-s-arrow-right class="w-4 h-4" />
            </button>
        </div>
    </div>

    {{-- 4. CONFIRMATION MODAL --}}
    <div id="confirmModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md opacity-0 transition-opacity duration-300" id="confBackdrop"></div>
        <div class="relative w-full max-w-[320px] bg-white rounded-[32px] p-6 text-center shadow-2xl scale-95 opacity-0 transition-all duration-300 translate-y-4" id="confCard">
            <div class="w-16 h-16 mx-auto rounded-full bg-indigo-50 flex items-center justify-center mb-4 text-indigo-600">
                <x-heroicon-s-paper-airplane class="w-8 h-8 -rotate-12 ml-1 mt-1" />
            </div>
            <h3 class="text-[18px] font-black text-slate-900 mb-2">Kumpulkan Jawaban?</h3>
            <p class="text-[13px] text-slate-500 font-medium leading-relaxed mb-6 px-2">
                Pastikan semua soal sudah terjawab dengan benar sebelum mengirim.
            </p>
            <div class="flex gap-3">
                <button id="btnConfCancel" class="flex-1 py-3 rounded-[18px] bg-slate-100 text-slate-600 font-bold text-[13px] active:scale-95 transition-all hover:bg-slate-200">
                    Periksa Lagi
                </button>
                <button id="btnConfSubmit" class="flex-1 py-3 rounded-[18px] bg-[var(--theme)] text-white font-bold text-[13px] shadow-lg active:scale-95 transition-all hover:opacity-90">
                    Ya, Kirim
                </button>
            </div>
        </div>
    </div>

    {{-- 5. RESULT OVERLAY --}}
    <div id="resultOverlay" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md opacity-0 transition-opacity duration-300" id="resBackdrop"></div>
        <div class="relative w-full max-w-[340px] bg-white rounded-[40px] p-8 text-center shadow-2xl scale-90 opacity-0 transition-all duration-300 translate-y-8" id="resCard">
            <div id="resIconBg" class="w-24 h-24 mx-auto rounded-full flex items-center justify-center mb-6 shadow-lg animate-[bounce_1s_infinite]">
                <div id="resIcon" class="w-10 h-10"></div>
            </div>
            <h2 id="resTitle" class="text-[24px] font-black text-slate-900 leading-none mb-2"></h2>
            <div class="flex items-end justify-center gap-1 mb-4">
                <span id="resScore" class="text-[48px] font-black text-slate-800 leading-none tracking-tighter">0</span>
                <span class="text-[20px] font-bold text-slate-400 mb-1.5">%</span>
            </div>
            <p id="resMsg" class="text-[13px] text-slate-500 font-medium leading-relaxed px-2 mb-8"></p>
            <button id="resultButton" class="w-full py-4 rounded-[24px] bg-slate-900 text-white font-bold text-[14px] shadow-xl active:scale-95 transition-all">
                Lanjutkan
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

    // --- SOUND EFFECTS (With Preload) ---
    // Menggunakan CDN yang stabil
    const sfx = {
        success: new Audio('https://assets.mixkit.co/active_storage/sfx/1435/1435-preview.mp3'),
        fail: new Audio('https://assets.mixkit.co/active_storage/sfx/2572/2572-preview.mp3')
    };

    // Fungsi 'Pemanasan' Audio: Membuka kunci autoplay pada interaksi pertama user
    function unlockAudio() {
        Object.values(sfx).forEach(audio => {
            audio.load();      // Preload
            audio.muted = true; // Mute agar tidak kaget
            const playPromise = audio.play(); // Coba play
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    audio.pause(); // Langsung pause
                    audio.currentTime = 0; // Reset
                    audio.muted = false; // Unmute untuk nanti
                }).catch(error => {
                    // Autoplay belum diizinkan, abaikan
                });
            }
        });
        // Lepas listener setelah satu kali klik
        document.removeEventListener('click', unlockAudio);
        document.removeEventListener('touchstart', unlockAudio);
    }
    // Pasang listener di dokumen
    document.addEventListener('click', unlockAudio);
    document.addEventListener('touchstart', unlockAudio);


    // --- ELEMENTS ---
    const els = {
        prev: document.getElementById('btnPrev'),
        next: document.getElementById('btnNext'),
        bar: document.getElementById('progressBar'),
        num: document.getElementById('currentNum'),
        form: document.getElementById('quizForm'),
        steps: document.querySelectorAll('.question-step'),
        
        // Confirmation Modal
        confModal: document.getElementById('confirmModal'),
        confBackdrop: document.getElementById('confBackdrop'),
        confCard: document.getElementById('confCard'),
        btnConfCancel: document.getElementById('btnConfCancel'),
        btnConfSubmit: document.getElementById('btnConfSubmit'),
        
        // Result
        overlay: document.getElementById('resultOverlay'),
        backdrop: document.getElementById('resBackdrop'),
        card: document.getElementById('resCard'),
        iconBg: document.getElementById('resIconBg'),
        icon: document.getElementById('resIcon'),
        title: document.getElementById('resTitle'),
        score: document.getElementById('resScore'),
        msg: document.getElementById('resMsg'),
        btnRes: document.getElementById('resultButton')
    };

    // --- HELPER: MODAL ANIMATIONS ---
    function toggleModal(modal, backdrop, card, show) {
        if (!modal) return;
        if (show) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                card.classList.remove('opacity-0', 'scale-95', 'translate-y-4');
            });
        } else {
            backdrop.classList.add('opacity-0');
            card.classList.add('opacity-0', 'scale-95', 'translate-y-4');
            setTimeout(() => {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }, 300);
        }
    }

    // --- LOGIC ---
    function updateView() {
        els.steps.forEach((el, idx) => {
            if (idx === currentIndex) {
                el.classList.remove('hidden');
                setTimeout(() => el.classList.remove('opacity-0'), 50);
            } else {
                el.classList.add('opacity-0');
                setTimeout(() => el.classList.add('hidden'), 300);
            }
        });

        const progress = totalQuestions > 0 ? ((currentIndex + 1) / totalQuestions) * 100 : 0;
        els.bar.style.width = `${progress}%`;
        els.num.innerText = currentIndex + 1;

        els.prev.disabled = currentIndex === 0;
        els.prev.style.opacity = currentIndex === 0 ? '0.5' : '1';
        
        if (currentIndex === totalQuestions - 1) {
            els.next.innerHTML = `<span>Selesai</span> <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>`;
            els.next.className = els.next.className.replace('bg-[var(--theme)]', 'bg-emerald-500 shadow-emerald-500/30'); 
        } else {
            els.next.innerHTML = `<span>Selanjutnya</span> <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>`;
            els.next.className = els.next.className.replace('bg-emerald-500 shadow-emerald-500/30', 'bg-[var(--theme)]');
        }
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    window.selectOption = function(labelEl, type) {
        const input = labelEl.querySelector('input');
        if (!input) return;
        
        if (type !== 'multiple_choice') {
            const parent = labelEl.closest('.options-list');
            parent.querySelectorAll('.option-item input').forEach(inp => {
                inp.checked = false;
            });
            input.checked = true;
        }
    };

    els.prev.onclick = () => { if (currentIndex > 0) { currentIndex--; updateView(); } };
    
    // --- TRIGGER CONFIRMATION ---
    els.next.onclick = () => {
        if (currentIndex < totalQuestions - 1) { 
            currentIndex++; updateView(); 
        } else { 
            toggleModal(els.confModal, els.confBackdrop, els.confCard, true);
        }
    };

    // --- CONFIRMATION HANDLERS ---
    els.btnConfCancel.onclick = () => toggleModal(els.confModal, els.confBackdrop, els.confCard, false);
    
    els.btnConfSubmit.onclick = async () => {
        toggleModal(els.confModal, els.confBackdrop, els.confCard, false);
        await submitQuiz();
    };

    async function submitQuiz() {
        els.next.disabled = true; 
        els.next.innerHTML = `<svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;
        
        const formData = new FormData(els.form);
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
                els.next.disabled = false; 
                updateView(); 
            }
        } catch (error) { 
            console.error(error); 
            alert('Koneksi bermasalah.'); 
            els.next.disabled = false; 
            updateView();
        }
    }

    function showResult(res) {
        toggleModal(els.overlay, els.backdrop, els.card, true);

        els.score.innerText = res.score;
        
        if (res.is_passed) {
            // Play Success Sound (Force Play)
            try {
                sfx.success.currentTime = 0;
                let playPromise = sfx.success.play();
                if (playPromise !== undefined) {
                    playPromise.catch(error => { console.log('Autoplay prevented'); });
                }
            } catch (e) {}

            els.iconBg.className = "w-24 h-24 mx-auto rounded-full flex items-center justify-center mb-6 shadow-xl shadow-emerald-200 bg-emerald-100 animate-[bounce_1s_infinite]";
            els.icon.innerHTML = '<svg class="w-10 h-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>';
            els.title.innerText = 'Luar Biasa!';
            els.title.className = "text-[24px] font-black text-emerald-600 leading-none mb-2";
            els.msg.innerText = 'Selamat! Anda telah menyelesaikan kuis ini dengan baik.';
        } else {
            // Play Fail Sound
            try {
                sfx.fail.currentTime = 0;
                let playPromise = sfx.fail.play();
                if (playPromise !== undefined) {
                    playPromise.catch(error => { console.log('Autoplay prevented'); });
                }
            } catch (e) {}

            els.iconBg.className = "w-24 h-24 mx-auto rounded-full flex items-center justify-center mb-6 shadow-xl shadow-rose-200 bg-rose-100";
            els.icon.innerHTML = '<svg class="w-10 h-10 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>';
            els.title.innerText = 'Belum Lulus';
            els.title.className = "text-[24px] font-black text-rose-600 leading-none mb-2";
            els.msg.innerText = `Skor minimal ${ {{ $passingScore }} }%. Jangan menyerah, pelajari materi lagi ya!`;
        }

        if (res.course_completed) {
            els.btnRes.innerText = 'Beri Ulasan & Sertifikat';
            els.btnRes.onclick = () => window.location.href = courseUrl;
        } else {
            els.btnRes.innerText = 'Kembali ke Materi';
            els.btnRes.onclick = () => window.location.href = lessonUrl;
        }
    }

    if (totalQuestions > 0) {
        updateView();
    } else {
        document.querySelector('#quizForm').innerHTML = '<div class="p-8 text-center text-slate-400 font-medium">Belum ada soal untuk kuis ini.</div>';
        els.next.style.display = 'none';
    }

})();
</script>
@endsection