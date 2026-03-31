@extends('student.app.layout')

@section('title', 'Mentor AI')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#4f46e5';
    $user = auth()->guard('student')->user();
@endphp

{{-- Main Container --}}
<div class="flex flex-col min-h-screen bg-slate-50" style="--theme: {{ $theme }};">

    {{-- 1. STICKY HEADER (Glassmorphism) --}}
    <div class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-slate-200/60 shadow-sm transition-all duration-300">
        <div class="px-6 py-4 flex items-center justify-between max-w-[480px] mx-auto">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-[var(--theme)] to-indigo-400 flex items-center justify-center shadow-lg shadow-indigo-500/20">
                    <x-heroicon-s-sparkles class="w-6 h-6 text-white" />
                </div>
                <div>
                    <h1 class="text-[16px] font-black text-slate-900 leading-tight">Mentor AI</h1>
                    <div class="flex items-center gap-1.5">
                        <span class="relative flex h-2 w-2">
                          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                          <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span class="text-[11px] font-medium text-slate-500">Online & Siap Bantu</span>
                    </div>
                </div>
            </div>
            
            <a href="{{ route('student.app.home', $merchant->slug) }}" wire:navigate class="p-2 rounded-full bg-slate-100 text-slate-500 hover:bg-rose-50 hover:text-rose-500 transition-colors">
                <x-heroicon-s-x-mark class="w-5 h-5" />
            </a>
        </div>
    </div>

    {{-- 2. CHAT BODY --}}
    {{-- Padding bottom dibesarkan (pb-48) agar konten chat terakhir tidak tertutup input yang melayang tinggi --}}
    <div id="chatBody" class="flex-1 px-5 py-6 space-y-6 pb-48 overflow-y-auto scroll-smooth max-w-[480px] mx-auto w-full">
        
        {{-- Welcome Message --}}
        <div class="flex flex-col items-center justify-center text-center space-y-2 py-6 opacity-70">
            <div class="w-16 h-16 bg-white rounded-2xl shadow-sm border border-slate-100 flex items-center justify-center mb-2">
                <img src="https://ui-avatars.com/api/?name=AI&background=random" class="w-12 h-12 rounded-xl" alt="AI">
            </div>
            <p class="text-[13px] font-medium text-slate-500 max-w-[260px]">
                Halo <strong>{{ explode(' ', $user->name)[0] }}</strong>! 👋 <br>
                Saya asisten pintar {{ $merchant->name }}. Tanyakan apa saja tentang materi belajar.
            </p>
        </div>

        {{-- History Log --}}
        @foreach($history as $log)
            {{-- User Bubble --}}
            <div class="flex justify-end animate-[fadeIn_0.3s_ease-out]">
                <div class="max-w-[85%] bg-[var(--theme)] text-white px-5 py-3 rounded-[24px] rounded-tr-sm shadow-md shadow-indigo-500/10 text-[14px] leading-relaxed">
                    {{ $log->question }}
                </div>
            </div>

            {{-- AI Bubble --}}
            <div class="flex justify-start gap-3 animate-[fadeIn_0.3s_ease-out]">
                <div class="w-8 h-8 rounded-full bg-white border border-slate-100 shadow-sm flex items-center justify-center shrink-0 mt-auto mb-1">
                    <x-heroicon-s-sparkles class="w-4 h-4 text-[var(--theme)]" />
                </div>
                <div class="max-w-[85%] bg-white border border-slate-100 text-slate-700 px-5 py-4 rounded-[24px] rounded-tl-sm shadow-sm text-[14px] leading-relaxed">
                    {!! nl2br(e($log->answer)) !!}
                    @if($log->is_grounded)
                        <div class="mt-2 pt-2 border-t border-slate-50 flex items-center gap-1.5 text-[10px] font-bold text-emerald-600">
                            <x-heroicon-s-check-badge class="w-3.5 h-3.5" />
                            <span>Terverifikasi dari Materi</span>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach

        {{-- Typing Indicator (Hidden by default) --}}
        <div id="typingIndicator" class="hidden flex justify-start gap-3">
            <div class="w-8 h-8 rounded-full bg-white border border-slate-100 shadow-sm flex items-center justify-center shrink-0 mt-auto mb-1">
                <x-heroicon-s-sparkles class="w-4 h-4 text-[var(--theme)]" />
            </div>
            <div class="bg-white border border-slate-100 px-4 py-3 rounded-[24px] rounded-tl-sm shadow-sm flex items-center gap-1">
                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-bounce"></span>
                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-bounce [animation-delay:0.2s]"></span>
                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-bounce [animation-delay:0.4s]"></span>
            </div>
        </div>

    </div>

    {{-- 3. INPUT AREA (FLOATING HIGH) --}}
    {{-- 
        Perubahan: 
        1. Posisi dinaikkan ke 'bottom-[100px]' agar jauh di atas Nav Bar.
        2. Menghapus 'border-t' penuh agar terlihat floating (mengambang).
        3. Background diubah menjadi transparan (pointer-events-none pada container) agar tidak menutupi klik di area kosong.
    --}}
    <div class="fixed bottom-[100px] left-0 right-0 z-50 px-4 pointer-events-none">
        <div class="max-w-[480px] mx-auto flex gap-2 items-end pointer-events-auto">
            {{-- Input Box --}}
            {{-- 
               Perbaikan Border: 
               - Menghapus 'focus-within:ring-2' agar tidak ada double border/outline.
               - Hanya menggunakan 'focus-within:border-[var(--theme)]' dan shadow halus.
            --}}
            <div class="flex-1 bg-white rounded-[24px] border border-slate-200 shadow-xl shadow-slate-200/50 focus-within:border-[var(--theme)] focus-within:shadow-[var(--theme)]/20 focus-within:shadow-lg transition-all duration-300">
                <textarea id="promptInput" rows="1" placeholder="Tulis pertanyaan..." 
                    class="w-full bg-transparent border-0 focus:ring-0 text-[14px] px-5 py-3.5 max-h-[120px] resize-none placeholder:text-slate-400 leading-relaxed"
                    oninput="this.style.height = ''; this.style.height = Math.min(this.scrollHeight, 120) + 'px'"></textarea>
            </div>
            
            {{-- Send Button --}}
            <button id="sendButton" class="w-12 h-12 rounded-full bg-[var(--theme)] text-white shadow-xl shadow-indigo-500/30 flex items-center justify-center active:scale-90 transition-all disabled:opacity-50 disabled:scale-100 hover:shadow-indigo-500/50 hover:-translate-y-1">
                <x-heroicon-s-paper-airplane class="w-5 h-5 -ml-0.5 mt-0.5 -rotate-45" />
            </button>
        </div>
    </div>

</div>

<script>
(function() {
    const chatBody = document.getElementById('chatBody');
    const promptInput = document.getElementById('promptInput');
    const sendButton = document.getElementById('sendButton');
    const typingIndicator = document.getElementById('typingIndicator');
    const processUrl = "{{ route('student.chatbot.process', $merchant->slug) }}";
    const csrfToken = "{{ csrf_token() }}";

    // Auto scroll function
    const scrollToBottom = () => {
        chatBody.scrollTo({ top: chatBody.scrollHeight, behavior: 'smooth' });
    };

    // 1. ADD MESSAGE TO UI
    function appendMessage(sender, text, isGrounded = false, animate = false) {
        const wrapper = document.createElement('div');
        wrapper.className = `flex ${sender === 'user' ? 'justify-end' : 'justify-start gap-3'} mb-6`;
        
        let contentHtml = '';
        
        if (sender === 'user') {
            contentHtml = `
                <div class="max-w-[85%] bg-[var(--theme)] text-white px-5 py-3 rounded-[24px] rounded-tr-sm shadow-md shadow-indigo-500/10 text-[14px] leading-relaxed animate-[slideInUp_0.3s_ease-out]">
                    ${text.replace(/\n/g, '<br>')}
                </div>`;
        } else {
            // AI Bubble Structure
            const groundedHtml = isGrounded 
                ? `<div class="mt-2 pt-2 border-t border-slate-50 flex items-center gap-1.5 text-[10px] font-bold text-emerald-600 animate-[fadeIn_0.5s_ease-out]">
                     <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                     <span>Terverifikasi dari Materi</span>
                   </div>` 
                : '';

            contentHtml = `
                <div class="w-8 h-8 rounded-full bg-white border border-slate-100 shadow-sm flex items-center justify-center shrink-0 mt-auto mb-1">
                    <svg class="w-4 h-4 text-[var(--theme)]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" /></svg>
                </div>
                <div class="max-w-[85%] bg-white border border-slate-100 text-slate-700 px-5 py-4 rounded-[24px] rounded-tl-sm shadow-sm text-[14px] leading-relaxed relative">
                    <div class="ai-content"></div>
                    ${groundedHtml}
                </div>`;
        }

        wrapper.innerHTML = contentHtml;
        
        // Insert before typing indicator
        chatBody.insertBefore(wrapper, typingIndicator);
        
        if (sender === 'ai' && animate) {
            // Typewriter Effect
            const container = wrapper.querySelector('.ai-content');
            typeWriter(container, text);
        } else if (sender === 'ai') {
            wrapper.querySelector('.ai-content').innerHTML = text.replace(/\n/g, '<br>');
            scrollToBottom();
        } else {
            scrollToBottom();
        }
    }

    // 2. TYPEWRITER EFFECT
    function typeWriter(element, text) {
        let i = 0;
        const speed = 15; // Kecepatan mengetik (ms)
        
        // Proses teks agar <br> bekerja
        const formattedText = text.replace(/\n/g, '<br>');
        
        // Kita gunakan HTML parsing sederhana untuk efek ketik per-karakter tapi aman tag
        // Untuk kestabilan dan kecepatan, kita akan insert per chunk/kata
        const words = formattedText.split(' ');
        element.innerHTML = '';
        
        function typeLoop() {
            if (i < words.length) {
                element.innerHTML += words[i] + ' ';
                i++;
                scrollToBottom();
                setTimeout(typeLoop, speed + (Math.random() * 20)); // Sedikit variasi agar natural
            }
        }
        typeLoop();
    }

    // 3. SEND MESSAGE LOGIC
    async function sendMessage() {
        const prompt = promptInput.value.trim();
        if (!prompt) return;

        // UI Updates
        appendMessage('user', prompt);
        promptInput.value = '';
        promptInput.style.height = 'auto';
        promptInput.disabled = true;
        sendButton.disabled = true;
        
        // Show Typing Indicator
        typingIndicator.classList.remove('hidden');
        typingIndicator.classList.add('flex');
        scrollToBottom();

        try {
            const res = await fetch(processUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ prompt })
            });

            // Hide Typing Indicator
            typingIndicator.classList.add('hidden');
            typingIndicator.classList.remove('flex');

            const result = await res.json();

            if (res.ok && result.status === 'success') {
                appendMessage('ai', result.answer, result.is_grounded, true); // Enable Typewriter
            } else {
                appendMessage('ai', 'Maaf, terjadi kesalahan saat memproses pesan Anda.');
            }

        } catch (error) {
            typingIndicator.classList.add('hidden');
            appendMessage('ai', 'Koneksi gagal. Silakan coba lagi.');
        } finally {
            promptInput.disabled = false;
            sendButton.disabled = false;
            promptInput.focus();
        }
    }

    // Events
    sendButton.addEventListener('click', sendMessage);
    promptInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Initial Scroll
    document.addEventListener('DOMContentLoaded', scrollToBottom);
})();
</script>
@endsection