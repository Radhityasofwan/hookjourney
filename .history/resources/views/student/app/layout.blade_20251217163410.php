<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- OPTIMASI: Native App Feel (View Transitions) --}}
    <meta name="view-transition" content="same-origin">

    {{-- PWA Meta --}}
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#ffffff">

    @php
        /** @var \App\Models\Merchant $merchant */
        $user = auth()->guard('student')->user();

        // 1. DATA ESSENTIAL SAJA (Ringan)
        // Eager load package untuk hindari query berulang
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

        // 3. STATISTIK RINGAN (Tanpa Looping Berat)
        $stats = [
            'days_left' => 0,
            'exp_text' => 'Selamanya',
            'exp_color' => 'bg-emerald-500',
            'quiz_avg' => 0,
            'completed_lessons' => 0,
            'cert_count' => 0,
        ];

        if ($user) {
            // A. Expiration (Ringan: Date calc)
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

            // B. Quiz Avg (Ringan: Aggregate Query)
            // Mengambil rata-rata langsung dari DB, bukan loop di PHP
            $stats['quiz_avg'] = round(\App\Models\QuizAttempt::where('user_id', $user->id)
                ->whereHas('quiz', fn($q) => $q->where('merchant_id', $merchant->id))
                ->avg('score') ?? 0);

            // C. Completed Lessons (Ringan: Count Query)
            $stats['completed_lessons'] = \App\Models\LessonProgress::where('user_id', $user->id)
                ->whereHas('lesson', fn($q) => $q->where('merchant_id', $merchant->id))
                ->whereNotNull('completed_at')
                ->count();
            
            // D. Sertifikat (Ringan: Count Query)
            $stats['cert_count'] = \App\Models\Certificate::where('user_id', $user->id)
                ->whereHas('course', fn($q) => $q->where('merchant_id', $merchant->id))
                ->count();
        }
    @endphp

    <title>@yield('title', $appName)</title>

    {{-- Fallback Icon --}}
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
        touch-action: manipulation; /* Optimasi Touch */
        -webkit-tap-highlight-color: transparent;
      }
      .hide-scroll::-webkit-scrollbar { display: none; }
      .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }

      /* Loader Line */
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

      /* View Transitions */
      ::view-transition-old(root), ::view-transition-new(root) {
          animation-duration: 0.2s;
      }
    </style>
</head>

<body class="antialiased text-slate-800 relative" x-data="{ chatOpen: false }">

    <div id="loader" class="loader-line"></div>

    {{-- Background Decoration Statis (Ringan) --}}
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden bg-slate-50">
        {{-- Menggunakan gradient radial statis, bukan elemen terpisah yang banyak --}}
        <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] rounded-full bg-blue-100/40 blur-[80px]"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] rounded-full bg-purple-100/40 blur-[80px]"></div>
        <div class="absolute inset-0 opacity-[0.3]" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 24px 24px;"></div>
    </div>

    <!-- MAIN APP SHELL -->
    <div class="mx-auto max-w-[480px] min-h-screen relative shadow-2xl flex flex-col bg-white/40 backdrop-blur-sm border-x border-white/20 overflow-x-hidden">

        <!-- HEADER -->
        <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-xl rounded-b-[40px] shadow-[0_10px_40px_-10px_rgba(0,0,0,0.05)] border-b border-slate-100 transition-all duration-300">
            
            <!-- Top Bar -->
            <div class="pt-[calc(var(--safe-top)+12px)] px-6 flex items-center justify-between mb-4">
                <a href="/{{ $slug }}/app" wire:navigate class="flex items-center gap-3 group">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" class="w-10 h-10 rounded-[12px] object-cover shadow-sm border border-slate-100" alt="Logo">
                    @else
                        <div class="w-10 h-10 rounded-[12px] bg-[var(--theme)] flex items-center justify-center shadow-lg shadow-indigo-500/20 text-white font-bold text-lg">
                            {{ substr($appName, 0, 1) }}
                        </div>
                    @endif
                    <div class="flex flex-col">
                        <span class="text-[15px] font-black leading-tight text-slate-900">{{ $appName }}</span>
                        <span class="text-[11px] font-semibold text-slate-400">Student Area</span>
                    </div>
                </a>

                <form action="/{{ $slug }}/logout" method="POST">
                    @csrf
                    <button type="submit" class="w-9 h-9 rounded-full bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-500 active:bg-slate-200 transition-colors">
                        <x-heroicon-o-arrow-right-on-rectangle class="w-5 h-5" />
                    </button>
                </form>
            </div>

            <!-- Stats Carousel (Simplified & Fast) -->
            <div class="flex overflow-x-auto hide-scroll snap-x snap-mandatory px-6 gap-3 pb-6">
                
                {{-- Card 1: Membership --}}
                <div class="snap-center shrink-0 w-[260px] h-[140px] p-5 rounded-[28px] relative overflow-hidden shadow-lg group">
                    <div class="absolute inset-0 bg-[var(--theme)]"></div>
                    <div class="absolute inset-0 bg-gradient-to-tr from-black/20 to-transparent"></div>
                    
                    <div class="relative z-10 flex flex-col justify-between h-full text-white">
                        <div class="flex justify-between items-start">
                            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/10">
                                <span class="w-1.5 h-1.5 rounded-full {{ $stats['exp_color'] }} shadow-[0_0_4px_currentColor]"></span>
                                <span class="text-[10px] font-bold">Aktif</span>
                            </div>
                            <x-heroicon-m-identification class="w-5 h-5 text-white/80" />
                        </div>
                        <div>
                            <h3 class="text-[20px] font-black leading-tight tracking-tight">
                                {{ $membership->package->name ?? 'Membership' }}
                            </h3>
                            <p class="text-[11px] text-white/70 mt-1">{{ $stats['exp_text'] }}</p>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Progress (Aggregate) --}}
                <div class="snap-center shrink-0 w-[130px] h-[140px] p-4 rounded-[28px] bg-white border border-slate-100 shadow-sm flex flex-col justify-between relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-3 opacity-10">
                        <x-heroicon-s-book-open class="w-16 h-16 text-blue-600" />
                    </div>
                    <div class="w-9 h-9 rounded-[14px] bg-blue-50 text-blue-600 flex items-center justify-center relative z-10">
                        <x-heroicon-s-book-open class="w-5 h-5" />
                    </div>
                    <div class="relative z-10">
                        <div class="text-2xl font-black text-slate-800">{{ $stats['completed_lessons'] }}</div>
                        <div class="text-[10px] font-bold text-slate-400 mt-0.5">Materi Selesai</div>
                    </div>
                </div>

                {{-- Card 3: Quiz Score --}}
                <div class="snap-center shrink-0 w-[130px] h-[140px] p-4 rounded-[28px] bg-white border border-slate-100 shadow-sm flex flex-col justify-between relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-3 opacity-10">
                        <x-heroicon-s-star class="w-16 h-16 text-amber-600" />
                    </div>
                    <div class="w-9 h-9 rounded-[14px] bg-amber-50 text-amber-600 flex items-center justify-center relative z-10">
                        <x-heroicon-s-star class="w-5 h-5" />
                    </div>
                    <div class="relative z-10">
                        <div class="text-2xl font-black text-slate-800">{{ $stats['quiz_avg'] }}</div>
                        <div class="text-[10px] font-bold text-slate-400 mt-0.5">Rata-rata Kuis</div>
                    </div>
                </div>

                {{-- Card 4: Certificates --}}
                <div class="snap-center shrink-0 w-[130px] h-[140px] p-4 rounded-[28px] bg-white border border-slate-100 shadow-sm flex flex-col justify-between relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-3 opacity-10">
                        <x-heroicon-s-check-badge class="w-16 h-16 text-emerald-600" />
                    </div>
                    <div class="w-9 h-9 rounded-[14px] bg-emerald-50 text-emerald-600 flex items-center justify-center relative z-10">
                        <x-heroicon-s-check-badge class="w-5 h-5" />
                    </div>
                    <div class="relative z-10">
                        <div class="text-2xl font-black text-slate-800">{{ $stats['cert_count'] }}</div>
                        <div class="text-[10px] font-bold text-slate-400 mt-0.5">Sertifikat</div>
                    </div>
                </div>

            </div>
        </header>

        <!-- MAIN CONTENT -->
        {{-- FIX: Padding Bottom Diperbesar (pb-[150px]) untuk menghindari overlap dengan Bottom Nav --}}
        <main class="w-full pb-[150px] px-6 pt-6 relative z-10">
            @if(session('error') || session('locked'))
                <div class="mb-5 p-4 rounded-[20px] bg-red-50 border border-red-100 text-red-700 flex items-center gap-3 shadow-sm">
                    <x-heroicon-s-lock-closed class="w-5 h-5 shrink-0" />
                    <div class="text-xs font-bold leading-relaxed">{{ session('error') ?? session('locked') }}</div>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- BOTTOM NAV -->
        @persist('student-bottom-nav')
        {{-- 
            FIX: 
            1. pointer-events-none di container luar agar area kosong tembus klik.
            2. bottom-0 dengan padding internal (pb-6) agar menempel rapi di bawah tapi visualnya floating.
            3. bg-gradient untuk transisi smooth antara konten dan nav.
        --}}
        <div class="fixed bottom-0 left-0 right-0 z-50 flex justify-center pointer-events-none pb-6 pt-10 bg-gradient-to-t from-white via-white/80 to-transparent">
            <nav class="pointer-events-auto bg-white/90 backdrop-blur-2xl shadow-[0_8px_32px_rgba(0,0,0,0.12)] border border-white/60 rounded-full px-6 py-2.5 flex items-center gap-8 transition-all duration-300">
                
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

        {{-- CHAT OVERLAY (Ringan) --}}
        @if($chatEnabled)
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
                 {{-- Chat Input Placeholder --}}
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
    </script>
    @stack('scripts')
</body>
</html>