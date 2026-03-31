<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <meta name="view-transition" content="same-origin">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#ffffff">

    @php
        /** @var \App\Models\Merchant $merchant */
        $user = auth()->guard('student')->user();

        // 1. DATA ESSENTIAL
        $membership = $membership ?? ($user?->memberships()->where('merchant_id', $merchant->id)->with('package')->first());
        $branding   = $merchant->branding ?? null;
        $appName    = $branding?->app_name ?: ($merchant->name ?? 'Student App');
        $theme      = $branding?->theme_color ?: '#111827';
        $bg         = $branding?->background_color ?: '#F8FAFC';
        $ver        = (int)($branding?->updated_version ?: 1);
        $slug       = $merchant->slug ?? null;
        $logoUrl    = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;

        // 2. FEATURE CHECK
        $feature = function (string $key) use ($membership, $merchant) {
            if ($membership && method_exists($membership, 'featureEnabled')) return (bool) $membership->featureEnabled($key);
            if (method_exists($merchant, 'featureEnabled')) return (bool) $merchant->featureEnabled($key);
            return false;
        };
        $chatEnabled = $feature('chatbot');

        // Deteksi Halaman Immersive
        $isChatbotPage = request()->is('*/chatbot');
        $isQuizPage    = request()->is('*/quiz*'); 
        $isImmersive   = $isChatbotPage || $isQuizPage;

        // 3. STATISTIK RINGAN
        $stats = [
            'days_left' => 0,
            'exp_text' => 'Selamanya',
            'exp_color' => 'bg-emerald-500',
            'quiz_avg' => 0,
            'completed_lessons' => 0,
            'cert_count' => 0,
        ];

        if ($user && !$isImmersive) { 
            if ($membership && $membership->expires_at) {
                $diff = now()->diffInDays($membership->expires_at, false);
                if ($diff < 0) {
                    $stats['exp_text'] = 'Expired';
                    $stats['exp_color'] = 'bg-red-500';
                } elseif ($diff <= 7) {
                    $stats['exp_text'] = intval($diff) . ' hari lagi';
                    $stats['exp_color'] = 'bg-amber-500';
                } else {
                    $stats['exp_text'] = intval($diff) . ' hari lagi';
                    $stats['exp_color'] = 'bg-blue-500';
                }
            }

            $stats['quiz_avg'] = round(\App\Models\QuizAttempt::where('user_id', $user->id)
                ->whereHas('quiz', fn($q) => $q->where('merchant_id', $merchant->id))
                ->avg('score') ?? 0);

            $stats['completed_lessons'] = \App\Models\LessonProgress::where('user_id', $user->id)
                ->whereHas('lesson', fn($q) => $q->where('merchant_id', $merchant->id))
                ->whereNotNull('completed_at')
                ->count();
            
            $stats['cert_count'] = \App\Models\Certificate::where('user_id', $user->id)
                ->whereHas('course', fn($q) => $q->where('merchant_id', $merchant->id))
                ->count();
        }
    @endphp

    <title>@yield('title', $appName)</title>

    <link rel="icon" type="image/png" href="{{ $logoUrl ?? asset('favicon.ico') }}">
    
    @if(!empty($slug))
      <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
      :root {
        --theme: {{ $theme }};
        --bg-color: {{ $bg }};
        --safe-top: env(safe-area-inset-top, 20px);
        --safe-bottom: env(safe-area-inset-bottom, 20px);
      }
      body {
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        background-color: var(--bg-color);
        overflow: hidden; 
        height: 100dvh; 
        width: 100vw;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
      }
      .hide-scroll::-webkit-scrollbar { display: none; }
      .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }

      .loader-line {
          height: 3px; width: 100%; position: fixed; top: 0; left: 0; z-index: 9999;
          overflow: hidden; background-color: transparent; display: none;
      }
      .loader-line::before {
          content: ''; position: absolute; left: -50%; height: 3px; width: 40%;
          background-color: var(--theme);
          animation: lineAnim 0.8s cubic-bezier(0.4, 0, 0.2, 1) infinite;
          box-shadow: 0 0 8px var(--theme);
      }
      @keyframes lineAnim {
          0% { left: -40%; width: 10%; }
          50% { left: 20%; width: 80%; }
          100% { left: 100%; width: 100%; }
      }
      ::view-transition-old(root), ::view-transition-new(root) { animation-duration: 0.2s; }
      
      /* Animasi untuk PWA Capsule */
      @keyframes slideDownBounce {
          0% { transform: translate(-50%, -150%); opacity: 0; }
          60% { transform: translate(-50%, 15%); opacity: 1; }
          80% { transform: translate(-50%, -5%); opacity: 1; }
          100% { transform: translate(-50%, 0); opacity: 1; }
      }
    </style>
</head>

<body class="antialiased text-slate-800" x-data="{ chatOpen: false }">

    <div id="loader" class="loader-line"></div>

    {{-- Background Decoration Statis --}}
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden bg-slate-50">
        <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] rounded-full bg-blue-100/40 blur-[80px]"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] rounded-full bg-purple-100/40 blur-[80px]"></div>
        <div class="absolute inset-0 opacity-[0.3]" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 24px 24px;"></div>
    </div>

    <!-- MAIN APP SHELL -->
    <div class="mx-auto max-w-[480px] h-full flex flex-col relative shadow-2xl bg-white/40 backdrop-blur-sm border-x border-white/20 overflow-hidden">

        @if(!$isImmersive)
        <!-- HEADER -->
        <header class="flex-none z-30 bg-white/90 backdrop-blur-xl rounded-b-[40px] shadow-[0_10px_40px_-10px_rgba(0,0,0,0.05)] border-b border-slate-100 relative">
            
            <!-- Top Bar -->
            <div class="pt-[calc(var(--safe-top)+14px)] px-6 flex items-center justify-between mb-5">
                <a href="/{{ $slug }}/app" wire:navigate class="flex items-center gap-3.5 group">
                    {{-- Modern Icon Style --}}
                    @if($logoUrl)
                        <div class="relative w-11 h-11 rounded-[14px] p-[2px] bg-white shadow-sm border border-slate-100 icon-glow overflow-hidden group-active:scale-95 transition-transform">
                            <img src="{{ $logoUrl }}" class="w-full h-full rounded-[12px] object-cover" alt="Logo">
                        </div>
                    @else
                        <div class="w-11 h-11 rounded-[14px] bg-gradient-to-br from-[var(--theme)] to-slate-800 flex items-center justify-center shadow-lg shadow-indigo-500/20 text-white font-bold text-lg border-2 border-white icon-glow group-active:scale-95 transition-transform">
                            {{ substr($appName, 0, 1) }}
                        </div>
                    @endif
                    <div class="flex flex-col justify-center">
                        <span class="text-[16px] font-black leading-none text-slate-900 tracking-tight">{{ $appName }}</span>
                        <span class="text-[11px] font-semibold text-slate-400 mt-1">Student Area</span>
                    </div>
                </a>

                <form action="/{{ $slug }}/logout" method="POST">
                    @csrf
                    <button type="submit" class="w-10 h-10 rounded-full bg-white border border-slate-200/60 flex items-center justify-center text-slate-400 active:bg-slate-100 active:text-rose-500 transition-all shadow-sm">
                        <x-heroicon-o-arrow-right-on-rectangle class="w-5 h-5" />
                    </button>
                </form>
            </div>

            <!-- Stats Carousel -->
            <div class="flex overflow-x-auto hide-scroll snap-x snap-mandatory px-6 gap-3 pb-6 items-stretch">
                
                {{-- Card 1: Membership (BANNER UTAMA) --}}
                <div class="snap-center shrink-0 w-[85vw] max-w-[340px] h-[180px] p-6 rounded-[32px] relative overflow-hidden shadow-lg group bg-[var(--theme)] transition-transform active:scale-[0.99]">
                    <div class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent mix-blend-overlay"></div>
                    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full border-[15px] border-white/5 blur-sm opacity-50"></div>
                    <div class="absolute -left-10 -bottom-10 w-40 h-40 rounded-full bg-white/10 blur-xl"></div>
                    
                    <div class="relative z-10 flex flex-col justify-between h-full text-white">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-white/60 mb-1.5">Paket Aktif</span>
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/10 self-start shadow-inner">
                                    <span class="relative flex h-2 w-2">
                                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $stats['exp_color'] }} opacity-75"></span>
                                      <span class="relative inline-flex rounded-full h-2 w-2 {{ $stats['exp_color'] }}"></span>
                                    </span>
                                    <span class="text-[11px] font-bold tracking-wide">Premium Access</span>
                                </div>
                            </div>
                            <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center backdrop-blur-sm border border-white/10 shadow-sm">
                                <x-heroicon-m-identification class="w-5 h-5 text-white" />
                            </div>
                        </div>
                        <div>
                            <h3 class="text-[26px] font-black leading-tight tracking-tight drop-shadow-sm truncate pr-4">
                                {{ $membership->package->name ?? 'Membership' }}
                            </h3>
                            <p class="text-[13px] text-white/80 mt-1 font-medium flex items-center gap-1.5">
                                <x-heroicon-m-calendar class="w-3.5 h-3.5" />
                                {{ $stats['exp_text'] }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Durasi Belajar (AUTO DETECT) --}}
                <div class="snap-center shrink-0 w-[150px] h-[180px] p-5 rounded-[32px] bg-white border border-slate-100 shadow-[0_8px_20px_rgba(0,0,0,0.03)] flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-[0.03] transform rotate-12 group-hover:scale-110 transition-transform duration-500">
                        <x-heroicon-s-clock class="w-32 h-32 text-rose-600" />
                    </div>
                    
                    <div class="flex justify-between items-start relative z-10">
                        <div class="w-10 h-10 rounded-[14px] bg-rose-50 text-rose-500 flex items-center justify-center shadow-sm">
                            <x-heroicon-s-clock class="w-5 h-5" />
                        </div>
                        <div class="w-2 h-2 bg-rose-500 rounded-full animate-pulse mt-1 mr-1"></div>
                    </div>

                    <div class="relative z-10">
                        <div class="text-[24px] font-black text-slate-800 leading-none tracking-tight" id="usageDuration">0m</div>
                        <div class="text-[11px] font-bold text-slate-400 mt-1.5">Fokus Hari Ini</div>
                        <div class="mt-3 flex items-end gap-1 h-4 opacity-50">
                            <div class="w-1.5 bg-rose-200 rounded-t-sm h-[40%]"></div>
                            <div class="w-1.5 bg-rose-300 rounded-t-sm h-[70%]"></div>
                            <div class="w-1.5 bg-rose-400 rounded-t-sm h-[50%]"></div>
                            <div class="w-1.5 bg-rose-500 rounded-t-sm h-[100%] animate-pulse"></div>
                        </div>
                    </div>
                </div>

                {{-- Card 3: Materi Selesai --}}
                <div class="snap-center shrink-0 w-[150px] h-[180px] p-5 rounded-[32px] bg-white border border-slate-100 shadow-[0_8px_20px_rgba(0,0,0,0.03)] flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-[0.03] transform rotate-12">
                        <x-heroicon-s-book-open class="w-32 h-32 text-blue-600" />
                    </div>
                    <div class="w-10 h-10 rounded-[14px] bg-blue-50 text-blue-600 flex items-center justify-center shadow-sm relative z-10">
                        <x-heroicon-s-book-open class="w-5 h-5" />
                    </div>
                    <div class="relative z-10">
                        <div class="text-[24px] font-black text-slate-800 leading-none tracking-tight">{{ $stats['completed_lessons'] }}</div>
                        <div class="text-[11px] font-bold text-slate-400 mt-1.5">Materi Selesai</div>
                        {{-- Mini Progress Bar --}}
                         @php
                            $totalLessonsCalc = $stats['total_lessons'] ?? 0;
                            $completionPct = $totalLessonsCalc > 0 ? min(100, ($stats['completed_lessons'] / $totalLessonsCalc) * 100) : 0;
                        @endphp
                        <div class="mt-3 w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-blue-500 h-full rounded-full" style="width: {{ $completionPct }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Card 4: Rata-rata Kuis --}}
                <div class="snap-center shrink-0 w-[150px] h-[180px] p-5 rounded-[32px] bg-white border border-slate-100 shadow-[0_8px_20px_rgba(0,0,0,0.03)] flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-[0.03] transform rotate-12">
                        <x-heroicon-s-star class="w-32 h-32 text-amber-500" />
                    </div>
                    <div class="w-10 h-10 rounded-[14px] bg-amber-50 text-amber-600 flex items-center justify-center shadow-sm relative z-10">
                        <x-heroicon-s-star class="w-5 h-5" />
                    </div>
                    <div class="relative z-10">
                        <div class="text-[24px] font-black text-slate-800 leading-none tracking-tight">{{ $stats['quiz_avg'] }}</div>
                        <div class="text-[11px] font-bold text-slate-400 mt-1.5">Avg Score</div>
                        <div class="mt-3 flex gap-0.5 text-amber-300">
                            @for($i=0; $i<5; $i++)
                                <x-heroicon-s-star class="w-3 h-3 {{ $i < round($stats['quiz_avg']/20) ? 'text-amber-400' : '' }}" />
                            @endfor
                        </div>
                    </div>
                </div>

                {{-- Card 5: Sertifikat --}}
                <div class="snap-center shrink-0 w-[150px] h-[180px] p-5 rounded-[32px] bg-white border border-slate-100 shadow-[0_8px_20px_rgba(0,0,0,0.03)] flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-[0.03] transform rotate-12">
                        <x-heroicon-s-check-badge class="w-32 h-32 text-emerald-600" />
                    </div>
                    <div class="w-10 h-10 rounded-[14px] bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-sm relative z-10">
                        <x-heroicon-s-check-badge class="w-5 h-5" />
                    </div>
                    <div class="relative z-10">
                        <div class="text-[24px] font-black text-slate-800 leading-none tracking-tight">{{ $stats['cert_count'] }}</div>
                        <div class="text-[11px] font-bold text-slate-400 mt-1.5">Sertifikat</div>
                        <div class="mt-3 inline-flex px-2 py-0.5 bg-emerald-50 border border-emerald-100 rounded text-[9px] font-bold text-emerald-600">
                            Terverifikasi
                        </div>
                    </div>
                </div>

            </div>
        </header>
        @endif

        <!-- MAIN CONTENT -->
        <main class="flex-1 w-full overflow-y-auto scroll-smooth {{ $isImmersive ? 'pb-0' : 'pb-[150px] px-6 pt-6' }} relative z-10">
            @if(session('error') || session('locked'))
                <div class="mb-5 p-4 rounded-[20px] bg-red-50 border border-red-100 text-red-700 flex items-center gap-3 shadow-sm animate-pulse">
                    <x-heroicon-s-lock-closed class="w-5 h-5 shrink-0" />
                    <div class="text-xs font-bold leading-relaxed">{{ session('error') ?? session('locked') }}</div>
                </div>
            @endif

            @yield('content')
        </main>

        @if(!$isImmersive)
        <!-- BOTTOM NAV -->
        @persist('student-bottom-nav')
        <div class="fixed bottom-0 left-0 right-0 z-50 flex justify-center pointer-events-none pb-6 pt-10 bg-gradient-to-t from-white via-white/80 to-transparent">
            <nav class="pointer-events-auto bg-white/90 backdrop-blur-2xl shadow-[0_8px_32px_rgba(0,0,0,0.12)] border border-white/60 rounded-full px-6 py-2.5 flex items-center gap-8 transition-all duration-300 ring-1 ring-black/5">
                
                @php
                    $navBase = "relative p-2.5 rounded-full transition-all duration-200 group active:scale-90";
                    $navActive = "text-[var(--theme)] bg-[var(--theme)]/10";
                    $navInactive = "text-slate-400 hover:text-slate-600";
                @endphp

                <a href="/{{ $slug }}/app" wire:navigate onclick="updateNav(this)"
                   class="{{ $navBase }} {{ request()->is('*/app') ? $navActive : $navInactive }}" aria-label="Home">
                    <x-heroicon-s-home class="w-6 h-6" />
                </a>

                @if($chatEnabled)
                <a href="/{{ $slug }}/app/chatbot" wire:navigate onclick="updateNav(this)"
                   class="{{ $navBase }} {{ request()->is('*/chatbot') ? $navActive : $navInactive }}" aria-label="Chat">
                    <x-heroicon-s-chat-bubble-left-right class="w-6 h-6" />
                </a>
                @endif

                <a href="/{{ $slug }}/app/profile" wire:navigate onclick="updateNav(this)"
                   class="{{ $navBase }} {{ request()->is('*/profile') ? $navActive : $navInactive }}" aria-label="Profile">
                    <x-heroicon-s-user class="w-6 h-6" />
                </a>
            </nav>
        </div>
        @endpersist
        @endif

        {{-- CHAT OVERLAY --}}
        @if($chatEnabled && !$isImmersive)
            @persist('chat-overlay')
            <div x-show="chatOpen" style="display:none;" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="translate-y-full"
                 x-transition:enter-end="translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="translate-y-0"
                 x-transition:leave-end="translate-y-full"
                 class="fixed inset-0 z-[60] bg-white flex flex-col">
                 <div class="px-6 pt-[calc(var(--safe-top)+12px)] pb-4 border-b flex justify-between items-center bg-white/95 backdrop-blur sticky top-0">
                    <span class="font-bold text-lg text-slate-800">Mentor AI</span>
                    <button @click="chatOpen=false" class="p-2 bg-slate-50 rounded-full text-slate-500"><x-heroicon-s-x-mark class="w-6 h-6"/></button>
                 </div>
                 <div id="chatBody" class="flex-1 overflow-y-auto p-5 space-y-4 bg-slate-50"></div>
                 <div class="p-4 border-t bg-white">
                    <div class="h-12 bg-slate-100 rounded-full w-full"></div>
                 </div>
            </div>
            @endpersist
        @endif

    </div>

    @livewireScripts
    <script>
        document.addEventListener('livewire:navigating', () => { document.getElementById('loader').style.display = 'block'; });
        document.addEventListener('livewire:navigated', () => { document.getElementById('loader').style.display = 'none'; });
        
        function updateNav(el) {
            el.style.transform = "scale(0.9)";
            setTimeout(() => el.style.transform = "scale(1)", 150);
        }

        // --- Usage Duration Tracker (Reset at Midnight) ---
        (function() {
            const STORAGE_KEY = 'app_usage_seconds';
            const DATE_KEY = 'app_usage_date';
            
            // Menggunakan waktu lokal untuk mendapatkan tanggal "YYYY-MM-DD"
            function getLocalTodayStr() {
                const d = new Date();
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }
            
            function loadUsage() {
                try {
                    const savedDate = localStorage.getItem(DATE_KEY);
                    const today = getLocalTodayStr();
                    
                    if (savedDate !== today) {
                        // Reset jika tanggal berbeda
                        localStorage.setItem(DATE_KEY, today);
                        localStorage.setItem(STORAGE_KEY, 0);
                        return 0;
                    }
                    return parseInt(localStorage.getItem(STORAGE_KEY) || 0);
                } catch(e) { return 0; }
            }

            // Inisialisasi awal
            let seconds = loadUsage();
            const el = document.getElementById('usageDuration');
            
            function formatTime(s) {
                if (s < 60) return s + 'd'; // d = detik (sementara, nanti bisa 'm' kalau sudah semenit)
                // Agar lebih rapi, di bawah 1 menit bisa '1m' atau tetap detik
                if (s < 60) return '< 1m'; 
                
                const h = Math.floor(s / 3600);
                const m = Math.floor((s % 3600) / 60);
                
                if (h > 0) return `${h}j ${m}m`;
                return `${m}m`;
            }

            if(el) el.innerText = formatTime(seconds);

            // Update setiap 1 detik
            setInterval(() => {
                const today = getLocalTodayStr();
                const savedDate = localStorage.getItem(DATE_KEY);

                // Cek reset setiap detik (agar tepat saat pergantian hari)
                if (savedDate !== today) {
                    seconds = 0;
                    localStorage.setItem(DATE_KEY, today);
                    localStorage.setItem(STORAGE_KEY, 0);
                } else {
                    seconds++;
                }
                
                // Simpan ke storage setiap 5 detik (mengurangi I/O)
                if (seconds % 5 === 0) { 
                    localStorage.setItem(STORAGE_KEY, seconds); 
                }
                
                if(el) el.innerText = formatTime(seconds);
            }, 1000);
        })();
    </script>
    @stack('scripts')
</body>
</html>