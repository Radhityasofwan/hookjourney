<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        /** @var \App\Models\Merchant $merchant */
        $user = auth()->guard('student')->user();

        $membership = $membership
            ?? ($user?->memberships()->where('merchant_id', $merchant->id)->first());

        $branding = $merchant->branding ?? null;

        $appName  = $branding?->app_name ?: ($merchant->name ?? 'Student App');
        $theme    = $branding?->theme_color ?: '#111827';
        $bg       = $branding?->background_color ?: '#f9fafb';
        $ver      = (int)($branding?->updated_version ?: 1);
        if ($ver < 1) $ver = 1;

        $slug     = $merchant->slug ?? null;
        $logoUrl  = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;

        $feature = function (string $key) use ($membership, $merchant) {
            if ($membership && method_exists($membership, 'featureEnabled')) return (bool) $membership->featureEnabled($key);
            if (method_exists($merchant, 'featureEnabled')) return (bool) $merchant->featureEnabled($key);
            return false;
        };

        $canCourse   = $feature('course.access');
        $canVideo    = $feature('video.streaming');
        $canQuiz     = $feature('quiz');
        $canCert     = $feature('certificate');
        $canComments = $feature('lesson_comments');
        $canDownload = $feature('download_assets');
        $chatEnabled = $feature('chatbot');

        $history = ($chatEnabled && $user)
            ? \App\Models\ChatbotLog::where('merchant_id', $merchant->id)
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->take(20)
                ->get()
                ->reverse()
            : collect();

        $hideStatusStrip = $hideStatusStrip ?? false;
    @endphp

    <title>@yield('title', $appName)</title>

    {{-- PWA --}}
    @if(!empty($slug))
      <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
    @endif
    <meta name="theme-color" content="{{ $theme }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    {{-- Vite (Tailwind v4) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Livewire (SPA-like navigation) --}}
    @livewireStyles

    <style>
      :root{
        --theme: {{ $theme }};
        --bg: {{ $bg }};

        --card: #ffffff;
        --text: #0b1220;
        --muted:#6b7280;
        --border:#e5e7eb;

        --shadow: 0 18px 46px rgba(0,0,0,.10);
        --shadow2: 0 14px 32px rgba(0,0,0,.12);

        --radius: 22px;
        --radius2: 18px;

        --safe-top: env(safe-area-inset-top, 0px);
        --safe-bottom: env(safe-area-inset-bottom, 0px);
      }

      *{box-sizing:border-box}
      html, body { height: 100%; }

      body{
        margin:0;
        min-height:100vh;
        font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
        font-size: 15px; /* supaya tidak mini */
        color: var(--text);

        /* Background lebih fresh & elegan */
        background:
          radial-gradient(950px 540px at 30% 0%, rgba(17,24,39,.10), transparent 60%),
          radial-gradient(950px 540px at 70% 0%, rgba(17,24,39,.07), transparent 60%),
          linear-gradient(180deg, rgba(255,255,255,.55), rgba(255,255,255,0) 240px),
          var(--bg);

        -webkit-tap-highlight-color: transparent;
        overscroll-behavior-y: none;
      }

      @media (prefers-reduced-motion: reduce) {
        * { animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; }
      }

      /* App shell: sedikit lebih lega */
      .shell{
        max-width: 520px; /* lebih luas */
        margin: 0 auto;
        min-height: 100vh;
        background: rgba(255,255,255,.92);
        backdrop-filter: blur(10px);
        display:flex;
        flex-direction:column;
        box-shadow: 0 0 0 1px rgba(229,231,235,.75), var(--shadow);
      }

      /* Top loading bar */
      .topbar{
        position:fixed;
        left:50%;
        transform:translateX(-50%);
        top: calc(8px + var(--safe-top));
        width: min(520px, 100%);
        height: 3px;
        z-index: 90;
        pointer-events:none;
        opacity: 0;
        transition: opacity .15s ease;
      }
      .topbar.on{ opacity: 1; }
      .topbar .fill{
        height:100%;
        width:0%;
        background: var(--theme);
        border-radius: 999px;
        transition: width .20s ease;
      }

      /* App bar */
      .appbar{
        position:sticky; top:0;
        padding: calc(14px + var(--safe-top)) 18px 14px; /* lebih lega */
        background: rgba(255,255,255,.88);
        backdrop-filter: blur(14px);
        border-bottom: 1px solid rgba(229,231,235,.9);
        z-index: 30;
      }

      .appbar-top{
        display:flex; align-items:center; justify-content:space-between; gap:12px;
      }

      .brand{
        display:flex; align-items:center; gap:12px; min-width:0;
        text-decoration:none; color:inherit;
      }

      .logo{
        width:40px;height:40px;border-radius:16px;
        border:1px solid var(--border);
        background:#f3f4f6;
        object-fit:cover;
        flex:0 0 auto;
      }

      .brand-title{min-width:0}
      .brand-title .name{
        font-weight:950;
        font-size:16px;
        line-height:1.15;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        letter-spacing: -0.01em;
      }
      .brand-title .sub{
        font-size:12px;
        color:var(--muted);
        margin-top:3px;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
      }

      .icon-row{display:flex; align-items:center; gap:10px;}

      .icon-btn{
        width:42px;height:42px;border-radius:16px;
        border:1px solid var(--border);
        background:#fff;
        display:flex; align-items:center; justify-content:center;
        cursor:pointer;
        box-shadow: 0 10px 22px rgba(0,0,0,.07);
        transition: transform .14s ease, filter .14s ease, box-shadow .14s ease;
      }
      .icon-btn:hover{ box-shadow: 0 14px 30px rgba(0,0,0,.10); }
      .icon-btn:active{transform: translateY(1px); filter: brightness(.98);}
      .icon-btn svg{width:20px;height:20px; color:#111827}

      /* Status strip: padding lebih besar, tampilan premium */
      .status-strip{
        margin-top:14px;
        display:flex;
        gap:12px;
        align-items:stretch;
      }
      .status-left, .status-right{
        border:1px solid rgba(229,231,235,.95);
        border-radius: var(--radius2);
        background: #fff;
        padding:14px 14px;
        min-width:0;
        box-shadow: 0 12px 26px rgba(0,0,0,.06);
      }
      .status-left{ flex: 1; }
      .status-right{ flex: 1.3; }

      .status-left .t1, .status-right .t1{
        font-size:12px;color:var(--muted)
      }
      .status-left .t2{
        margin-top:4px;
        font-weight:950;
        font-size:15px;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        letter-spacing:-0.01em;
      }

      .chips{
        display:flex; flex-wrap:wrap; gap:8px;
        margin-top:10px;
      }
      .chip{
        display:inline-flex; align-items:center; gap:8px;
        padding:8px 10px;
        border-radius: 999px;
        border: 1px solid rgba(229,231,235,.95);
        background:#f9fafb;
        font-size:12px;
        font-weight:900;
        color:#111827;
        line-height:1;
        transition: transform .14s ease, background .14s ease;
      }
      .chip:hover{ transform: translateY(-1px); background:#f3f4f6; }
      .chip svg{width:16px;height:16px;color:#111827}

      /* Main: padding lebih lega */
      main{
        padding: 18px 18px calc(110px + var(--safe-bottom));
      }

      /* Page transition wrapper */
      .page{
        transition: opacity .18s ease, transform .18s ease, filter .18s ease;
        will-change: opacity, transform, filter;
      }
      .page.is-navigating{
        opacity: .55;
        transform: translateY(6px);
        filter: blur(1px);
      }

      /* Alerts */
      .alert{
        border-radius: var(--radius2);
        border:1px solid var(--border);
        background:#f9fafb;
        padding:12px 14px;
        font-size:14px;
        margin-bottom:12px;
      }
      .alert-warn{border-color:#fde68a;background:#fffbeb;color:#92400e}
      .alert-ok{border-color:#bbf7d0;background:#ecfdf5;color:#065f46}
      .alert-danger{border-color:#fecaca;background:#fff1f2;color:#991b1b}

      /* Shared components (compat untuk view lama) */
      .card{
        border:1px solid rgba(229,231,235,.95);
        border-radius: var(--radius);
        background:#fff;
        padding:16px 16px; /* lebih lega */
        box-shadow: 0 14px 30px rgba(0,0,0,.07);
        transition: transform .16s ease, box-shadow .16s ease;
      }
      .card:hover{ transform: translateY(-1px); box-shadow: 0 18px 40px rgba(0,0,0,.10); }
      .card:active{transform: translateY(0px) scale(.99);}

      .btn{
        appearance:none;
        border:1px solid var(--border);
        background:#fff;
        color:var(--text);
        padding:12px 14px;
        border-radius: 16px;
        font-weight:950;
        font-size:14px;
        cursor:pointer;
        transition: transform .14s ease, filter .14s ease, box-shadow .14s ease;
      }
      .btn:hover{ box-shadow: 0 14px 30px rgba(0,0,0,.08); }
      .btn:active{transform: translateY(1px); filter: brightness(.98);}
      .btn-primary{
        border:0;
        background: var(--theme);
        color:#fff;
        box-shadow: 0 16px 38px rgba(0,0,0,.18);
      }

      /* Bottom nav: lebih lega & modern */
      .nav{
        position:fixed;
        left:50%;
        transform:translateX(-50%);
        bottom: calc(14px + var(--safe-bottom));
        width: min(520px, calc(100% - 28px));
        background: rgba(255,255,255,.88);
        backdrop-filter: blur(14px);
        border: 1px solid rgba(229,231,235,.95);
        border-radius: 22px;
        padding: 12px 12px;
        display:flex;
        justify-content:space-around;
        gap:12px;
        z-index:40;
        box-shadow: var(--shadow2);
      }
      .nav a{
        text-decoration:none;
        color: var(--muted);
        font-size:13px;
        font-weight:950;
        display:flex;
        flex-direction:column;
        align-items:center;
        gap:8px;
        padding:10px 12px;
        border-radius: 18px;
        min-width: 108px;
        transition: background .16s ease, transform .16s ease, color .16s ease;
      }
      .nav a.active{
        color: var(--text);
        background:#f3f4f6;
        transform: translateY(-1px);
      }

      .nav .ico{
        width:22px;height:22px;
        display:flex;align-items:center;justify-content:center;
      }
      .nav .ico svg{width:22px;height:22px}
      .nav a .ico-on{display:none}
      .nav a .ico-off{display:block}
      .nav a.active .ico-on{display:block}
      .nav a.active .ico-off{display:none}

      /* Chat FAB + Panel (tetap) */
      .btn-fab{
        position:fixed; right:18px;
        bottom: calc(108px + var(--safe-bottom));
        width:58px; height:58px;
        border-radius: 20px;
        border:0;
        background: var(--theme);
        color:#fff;
        box-shadow: 0 20px 52px rgba(0,0,0,.22);
        cursor:pointer;
        z-index:60;
        display:flex;align-items:center;justify-content:center;
        transition: transform .14s ease, filter .14s ease;
      }
      .btn-fab:active{transform: translateY(1px); filter: brightness(.98);}
      .btn-fab svg{width:24px;height:24px;color:#fff}

      .chat{
        position:fixed; right:18px;
        bottom: calc(172px + var(--safe-bottom));
        width: min(390px, calc(100% - 36px));
        max-height: 60vh;
        background:#fff;
        border: 1px solid var(--border);
        border-radius: 22px;
        box-shadow: 0 20px 58px rgba(0,0,0,.20);
        overflow:hidden;
        display:none;
        z-index:65;
        flex-direction:column;

        opacity: 0;
        transform: translateY(10px) scale(.985);
        transition: opacity .18s ease, transform .18s ease;
      }
      .chat.on{
        display:flex;
        opacity: 1;
        transform: translateY(0) scale(1);
      }

      .chat-h{
        padding:14px 16px;
        background: var(--theme);
        color:#fff;
        font-weight:950;
        font-size:14px;
        display:flex; justify-content:space-between; align-items:center;
      }
      .chat-h .left{display:flex;align-items:center;gap:8px}
      .chat-h .left svg{width:18px;height:18px;color:#fff}

      .chat-x{
        width:36px;height:36px;border-radius:14px;
        border:1px solid rgba(255,255,255,.35);
        background: rgba(255,255,255,.14);
        cursor:pointer;
        display:flex;align-items:center;justify-content:center;
        transition: transform .14s ease, filter .14s ease;
      }
      .chat-x:active{transform: translateY(1px); filter: brightness(.98);}
      .chat-x svg{width:18px;height:18px;color:#fff}

      .chat-b{
        flex-grow: 1;
        overflow-y: auto;
        padding: 14px 16px;
        background: #f9fafb;
        scroll-behavior: smooth;
      }
      .chat-i{
        padding:14px 16px;
        border-top:1px solid var(--border);
        display:flex;
        gap:10px;
        background:var(--card);
      }
      .chat-i input{
        flex-grow:1;
        padding:12px 14px;
        border:1px solid var(--border);
        border-radius:16px;
        font-size:14px;
      }
      .chat-i input:focus{border-color:var(--theme); outline:none}

      .msg { max-width: 92%; margin-bottom: 10px; padding: 9px 12px; border-radius: 16px; line-height: 1.55; font-size: 14px; white-space: pre-wrap; }
      .msg.user { background: var(--theme); color: white; margin-left: auto; border-top-right-radius: 6px; }
      .msg.ai { background: #e5e7eb; color: var(--text); margin-right: auto; border-top-left-radius: 6px; }
      .typing { font-style: italic; color: #9ca3af; }
    </style>

    <script>
      window.__STUDENT_APP__ = {
        merchantSlug: @json($slug),
        csrfToken: @json(csrf_token()),
        processUrl: '{{ $slug ? route('student.chatbot.process', $slug) : '' }}',
        chatEnabled: @json((bool) $chatEnabled),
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

      function updateActiveNav() {
        const path = window.location.pathname || '';
        document.querySelectorAll('[data-nav]').forEach(a => a.classList.remove('active'));

        const homeEl = document.querySelector('[data-nav="home"]');
        const chatEl = document.querySelector('[data-nav="chat"]');
        const profileEl = document.querySelector('[data-nav="profile"]');

        if (profileEl && path.includes('/app/profile')) { profileEl.classList.add('active'); return; }
        if (chatEl && path.includes('/app/chatbot')) { chatEl.classList.add('active'); return; }
        if (homeEl) homeEl.classList.add('active');
      }

      (function bindNavigationEffects(){
        if (window.__studentNavFxBound) return;
        window.__studentNavFxBound = true;

        let timer = null;

        const page = () => document.getElementById('page');
        const bar = () => document.getElementById('topbar');
        const fill = () => document.getElementById('topbarFill');

        function startLoading(){
          const p = page(), b = bar(), f = fill();
          if (!p || !b || !f) return;

          p.classList.add('is-navigating');
          b.classList.add('on');
          f.style.width = '12%';

          clearInterval(timer);
          let w = 12;
          timer = setInterval(() => {
            w = Math.min(92, w + Math.random() * 10);
            f.style.width = `${w}%`;
          }, 190);

          if (document.startViewTransition) {
            try { document.startViewTransition(() => {}); } catch (e) {}
          }
        }

        function stopLoading(){
          const p = page(), b = bar(), f = fill();
          if (!p || !b || !f) return;

          clearInterval(timer);
          f.style.width = '100%';
          setTimeout(() => {
            b.classList.remove('on');
            f.style.width = '0%';
            p.classList.remove('is-navigating');
          }, 240);
        }

        function boot(){
          updateActiveNav();
        }

        document.addEventListener('DOMContentLoaded', boot);
        document.addEventListener('livewire:navigated', boot);

        document.addEventListener('livewire:navigating', startLoading);
        document.addEventListener('livewire:navigated', stopLoading);
      })();
    </script>

    @stack('head')
</head>

<body>
  <div id="topbar" class="topbar"><div id="topbarFill" class="fill"></div></div>

  <div class="shell">
    <header class="appbar">
      <div class="appbar-top">
        <a class="brand" href="/{{ $slug }}/app" wire:navigate.prefetch>
          @if($logoUrl)
            <img class="logo" src="{{ $logoUrl }}" alt="Logo">
          @else
            <div class="logo" aria-hidden="true"></div>
          @endif

          <div class="brand-title">
            <div class="name">{{ $appName }}</div>
            <div class="sub">Belajar • Praktis • Mobile</div>
          </div>
        </a>

        <div class="icon-row">
          @if($chatEnabled)
            <button type="button" class="icon-btn" aria-label="Buka Chatbot" onclick="document.getElementById('chatbotBtn')?.click()">
              <x-heroicon-o-chat-bubble-left-right />
            </button>
          @endif

          <button type="button"
                  class="icon-btn"
                  aria-label="Keluar"
                  onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <x-heroicon-o-arrow-right-on-rectangle />
          </button>

          <form id="logout-form" method="POST" action="/{{ $slug }}/logout" style="display:none;">
            @csrf
          </form>
        </div>
      </div>

      @if(!$hideStatusStrip)
        <div class="status-strip">
          <div class="status-left">
            <div class="t1">Paket aktif</div>
            <div class="t2">
              {{ $membership?->package_name ?? 'Membership' }}
              @if(!$canCourse)
                <span style="color:#b91c1c;font-weight:950;">• Tidak aktif</span>
              @endif
            </div>
          </div>

          <div class="status-right">
            <div class="t1">Fitur tersedia</div>
            <div class="chips">
              @if($canVideo)
                <span class="chip"><x-heroicon-o-play-circle /> Video</span>
              @endif
              @if($canQuiz)
                <span class="chip"><x-heroicon-o-clipboard-document-check /> Quiz</span>
              @endif
              @if($canComments)
                <span class="chip"><x-heroicon-o-chat-bubble-left-ellipsis /> Diskusi</span>
              @endif
              @if($canCert)
                <span class="chip"><x-heroicon-o-trophy /> Sertifikat</span>
              @endif
              @if($canDownload)
                <span class="chip"><x-heroicon-o-arrow-down-tray /> File</span>
              @endif
              @if($chatEnabled)
                <span class="chip"><x-heroicon-o-sparkles /> AI</span>
              @endif

              @if(!$canVideo && !$canQuiz && !$canComments && !$canCert && !$canDownload && !$chatEnabled)
                <span class="chip"><x-heroicon-o-check-circle /> Core</span>
              @endif
            </div>
          </div>
        </div>
      @endif
    </header>

    <main>
      <div id="page" class="page">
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
            <div style="font-weight:950;margin-bottom:8px;">Ada yang perlu diperbaiki:</div>
            <ul style="margin:0;padding-left:18px;">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        @yield('content')
      </div>
    </main>

    @persist('student-bottom-nav')
      <nav class="nav" aria-label="Bottom Navigation">
        <a href="/{{ $slug }}/app" data-nav="home" wire:navigate.prefetch>
          <div class="ico">
            <span class="ico-on"><x-heroicon-s-home /></span>
            <span class="ico-off"><x-heroicon-o-home /></span>
          </div>
          <div>Home</div>
        </a>

        @if($chatEnabled)
          <a href="/{{ $slug }}/app/chatbot" data-nav="chat" wire:navigate.prefetch>
            <div class="ico">
              <span class="ico-on"><x-heroicon-s-chat-bubble-left-right /></span>
              <span class="ico-off"><x-heroicon-o-chat-bubble-left-right /></span>
            </div>
            <div>Chat</div>
          </a>
        @else
          <a href="/{{ $slug }}/app" data-nav="chat" wire:navigate.prefetch>
            <div class="ico">
              <span class="ico-on"><x-heroicon-s-academic-cap /></span>
              <span class="ico-off"><x-heroicon-o-academic-cap /></span>
            </div>
            <div>Kelas</div>
          </a>
        @endif

        <a href="/{{ $slug }}/app/profile" data-nav="profile" wire:navigate.prefetch>
          <div class="ico">
            <span class="ico-on"><x-heroicon-s-user /></span>
            <span class="ico-off"><x-heroicon-o-user /></span>
          </div>
          <div>Profil</div>
        </a>
      </nav>
    @endpersist
  </div>

  {{-- Chatbot widget tetap (opsional), tidak mengganggu layout utama --}}
  @if($chatEnabled)
    @persist('student-chat-widget')
      <button id="chatbotBtn" class="btn-fab" aria-label="Chatbot">
        <x-heroicon-s-chat-bubble-left-right />
      </button>

      <div id="chatbotPanel" class="chat" role="dialog" aria-label="Chatbot">
        <div class="chat-h">
          <div class="left">
            <x-heroicon-s-sparkles />
            <div>MentorBot</div>
          </div>
          <button class="chat-x" id="chatbotClose" aria-label="Close">
            <x-heroicon-s-x-mark />
          </button>
        </div>

        <div id="chatBody" class="chat-b">
          <div style="text-align:center;color:#9ca3af;margin-bottom:12px;font-size:12px;">
            Halo {{ $user?->name ?? 'Siswa' }}! Tanyakan apa saja tentang materi.
          </div>

          @foreach($history as $log)
            <div class="msg user">{{ $log->question }}</div>
            <div class="msg ai">{!! nl2br(e($log->answer)) !!}</div>
          @endforeach

          <div class="msg ai typing" id="typingIndicator" style="display:none;">MentorBot sedang mengetik...</div>
        </div>

        <div class="chat-i">
          <input type="text" id="promptInput" placeholder="Tulis pertanyaan..." autocomplete="off">
          <button id="sendButton" class="btn btn-primary" style="padding:12px 14px;border-radius:16px;">Kirim</button>
        </div>
      </div>

      <script>
        (function(){
          if (window.__studentChatBound) return;
          window.__studentChatBound = true;

          const btn = document.getElementById('chatbotBtn');
          const panel = document.getElementById('chatbotPanel');
          const close = document.getElementById('chatbotClose');
          const chatBody = document.getElementById('chatBody');
          const promptInput = document.getElementById('promptInput');
          const sendButton = document.getElementById('sendButton');
          const typingIndicator = document.getElementById('typingIndicator');
          const processUrl = window.__STUDENT_APP__?.processUrl;

          const openPanel = () => {
            panel.classList.add('on');
            chatBody.scrollTop = chatBody.scrollHeight;
            setTimeout(() => promptInput?.focus(), 60);
          };
          const closePanel = () => panel.classList.remove('on');
          const toggle = () => panel.classList.contains('on') ? closePanel() : openPanel();

          btn?.addEventListener('click', toggle);
          close?.addEventListener('click', closePanel);
          document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePanel(); });

          function appendMessage(sender, text) {
            const msgDiv = document.createElement('div');
            msgDiv.className = `msg ${sender}`;
            msgDiv.innerText = text;
            chatBody.appendChild(msgDiv);
            chatBody.scrollTop = chatBody.scrollHeight;
          }

          async function sendMessage() {
            const prompt = (promptInput?.value || '').trim();
            if (!prompt) return;

            appendMessage('user', prompt);

            promptInput.value = '';
            promptInput.disabled = true;
            sendButton.disabled = true;
            typingIndicator.style.display = 'block';
            chatBody.scrollTop = chatBody.scrollHeight;

            try {
              const result = await window.fetchJson(processUrl, { method: 'POST', body: JSON.stringify({ prompt }) });
              appendMessage('ai', result?.answer || '-');
            } catch (error) {
              appendMessage('ai', `[ERROR] ${(error?.payload?.message || error?.message || 'Koneksi gagal.')}`);
            } finally {
              promptInput.disabled = false;
              sendButton.disabled = false;
              typingIndicator.style.display = 'none';
              promptInput.focus();
            }
          }

          sendButton?.addEventListener('click', sendMessage);
          promptInput?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); sendMessage(); } });

          document.addEventListener('livewire:navigated', () => {
            if (panel.classList.contains('on')) chatBody.scrollTop = chatBody.scrollHeight;
          });
        })();
      </script>
    @endpersist
  @endif

  @livewireScripts
  @stack('scripts')
</body>
</html>
