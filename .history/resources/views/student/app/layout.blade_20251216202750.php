<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    @php
        /** @var \App\Models\Merchant $merchant */
        $membership = $membership ?? (auth()->guard('student')->user()?->memberships()->where('merchant_id', $merchant->id)->first());

        $branding = $merchant->branding ?? null;
        $appName = $branding?->app_name ?: ($merchant->name ?? 'Student App');
        $theme = $branding?->theme_color ?: '#111827';
        $bg = $branding?->background_color ?: '#f9fafb';
        $ver = (int)($branding?->updated_version ?: 1);
        $slug = $merchant->slug ?? null;

        $logoUrl = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;

        // feature check (member-first)
        $chatEnabled = $membership
          ? $membership->featureEnabled('chatbot')
          : (method_exists($merchant, 'featureEnabled') ? $merchant->featureEnabled('chatbot') : false);
          
        $user = auth()->guard('student')->user();
        
        // Ambil History Chat (Maks 20 pesan terakhir)
        $history = $chatEnabled && $user 
            ? \App\Models\ChatbotLog::where('merchant_id', $merchant->id)
                                    ->where('user_id', $user->id)
                                    ->orderBy('created_at', 'desc')
                                    ->take(20)
                                    ->get()->reverse()
            : collect();
    @endphp

    <title>{{ $appName }}</title>

    @if(!empty($slug))
      <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
    @endif

    <meta name="theme-color" content="{{ $theme }}">

    <style>
      :root{
        --theme: {{ $theme }};
        --bg: {{ $bg }};
        --card: #ffffff;
        --text: #111827;
        --muted:#6b7280;
        --border:#e5e7eb;
        --shadow: 0 12px 30px rgba(0,0,0,.10);
        --radius: 18px;
        --radius2: 14px;
      }
      *{box-sizing:border-box}
      body{
        margin:0;
        min-height:100vh;
        font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
        background: radial-gradient(1200px 600px at 50% 0%, rgba(17,24,39,.08), transparent 60%), var(--bg);
        color:var(--text);
      }
      .shell{
        max-width: 420px;
        margin: 0 auto;
        min-height: 100vh;
        background: var(--card);
        display:flex;
        flex-direction:column;
        box-shadow: 0 0 0 1px rgba(229,231,235,.8), var(--shadow);
      }
      .header{
        position:sticky; top:0;
        background: rgba(255,255,255,.92);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--border);
        padding: 12px 14px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
        z-index:20;
      }
      .brand{display:flex;align-items:center;gap:10px;min-width:0}
      .logo{
        width:34px;height:34px;border-radius:12px;
        border:1px solid var(--border);
        background:#f3f4f6;
        object-fit:cover;
        flex:0 0 auto;
      }
      .brand-title{min-width:0}
      .brand-title .name{font-weight:800;font-size:14px;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .brand-title .sub{font-size:11px;color:var(--muted);margin-top:2px}
      .link{font-size:13px;color:var(--muted);text-decoration:none}
      .link:hover{color:var(--text)}
      main{padding:14px 14px 90px}
      .alert{
        border-radius: var(--radius2);
        border:1px solid var(--border);
        background:#f9fafb;
        padding:10px 12px;
        font-size:13px;
        margin-bottom:12px;
      }
      .alert-warn{border-color:#fde68a;background:#fffbeb;color:#92400e}
      .alert-ok{border-color:#bbf7d0;background:#ecfdf5;color:#065f46}
      .alert-danger{border-color:#fecaca;background:#fff1f2;color:#991b1b}
      .nav{
        position:fixed;
        left:50%;
        transform:translateX(-50%);
        bottom: 12px;
        width: min(420px, calc(100% - 24px));
        background: rgba(255,255,255,.92);
        backdrop-filter: blur(10px);
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 10px 10px;
        display:flex;
        justify-content:space-around;
        gap:10px;
        z-index:25;
        box-shadow: 0 12px 30px rgba(0,0,0,.12);
      }
      .nav a{
        text-decoration:none;
        color: var(--muted);
        font-size:12px;
        font-weight:700;
        display:flex;
        flex-direction:column;
        align-items:center;
        gap:6px;
        padding:8px 10px;
        border-radius: 14px;
        min-width: 90px;
      }
      .nav a.active{color: var(--text); background:#f3f4f6}
      .nav .ico{font-size:16px}
      .btn-fab{
        position:fixed; right:18px; bottom:92px;
        width:54px; height:54px;
        border-radius: 18px;
        border:0;
        background: var(--theme);
        color:#fff;
        font-size:20px;
        box-shadow: 0 14px 40px rgba(0,0,0,.22);
        cursor:pointer;
        z-index:30;
      }
      
      /* CHAT PANEL STYLES */
      .chat{
        position:fixed; right:18px; bottom:152px;
        width: min(360px, calc(100% - 36px));
        max-height: 56vh;
        background:#fff;
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: 0 18px 45px rgba(0,0,0,.18);
        overflow:hidden;
        display:none;
        z-index:35;
        display:flex; flex-direction:column; /* Tambahkan flex agar layout dalam panel benar */
      }
      .chat.on{display:flex;} /* Tampilkan saat 'on' */

      .chat-h{
        padding:12px 14px;
        background: var(--theme);
        color:#fff;
        font-weight:800;
        font-size:13px;
        display:flex; justify-content:space-between; align-items:center;
      }
      
      /* Chat Body (Scrollable Messages) */
      .chat-b{
        flex-grow: 1; 
        overflow-y: auto; 
        padding: 12px 14px; 
        background: #f9fafb; 
        scroll-behavior: smooth;
      }
      
      /* Chat Input Area */
      .chat-i{
        padding:12px 14px; 
        border-top:1px solid var(--border); 
        display:flex; 
        gap:8px;
        background:var(--card);
      }
      .chat-i input{
        flex-grow:1; 
        padding:8px 12px; 
        border:1px solid var(--border);
        border-radius:10px; 
        font-size:13px;
      }
      .chat-i input:focus{
        border-color:var(--theme); 
        outline:none;
      }

      /* Message Bubbles */
      .msg { max-width: 90%; margin-bottom: 8px; padding: 6px 10px; border-radius: 10px; line-height: 1.4; font-size: 13px; }
      .msg.user { background: var(--theme); color: white; margin-left: auto; border-top-right-radius: 2px; }
      .msg.ai { background: #e5e7eb; color: var(--text); margin-right: auto; border-top-left-radius: 2px; }
      .msg .grounded { font-size: 10px; color: var(--muted); margin-top: 4px; display: block; }
      .msg .typing { font-style: italic; color: #9ca3af; }

    </style>

    <script>
      window.__STUDENT_APP__ = {
        merchantSlug: @json($slug),
        csrfToken: @json(csrf_token()),
        processUrl: '{{ route('student.chatbot.process', $slug) }}',
      };

      window.fetchJson = async (url, opts = {}) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const headers = Object.assign({
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': token,
        }, (opts.headers || {}));

        const res = await fetch(url, Object.assign({ credentials: 'same-origin' }, opts, { headers }));
        const text = await res.text();

        let json = null;
        try { json = text ? JSON.parse(text) : null; } catch (e) {}

        if (!res.ok) {
          const message = (json && (json.message || json.error)) ? (json.message || json.error) : `HTTP ${res.status}`;
          const err = new Error(message);
          err.status = res.status;
          err.payload = json;
          throw err;
        }
        return json;
      };
    </script>

    @stack('head')
</head>

<body>
  <div class="shell">
    <header class="header">
      <div class="brand">
        @if($logoUrl)
          <img class="logo" src="{{ $logoUrl }}" alt="Logo">
        @else
          <div class="logo" aria-hidden="true"></div>
        @endif

        <div class="brand-title">
          <div class="name">{{ $appName }}</div>
          <div class="sub">Student App</div>
        </div>
      </div>

      <a class="link"
         href="/{{ $slug }}/logout"
         onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
        Keluar
      </a>

      <form id="logout-form" method="POST" action="/{{ $slug }}/logout" style="display:none;">
        @csrf
      </form>
    </header>

    <main>
      @if(session('locked'))
        <div class="alert alert-warn">{{ session('locked') }}</div>
      @endif
      @if(session('status'))
        <div class="alert alert-ok">{{ session('status') }}</div>
      @endif
      @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger">
          <div style="font-weight:800;margin-bottom:6px;">Ada yang perlu diperbaiki:</div>
          <ul style="margin:0;padding-left:18px;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @yield('content')
    </main>

    @php
      $path = request()->path();
      $isHome = str_ends_with($path, "{$slug}/app") || str_ends_with($path, "{$slug}/app/");
      $isKelas = str_contains($path, "{$slug}/app/course") || $isHome;
      $isProfil = str_contains($path, "{$slug}/app/profile");
    @endphp

    <nav class="nav" aria-label="Bottom Navigation">
      <a href="/{{ $slug }}/app" class="{{ $isHome ? 'active' : '' }}">
        <div class="ico">🏠</div>
        <div>Home</div>
      </a>
      <a href="/{{ $slug }}/app" class="{{ $isKelas ? 'active' : '' }}">
        <div class="ico">🎓</div>
        <div>Kelas</div>
      </a>
      <a href="/{{ $slug }}/app/profile" class="{{ $isProfil ? 'active' : '' }}">
        <div class="ico">👤</div>
        <div>Profil</div>
      </a>
    </nav>
  </div>

  {{-- Chatbot floating (member-first) --}}
  @if($chatEnabled)
    <button id="chatbotBtn" class="btn-fab" aria-label="Chatbot">💬</button>

    <div id="chatbotPanel" class="chat" role="dialog" aria-label="Chatbot">
      <div class="chat-h">
        <div>MentorBot AI Assistant</div>
        <button class="chat-x" id="chatbotClose" aria-label="Close">✕</button>
      </div>
      
      <div id="chatBody" class="chat-b">
        <div style="text-align: center; color: #9ca3af; margin-bottom: 12px; font-size: 12px;">
            Halo {{ $user->name }}! Tanyakan apa saja tentang kursus di sini.
        </div>
        
        {{-- History dari PHP --}}
        @foreach($history as $log)
            <div class="msg user">{{ $log->question }}</div>
            <div class="msg ai">
                {!! nl2br(e($log->answer)) !!}
                @if($log->is_grounded)
                    <span class="grounded">🔍 Menggunakan informasi web</span>
                @endif
            </div>
        @endforeach
        
        <div class="msg ai typing" id="typingIndicator" style="display:none;">MentorBot sedang mengetik...</div>
      </div>
      
      <div class="chat-i">
        <input type="text" id="promptInput" placeholder="Tanyakan sesuatu...">
        <button id="sendButton" class="btn-primary" style="padding: 8px 12px; border-radius: 10px; font-size: 13px;">Kirim</button>
      </div>
    </div>

    <script>
      (function(){
        const btn = document.getElementById('chatbotBtn');
        const panel = document.getElementById('chatbotPanel');
        const close = document.getElementById('chatbotClose');
        const chatBody = document.getElementById('chatBody');
        const promptInput = document.getElementById('promptInput');
        const sendButton = document.getElementById('sendButton');
        const typingIndicator = document.getElementById('typingIndicator');
        const processUrl = window.__STUDENT_APP__.processUrl;

        // --- Toggle Logic ---
        const toggle = () => {
            panel.classList.toggle('on');
            if (panel.classList.contains('on')) {
                // Scroll to bottom and focus on open
                chatBody.scrollTop = chatBody.scrollHeight;
                promptInput.focus();
            }
        }
        btn.addEventListener('click', toggle);
        close?.addEventListener('click', toggle);

        // --- Chat Logic ---
        function appendMessage(sender, text, isGrounded = false) {
            const msgDiv = document.createElement('div');
            msgDiv.className = `msg ${sender}`;
            msgDiv.innerText = text;
            
            if (sender === 'ai' && isGrounded) {
                const groundedTag = document.createElement('span');
                groundedTag.className = 'grounded';
                groundedTag.innerText = '🔍 Menggunakan informasi web';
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
            
            // 2. Clear input dan disable UI
            promptInput.value = '';
            promptInput.disabled = true;
            sendButton.disabled = true;
            typingIndicator.style.display = 'block';
            chatBody.scrollTop = chatBody.scrollHeight; // Scroll to typing indicator

            // 3. Panggil API (menggunakan fetchJson dari script global)
            try {
                const result = await window.fetchJson(processUrl, {
                    method: 'POST',
                    body: JSON.stringify({ prompt: prompt })
                });

                // 4. Tampilkan jawaban AI
                appendMessage('ai', result.answer, result.is_grounded);

            } catch (error) {
                console.error('Chatbot Error:', error);
                const errorMsg = error.payload?.message || error.message || 'Koneksi gagal. Cek konsol.';
                appendMessage('ai', `[ERROR] ${errorMsg}`);
            } finally {
                // 5. Reset UI
                promptInput.disabled = false;
                sendButton.disabled = false;
                typingIndicator.style.display = 'none';
                promptInput.focus();
            }
        }

        // Scroll to bottom on load to see latest messages
        document.addEventListener('DOMContentLoaded', () => {
            chatBody.scrollTop = chatBody.scrollHeight;
        });

      })();
    </script>
  @endif

  @stack('scripts')
</body>
</html>