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
        $bg       = $branding?->background_color ?: '#f6f7fb';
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

        // Membership expiry (best-effort)
        $expiresAt = $membership?->expires_at
            ?? $membership?->ends_at
            ?? $membership?->trial_ends_at
            ?? null;

        $expDays = null;
        if ($expiresAt) {
            try { $expDays = now()->diffInDays(\Illuminate\Support\Carbon::parse($expiresAt), false); } catch (\Throwable $e) { $expDays = null; }
        }

        // --- Stats (best-effort, gunakan $courses jika halaman menyediakannya) ---
        $coursesCol = collect($courses ?? []);
        $totalCourses = $coursesCol->count();

        $isCompleted = function ($c) {
            $p = $c->progress_percent ?? $c->progress ?? $c->progress_percentage ?? null;
            if (!is_null($p) && is_numeric($p) && (float)$p >= 100) return true;
            if (!empty($c->is_completed)) return true;
            if (!empty($c->completed_at)) return true;
            if (!empty($c->pivot?->completed_at)) return true;
            return false;
        };

        $progressValue = function ($c) {
            $p = $c->progress_percent ?? $c->progress ?? $c->progress_percentage ?? $c->pivot?->progress_percent ?? null;
            return is_numeric($p) ? (float)$p : null;
        };

        $isStarted = function ($c) use ($progressValue) {
            $p = $progressValue($c);
            if (!is_null($p) && $p > 0) return true;
            if (!empty($c->started_at) || !empty($c->pivot?->started_at)) return true;
            if (!empty($c->last_accessed_at) || !empty($c->pivot?->last_accessed_at)) return true;
            return false;
        };

        $finished = $coursesCol->filter(fn($c) => $isCompleted($c))->count();
        $inProgress = $coursesCol->filter(fn($c) => !$isCompleted($c) && $isStarted($c))->count();
        $notStarted = max(0, $totalCourses - $finished - $inProgress);

        // Quiz done + avg score (best-effort)
        $quizDone = 0;
        $quizScoreSum = 0;
        $quizScoreCount = 0;

        foreach ($coursesCol as $c) {
            // done count
            $d = $c->quiz_done_count ?? $c->quiz_attempts_count ?? $c->attempts_count ?? null;
            if (is_numeric($d)) $quizDone += (int)$d;

            // avg score from course
            $avg = $c->avg_score ?? $c->quiz_avg_score ?? null;
            if (is_numeric($avg)) {
                $quizScoreSum += (float)$avg;
                $quizScoreCount += 1;
            }

            // or compute from attempts collection if exists
            $attempts = $c->quizAttempts ?? $c->attempts ?? null;
            if ($attempts instanceof \Illuminate\Support\Collection) {
                foreach ($attempts as $a) {
                    if (isset($a->score) && is_numeric($a->score)) {
                        $quizScoreSum += (float)$a->score;
                        $quizScoreCount += 1;
                    }
                }
            }
        }

        $avgScore = $quizScoreCount > 0 ? round($quizScoreSum / $quizScoreCount) : null;

        $hideStatusStrip = $hideStatusStrip ?? false;

        // History chat
        $history = ($chatEnabled && $user)
            ? \App\Models\ChatbotLog::where('merchant_id', $merchant->id)
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->take(20)
                ->get()
                ->reverse()
            : collect();
    @endphp

    <title>@yield('title', $appName)</title>

    @if(!empty($slug))
      <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
    @endif
    <meta name="theme-color" content="{{ $theme }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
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

        --radius: 24px;
        --radius2: 20px;

        --safe-top: env(safe-area-inset-top, 0px);
        --safe-bottom: env(safe-area-inset-bottom, 0px);
      }

      *{box-sizing:border-box}
      html, body { height: 100%; }

      body{
        margin:0;
        min-height:100vh;
        font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
        font-size: 15px;
        color: var(--text);

        background:
          radial-gradient(1000px 560px at 30% 0%, rgba(17,24,39,.10), transparent 60%),
          radial-gradient(1000px 560px at 70% 0%, rgba(17,24,39,.07), transparent 60%),
          linear-gradient(180deg, rgba(255,255,255,.55), rgba(255,255,255,0) 260px),
          var(--bg);

        -webkit-tap-highlight-color: transparent;
        overscroll-behavior-y: none;
      }

      @media (prefers-reduced-motion: reduce) {
        * { animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; }
      }

      .shell{
        max-width: 520px;
        margin: 0 auto;
        min-height: 100vh;
        background: rgba(255,255,255,.92);
        backdrop-filter: blur(10px);
        display:flex;
        flex-direction:column;
        box-shadow: 0 0 0 1px rgba(229,231,235,.75), var(--shadow);
        overflow:hidden;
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

      /* APPBAR SUPER ROUNDED + SHAPES */
      .appbar-wrap{
        padding: calc(10px + var(--safe-top)) 12px 0;
        background: transparent;
      }
      .appbar{
        position:sticky; top:0;
        background: rgba(255,255,255,.88);
        backdrop-filter: blur(16px);
        border: 1px solid rgba(229,231,235,.95);
        border-radius: 28px;
        padding: 16px 16px 14px;
        box-shadow: 0 16px 34px rgba(0,0,0,.08);
        z-index: 30;
        overflow:hidden;
      }
      .appbar::before{
        content:"";
        position:absolute;
        top:-80px; right:-80px;
        width:180px;height:180px;
        border-radius:60px;
        background: rgba(17,24,39,.06);
        transform: rotate(18deg);
      }
      .appbar::after{
        content:"";
        position:absolute;
        bottom:-70px; left:-70px;
        width:160px;height:160px;
        border-radius:56px;
        background: rgba(17,24,39,.045);
        transform: rotate(-12deg);
      }

      .appbar-top{
        position:relative;
        display:flex; align-items:center; justify-content:space-between; gap:12px;
      }

      .brand{
        display:flex; align-items:center; gap:12px; min-width:0;
        text-decoration:none; color:inherit;
      }

      .logo{
        width:44px;height:44px;border-radius:18px;
        border:1px solid rgba(229,231,235,.95);
        background:#f3f4f6;
        object-fit:cover;
        flex:0 0 auto;
      }

      .brand-title{min-width:0}
      .brand-title .name{
        font-weight:950;
        font-size:17px;
        line-height:1.15;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        letter-spacing: -0.01em;
      }
      .brand-title .sub{
        font-size:12.5px;
        color:var(--muted);
        margin-top:3px;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
      }

      .icon-row{display:flex; align-items:center; gap:10px; position:relative;}

      .icon-btn{
        width:44px;height:44px;border-radius:18px;
        border:1px solid rgba(229,231,235,.95);
        background:#fff;
        display:flex; align-items:center; justify-content:center;
        cursor:pointer;
        box-shadow: 0 12px 24px rgba(0,0,0,.08);
        transition: transform .14s ease, filter .14s ease, box-shadow .14s ease;
      }
      .icon-btn:hover{ box-shadow: 0 16px 32px rgba(0,0,0,.10); }
      .icon-btn:active{transform: translateY(1px); filter: brightness(.98);}
      .icon-btn svg{width:20px;height:20px; color:#111827}

      /* Strip stats (gantikan "Fitur tersedia") */
      .strip{
        position:relative;
        margin-top:14px;
        display:grid;
        grid-template-columns: 1fr 1.2fr;
        gap:12px;
      }

      .strip-card{
        position:relative;
        border:1px solid rgba(229,231,235,.95);
        border-radius: 22px;
        background:#fff;
        padding:14px 14px;
        box-shadow: 0 12px 26px rgba(0,0,0,.06);
        overflow:hidden;
      }
      .strip-card .k{
        font-size:12.5px;
        color:var(--muted);
      }
      .strip-card .v{
        margin-top:6px;
        font-weight:950;
        font-size:16px;
        letter-spacing:-0.01em;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
      }

      .pill{
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:8px 10px;
        border-radius:999px;
        border:1px solid rgba(229,231,235,.95);
        background:#f9fafb;
        font-size:12.5px;
        font-weight:900;
        color:#111827;
        line-height:1;
      }
      .pill svg{width:16px;height:16px}
      .pill.ok{ background:#ecfdf5; border-color:#bbf7d0; color:#065f46; }
      .pill.warn{ background:#fffbeb; border-color:#fde68a; color:#92400e; }
      .pill.danger{ background:#fff1f2; border-color:#fecaca; color:#991b1b; }

      .stat-row{
        margin-top:10px;
        display:flex;
        flex-wrap:wrap;
        gap:8px;
        align-items:center;
      }

      .stat-mini{
        display:flex;
        align-items:center;
        gap:10px;
        padding:10px 12px;
        border-radius:18px;
        border:1px solid rgba(229,231,235,.95);
        background:#f9fafb;
        flex: 1 1 auto;
        min-width: 160px;
      }
      .stat-mini .ico{
        width:34px;height:34px;border-radius:14px;
        border:1px solid rgba(229,231,235,.95);
        background:#fff;
        display:flex;align-items:center;justify-content:center;
        box-shadow: 0 10px 18px rgba(0,0,0,.06);
      }
      .stat-mini .ico svg{width:18px;height:18px}
      .stat-mini .txt{min-width:0}
      .stat-mini .txt .t{font-size:12.5px;color:var(--muted);line-height:1.1}
      .stat-mini .txt .n{margin-top:3px;font-size:15px;font-weight:950;letter-spacing:-0.01em}

      main{ padding: 18px 18px calc(110px + var(--safe-bottom)); }

      .page{
        transition: opacity .18s ease, transform .18s ease, filter .18s ease;
        will-change: opacity, transform, filter;
      }
      .page.is-navigating{ opacity:.55; transform:translateY(6px); filter: blur(1px); }

      .alert{
        border-radius: 20px;
        border:1px solid var(--border);
        background:#f9fafb;
        padding:12px 14px;
        font-size:14px;
        margin-bottom:12px;
      }
      .alert-warn{border-color:#fde68a;background:#fffbeb;color:#92400e}
      .alert-ok{border-color:#bbf7d0;background:#ecfdf5;color:#065f46}
      .alert-danger{border-color:#fecaca;background:#fff1f2;color:#991b1b}

      .card{
        border:1px solid rgba(229,231,235,.95);
        border-radius: 24px;
        background:#fff;
        padding:16px 16px;
        box-shadow: 0 14px 30px rgba(0,0,0,.07);
        transition: transform .16s ease, box-shadow .16s ease;
      }
      .card:hover{ transform: translateY(-1px); box-shadow: 0 18px 40px rgba(0,0,0,.10); }
      .card:active{transform: translateY(0px) scale(.99);}

      /* Bottom nav */
      .nav{
        position:fixed;
        left:50%;
        transform:translateX(-50%);
        bottom: calc(14px + var(--safe-bottom));
        width: min(520px, calc(100% - 28px));
        background: rgba(255,255,255,.88);
        backdrop-filter: blur(14px);
        border: 1px solid rgba(229,231,235,.95);
        border-radius: 24px;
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
      .nav a.active{ color: var(--text); background:#f3f4f6; transform: translateY(-1px); }
      .nav .ico{ width:22px;height:22px; display:flex;align-items:center;justify-content:center; }
      .nav .ico svg{ width:22px;height:22px }
      .nav a .ico-on{display:none}
      .nav a .ico-off{display:block}
      .nav a.active .ico-on{display:block}
      .nav a.active .ico-off{display:none}

      /* Chat widget (tetap, ringkas) */
      .btn-fab{
        position:fixed; right:18px;
        bottom: calc(108px + var(--safe-bottom));
        width:58px; height:58px;
        border-radius: 22px;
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
        border-radius: 24px;
        box-shadow: 0 20px 58px rgba(0,0,0,.20);
        overflow:hidden;
        display:none;
        z-index:65;
        flex-direction:column;
        opacity: 0;
        transform: translateY(10px) scale(.985);
        transition: opacity .18s ease, transform .18s ease;
      }
      .chat.on{ display:flex; opacity: 1; transform: translateY(0) scale(1); }
      .chat-h{ padding:14px 16px; background: var(--theme); color:#fff; font-weight:950; font-size:14px; display:flex; justify-content:space-between; align-items:center; }
      .chat-h .left{display:flex;align-items:center;gap:8px}
      .chat-x{ width:36px;height:36px;border-radius:14px; border:1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.14); cursor:pointer; display:flex;align-items:center;justify-content:center; }
      .chat-x svg{width:18px;height:18px;color:#fff}
      .chat-b{ flex-grow: 1; overflow-y: auto; padding: 14px 16px; background: #f9fafb; scroll-behavior: smooth; }
      .chat-i{ padding:14px 16px; border-top:1px solid var(--border); display:flex; gap:10px; background:var(--card); }
      .chat-i input{ flex-grow:1; padding:12px 14px; border:1px solid var(--border); border-radius:16px; font-size:14px; }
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

        function boot(){ updateActiveNav(); }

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
    <div class="appbar-wrap">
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
          <div class="strip">
            {{-- Paket aktif + expiry --}}
            <div class="strip-card">
              <div class="k">Paket aktif</div>
              <div class="v">
                {{ $membership?->package_name ?? 'Membership' }}
                @if(!$canCourse)
                  <span style="color:#b91c1c;font-weight:950;">• Tidak aktif</span>
                @endif
              </div>

              <div class="stat-row">
                @if(is_null($expDays))
                  <span class="pill">
                    <x-heroicon-o-calendar-days />
                    Tanpa info expiry
                  </span>
                @elseif($expDays < 0)
                  <span class="pill danger">
                    <x-heroicon-o-exclamation-triangle />
                    Expired {{ abs($expDays) }} hari
                  </span>
                @elseif($expDays <= 7)
                  <span class="pill warn">
                    <x-heroicon-o-clock />
                    {{ $expDays }}d exp
                  </span>
                @else
                  <span class="pill ok">
                    <x-heroicon-o-clock />
                    {{ $expDays }}d exp
                  </span>
                @endif

                @if($chatEnabled)
                  <span class="pill">
                    <x-heroicon-o-sparkles />
                    AI aktif
                  </span>
                @endif
              </div>
            </div>

            {{-- Aktivitas (lebih bermutu daripada "fitur tersedia") --}}
            <div class="strip-card">
              <div class="k">Aktivitas belajar</div>

              <div class="stat-row">
                <div class="stat-mini">
                  <div class="ico"><x-heroicon-o-academic-cap /></div>
                  <div class="txt">
                    <div class="t">Kelas</div>
                    <div class="n">
                      {{ $totalCourses ?: 0 }}
                      <span style="font-weight:900;color:#9ca3af;">•</span>
                      <span style="font-weight:900;color:#374151;">S {{ $finished }}</span>
                      <span style="font-weight:900;color:#9ca3af;">•</span>
                      <span style="font-weight:900;color:#374151;">P {{ $inProgress }}</span>
                      <span style="font-weight:900;color:#9ca3af;">•</span>
                      <span style="font-weight:900;color:#374151;">B {{ $notStarted }}</span>
                    </div>
                  </div>
                </div>

                <div class="stat-mini">
                  <div class="ico"><x-heroicon-o-clipboard-document-check /></div>
                  <div class="txt">
                    <div class="t">Quiz</div>
                    <div class="n">
                      {{ $quizDone }}
                      <span style="font-weight:900;color:#9ca3af;">•</span>
                      Rata² {{ is_null($avgScore) ? '-' : $avgScore }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="stat-row" style="margin-top:10px;">
                @if($canVideo)<span class="pill"><x-heroicon-o-play-circle /> Video</span>@endif
                @if($canComments)<span class="pill"><x-heroicon-o-chat-bubble-left-ellipsis /> Diskusi</span>@endif
                @if($canCert)<span class="pill"><x-heroicon-o-trophy /> Sertifikat</span>@endif
                @if($canDownload)<span class="pill"><x-heroicon-o-arrow-down-tray /> File</span>@endif
              </div>
            </div>
          </div>
        @endif
      </header>
    </div>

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
