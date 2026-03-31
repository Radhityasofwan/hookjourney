@extends('student.app.layout')

@section('content')
@php
    $themeColor = $merchant->branding->theme_color ?? '#4f46e5';
    $user = auth()->guard('student')->user();
@endphp

<style>
    :root { --primary: {{ $themeColor }}; }
    .chat-container { max-width: 700px; margin: 0 auto; display: flex; flex-direction: column; height: 85vh; border-radius: 1rem; overflow: hidden; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    .chat-header { padding: 1rem; background: var(--primary); color: white; font-weight: 700; display: flex; align-items: center; justify-content: space-between; }
    .chat-body { flex-grow: 1; overflow-y: auto; padding: 1rem; background: #f9fafb; scroll-behavior: smooth; }
    .chat-input { padding: 1rem; border-top: 1px solid #e5e7eb; display: flex; gap: 0.5rem; background: #fff; }
    
    .message { max-width: 85%; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.75rem; line-height: 1.4; font-size: 0.9rem; white-space: pre-wrap; } /* Tambah pre-wrap untuk format */
    .message.user { background: var(--primary); color: white; margin-left: auto; border-top-right-radius: 0; }
    .message.ai { background: #e5e7eb; color: #1f2937; margin-right: auto; border-top-left-radius: 0; }
    
    .typing-indicator { color: #6b7280; font-style: italic; padding: 0.5rem 1rem; font-size: 0.8rem; }
    /* Icon diubah menjadi KB Tag untuk Local Grounding */
    .grounded-tag { font-size: 0.65rem; color: #10b981; margin-top: 5px; display: block; font-weight: 600; } 
</style>

<div class="chat-container">
    <div class="chat-header">
        MentorBot AI Assistant
        <a href="{{ route('student.app.home', $merchant->slug) }}" style="font-size: 0.8rem; text-decoration: none; opacity: 0.8;">&times; Tutup</a>
    </div>

    <div id="chatBody" class="chat-body">
        <div style="text-align: center; color: #9ca3af; margin-bottom: 2rem; font-size: 0.85rem;">
            Halo {{ $user->name }}! Saya MentorBot, asisten AI Merchant. Tanyakan apa saja yang ada di Knowledge Base kami.
        </div>
        
        {{-- History dari PHP --}}
        @foreach($history as $log)
            <div class="message user">{{ $log->question }}</div>
            <div class="message ai">
                {!! nl2br(e($log->answer)) !!}
                @if($log->is_grounded)
                    <span class="grounded-tag">✓ Dijawab dari Knowledge Base Merchant</span>
                @endif
            </div>
        @endforeach
        
        <div id="typingIndicator" class="typing-indicator" style="display:none;">MentorBot sedang mengetik...</div>
    </div>

    <div class="chat-input">
        <input type="text" id="promptInput" placeholder="Ketik pertanyaan Anda..." 
               style="flex-grow: 1; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 0.95rem;">
        <button id="sendButton" class="btn" style="background: var(--primary); color: white; padding: 0.75rem 1rem; border-radius: 0.5rem;">
            Kirim
        </button>
    </div>
</div>

<script>
    const chatBody = document.getElementById('chatBody');
    const promptInput = document.getElementById('promptInput');
    const sendButton = document.getElementById('sendButton');
    const typingIndicator = document.getElementById('typingIndicator');
    const processUrl = "{{ route('student.chatbot.process', $merchant->slug) }}";
    const csrfToken = "{{ csrf_token() }}";

    function appendMessage(sender, text, isGrounded = false) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${sender}`;
        // Menggunakan innerHTML karena jawaban dari server mungkin mengandung newline yang sudah diolah nl2br
        msgDiv.innerHTML = text.replace(/\n/g, '<br>'); 
        
        if (sender === 'ai' && isGrounded) {
            const groundedTag = document.createElement('span');
            groundedTag.className = 'grounded-tag';
            groundedTag.innerText = '✓ Dijawab dari Knowledge Base Merchant';
            msgDiv.appendChild(groundedTag);
        }
        
        chatBody.appendChild(msgDiv);
        chatBody.scrollTop = chatBody.scrollHeight;
    }

    sendButton.addEventListener('click', sendMessage);
    promptInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    async function sendMessage() {
        const prompt = promptInput.value.trim();
        if (prompt === '') return;

        // 1. Tampilkan pesan user
        appendMessage('user', prompt);
        
        // 2. Clear input sementara dan disable tombol
        promptInput.value = '';
        promptInput.disabled = true;
        sendButton.disabled = true;
        typingIndicator.style.display = 'block';

        // 3. Panggil API
        try {
            const response = await fetch(processUrl, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json', 
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ prompt: prompt })
            });

            // --- 3a. SAFELY READ RESPONSE ---
            let result;
            try {
                result = await response.json();
            } catch (e) {
                // Catch jika server mengembalikan HTML (misal error 500)
                throw new Error(`Server Error [HTTP ${response.status}]. Cek log server.`);
            }

            if (response.ok && result.status === 'success') {
                // 4. Tampilkan jawaban AI
                appendMessage('ai', result.answer, result.is_grounded);
            } else {
                 // 5. Tampilkan Error dari server (validasi 422, atau custom error dari controller)
                const errorMessage = result.message || result.answer || `Server Error: Status ${response.status}.`;
                appendMessage('ai', 'Error: ' + errorMessage);
            }

        } catch (error) {
            console.error('Fetch/Parsing Error:', error);
            const userFriendlyError = error.message.includes('Server Error') ? error.message : 'Koneksi gagal. Periksa koneksi internet atau log konsol.';
            appendMessage('ai', userFriendlyError);
        } finally {
            // 6. Reset UI (PENTING untuk mengatasi Freeze)
            promptInput.disabled = false;
            sendButton.disabled = false;
            typingIndicator.style.display = 'none';
            promptInput.focus();
        }
    }

    // Scroll to bottom on load
    document.addEventListener('DOMContentLoaded', () => {
        chatBody.scrollTop = chatBody.scrollHeight;
        promptInput.focus();
    });
</script>
@endsection