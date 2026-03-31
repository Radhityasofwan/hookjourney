<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        /** @var \App\Models\Merchant $merchant */
        $user = auth()->guard('student')->user();

        // --- DATA & BRANDING ---
        $membership = $membership ?? ($user?->memberships()->where('merchant_id', $merchant->id)->first());
        $branding   = $merchant->branding ?? null;
        $appName    = $branding?->app_name ?: ($merchant->name ?? 'Student App');
        $theme      = $branding?->theme_color ?: '#111827';
        $bg         = $branding?->background_color ?: '#F3F4F6';
        $ver        = (int)($branding?->updated_version ?: 1);
        $slug       = $merchant->slug ?? null;
        $logoUrl    = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;

        // --- FEATURE FLAGS (Tetap disimpan untuk logic check, tapi tidak ditampilkan mentah) ---
        $feature = function (string $key) use ($membership, $merchant) {
            if ($membership && method_exists($membership, 'featureEnabled')) return (bool) $membership->featureEnabled($key);
            if (method_exists($merchant, 'featureEnabled')) return (bool) $merchant->featureEnabled($key);
            return false;
        };
        $chatEnabled = $feature('chatbot');

        // --- LOGIC STATS & EXPIRATION (New) ---
        // 1. Expiration
        $daysLeft = null;
        $expText  = 'Selamanya';
        $expColor = 'text-emerald-600 bg-emerald-50 border-emerald-100';

        if ($membership && $membership->ends_at) {
            $daysLeft = now()->diffInDays($membership->ends_at, false);
            if ($daysLeft < 0) {
                $expText = 'Expired';
                $expColor = 'text-red-600 bg-red-50 border-red-100';
            } elseif ($daysLeft <= 7) {
                $expText = intval($daysLeft) . ' hari lagi';
                $expColor = 'text-amber-600 bg-amber-50 border-amber-100';
            } else {
                $expText = intval($daysLeft) . ' hari lagi';
                $expColor = 'text-blue-600 bg-blue-50 border-blue-100';
            }
        }

        // 2. Stats (Mockup Logic - Silakan sesuaikan dengan Relation Anda)
        // Contoh: $user->courses()->wherePivot('status', 'completed')->count();
        $stats = [
            'done' => 0,      // Jumlah kelas selesai
            'process' => 0,   // Jumlah kelas sedang jalan
            'quiz_avg' => 0,  // Rata-rata nilai quiz
            'quiz_count' => 0 // Jumlah quiz dikerjakan
        ];

        // Chat History
        $history = ($chatEnabled && $user)
            ? \App\Models\ChatbotLog::where('merchant_id', $merchant->id)
                ->where('user_id', $user->id)
                ->latest()
                ->take(10)
                ->get()
                ->reverse()
            : collect();
    @endphp

    <title>@yield('title', $appName)</title>

    {{-- PWA Manifest --}}
    @if(!empty($slug))
      <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
    @endif
    <meta name="theme-color" content="{{ $theme }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    {{-- Vite (Tailwind v4 + Alpine.js inside app.js) --}}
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
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
        background-color: var(--bg-color);
        /* Pola background halus */
        background-image: radial-gradient(at 0% 0%, rgba(255,255,255,0.8) 0px, transparent 50%),
                          radial-gradient(at 100% 0%, rgba(255,255,255,0.8) 0px, transparent 50%);
        -webkit-tap-highlight-color: transparent;
      }
      /* Hide Scrollbar but keep functionality for Horizontal Scroll */
      .hide-scroll::-webkit-scrollbar { display: none; }
      .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }

      /* Smooth Page Transitions */
      .page-transition {
          animation: fadeSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
      }
      @keyframes fadeSlideUp {
          from { opacity: 0; transform: translateY(10px); filter: blur(2px); }
          to { opacity: 1; transform: translateY(0); filter: blur(0); }
      }
    </style>
</head>

<body class="antialiased text-slate-800" x-data="{ chatOpen: false }">

    <!-- TOP LOADING BAR -->
    <div class="fixed top-0 left-0 right-0 h-1 z-[100] pointer-events-none" id="top-loader" style="display:none;">
        <div class="h-full bg-[var(--theme)] animate-pulse rounded-r-full" style="width: 60%"></div>
    </div>

    <!-- APP SHELL CONTAINER -->
    <div class="mx-auto max-w-[480px] min-h-screen relative bg-[var(--bg-color)] shadow-2xl overflow-hidden flex flex-col">

        <!-- HEADER: SUPER ROUNDED & MODERN -->
        <header class="relative z-30 bg-white rounded-b-[40px] shadow-[0_20px_40px_-12px_rgba(0,0,0,0.06)] border-b border-white/50">
            
            <!-- 1. Top Bar Branding -->
            <div class="pt-[calc(var(--safe-top)+12px)] px-6 pb-2 flex items-center justify-between">
                <a href="/{{ $slug }}/app" wire:navigate.prefetch class="flex items-center gap-3 group">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" class="w-10 h-10 rounded-[14px] object-cover shadow-sm border border-slate-100 group-active:scale-95 transition-transform" alt="Logo">
                    @else
                        <div class="w-10 h-10 rounded-[14px] bg-slate-100 flex items-center justify-center border border-slate-200">
                            <span class="text-xl font-bold text-[var(--theme)]">{{ substr($appName, 0, 1) }}</span>
                        </div>
                    @endif
                    <div class="flex flex-col">
                        <span class="text-[15px] font-bold leading-tight tracking-tight text-slate-900">{{ $appName }}</span>
                        <span class="text-[11px] font-medium text-slate-400">Student Portal</span>
                    </div>
                </a>

                <div class="flex items-center gap-3">
                    @if($chatEnabled)
                        <button @click="chatOpen = true" class="relative w-10 h-10 rounded-full bg-slate-50 border border-slate-100 flex items-center justify-center text-slate-600 active:bg-slate-100 transition-colors">
                            <x-heroicon-o-chat-bubble-left-right class="w-5 h-5" />
                            <!-- Dot Indicator -->
                            <span class="absolute top-2 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                        </button>
                    @endif
                    
                    <form action="/{{ $slug }}/logout" method="POST">
                        @csrf
                        <button type="submit" class="w-10 h-10 rounded-full bg-slate-50 border border-slate-100 flex items-center justify-center text-slate-600 active:bg-slate-100 transition-colors">
                            <x-heroicon-o-arrow-right-on-rectangle class="w-5 h-5" />
                        </button>
                    </form>
                </div>
            </div>

            <!-- 2. SCROLLABLE STATS CARDS (Premium Feel) -->
            <div class="mt-4 pb-6 overflow-x-auto hide-scroll px-6 flex items-stretch gap-3 snap-x snap-mandatory">
                
                <!-- Card 1: Membership (Primary) -->
                <div class="snap-start shrink-0 w-[160px] p-4 rounded-[24px] bg-slate-900 text-white flex flex-col justify-between shadow-lg relative overflow-hidden group">
                    <!-- Decor -->
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full blur-2xl -mr-10 -mt-10"></div>
                    
                    <div class="flex items-start justify-between relative z-10">
                        <div class="p-1.5 bg-white/20 backdrop-blur-md rounded-[10px]">
                            <x-heroicon-s-identification class="w-4 h-4 text-white" />
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider opacity-60">PLAN</span>
                    </div>
                    <div class="mt-4 relative z-10">
                        <div class="text-[13px] font-medium text-slate-300 leading-tight">Paket Aktif</div>
                        <div class="text-[15px] font-bold truncate mt-0.5">{{ $membership?->package_name ?? 'Free' }}</div>
                        
                        <!-- Expired Badge -->
                        <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 backdrop-blur-sm border border-white/10">
                            <div class="w-1.5 h-1.5 rounded-full {{ $daysLeft !== null && $daysLeft < 7 ? 'bg-red-400' : 'bg-emerald-400' }}"></div>
                            <span class="text-[10px] font-bold">{{ $expText }}</span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Learning Progress -->
                <div class="snap-start shrink-0 w-[150px] p-4 rounded-[24px] bg-white border border-slate-100 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div class="p-1.5 bg-blue-50 text-blue-600 rounded-[10px]">
                            <x-heroicon-s-book-open class="w-4 h-4" />
                        </div>
                    </div>
                    <div>
                        <div class="text-[24px] font-black text-slate-800 leading-none">
                            {{ $stats['process'] }}<span class="text-sm font-medium text-slate-400 ml-1">kls</span>
                        </div>
                        <div class="text-[11px] font-bold text-slate-400 mt-1 uppercase tracking-wide">Sedang Jalan</div>
                        
                        <div class="mt-2 h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-blue-500 rounded-full" style="width: 45%"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Quiz Stats -->
                <div class="snap-start shrink-0 w-[150px] p-4 rounded-[24px] bg-white border border-slate-100 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div class="p-1.5 bg-amber-50 text-amber-600 rounded-[10px]">
                            <x-heroicon-s-trophy class="w-4 h-4" />
                        </div>
                        @if($stats['quiz_count'] > 0)
                            <span class="text-[10px] font-bold text-amber-600">{{ $stats['quiz_count'] }}x Quiz</span>
                        @endif
                    </div>
                    <div>
                        <div class="text-[24px] font-black text-slate-800 leading-none">
                            {{ $stats['quiz_avg'] }}
                        </div>
                        <div class="text-[11px] font-bold text-slate-400 mt-1 uppercase tracking-wide">Avg Score</div>
                         <div class="mt-2 text-[10px] text-slate-400">
                             Total {{ $stats['done'] }} materi selesai
                         </div>
                    </div>
                </div>

            </div>
        </header>

        <!-- MAIN CONTENT -->
        <main class="flex-1 w-full pb-[100px] px-5 pt-6 page-transition">
            <!-- Flash Messages -->
            @if(session('status') || session('error'))
                <div x-data="{ show: true }" x-show="show" class="mb-5 p-4 rounded-[20px] flex items-center gap-3 shadow-sm border {{ session('error') ? 'bg-red-50 border-red-100 text-red-700' : 'bg-emerald-50 border-emerald-100 text-emerald-700' }}">
                    @if(session('error')) <x-heroicon-s-x-circle class="w-5 h-5 shrink-0"/>
                    @else <x-heroicon-s-check-circle class="w-5 h-5 shrink-0"/> @endif
                    <div class="text-xs font-bold">{{ session('status') ?? session('error') }}</div>
                    <button @click="show = false" class="ml-auto opacity-50"><x-heroicon-s-x-mark class="w-4 h-4"/></button>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- BOTTOM NAV: FLOATING PILL -->
        @persist('student-bottom-nav')
        <div class="fixed bottom-[max(20px,env(safe-area-inset-bottom))] left-0 right-0 z-40 flex justify-center pointer-events-none">
            <nav class="pointer-events-auto bg-white/90 backdrop-blur-xl border border-white/40 shadow-[0_8px_32px_rgba(0,0,0,0.12)] rounded-[24px] p-1.5 flex items-center gap-1 mx-4 max-w-[380px] w-full">
                
                @php
                    $navClass = "flex-1 flex flex-col items-center justify-center gap-1 py-3 px-2 rounded-[20px] transition-all duration-300 group relative overflow-hidden";
                    $activeClass = "text-[var(--theme)] bg-slate-50/80 shadow-sm";
                    $inactiveClass = "text-slate-400 hover:text-slate-600 hover:bg-slate-50/50";
                @endphp

                <!-- Home -->
                <a href="/{{ $slug }}/app" wire:navigate.prefetch onclick="updateNav('home')"
                   class="{{ $navClass }} {{ request()->is('*/app') ? $activeClass : $inactiveClass }}" data-nav="home">
                    <x-heroicon-s-home class="w-6 h-6 transition-transform group-active:scale-90" />
                    <span class="text-[10px] font-bold">Home</span>
                </a>

                <!-- Courses / Chat -->
                @if($chatEnabled)
                    <a href="/{{ $slug }}/app/chatbot" wire:navigate.prefetch onclick="updateNav('chat')"
                       class="{{ $navClass }} {{ request()->is('*/chatbot') ? $activeClass : $inactiveClass }}" data-nav="chat">
                        <x-heroicon-s-chat-bubble-left-right class="w-6 h-6 transition-transform group-active:scale-90" />
                        <span class="text-[10px] font-bold">Chat</span>
                    </a>
                @else
                    <a href="/{{ $slug }}/app" wire:navigate.prefetch 
                       class="{{ $navClass }} {{ $inactiveClass }}">
                        <x-heroicon-s-academic-cap class="w-6 h-6" />
                        <span class="text-[10px] font-bold">Kelas</span>
                    </a>
                @endif

                <!-- Profile -->
                <a href="/{{ $slug }}/app/profile" wire:navigate.prefetch onclick="updateNav('profile')"
                   class="{{ $navClass }} {{ request()->is('*/profile') ? $activeClass : $inactiveClass }}" data-nav="profile">
                    <x-heroicon-s-user class="w-6 h-6 transition-transform group-active:scale-90" />
                    <span class="text-[10px] font-bold">Profil</span>
                </a>
            </nav>
        </div>
        @endpersist

        <!-- CHAT MODAL (Alpine Powered) -->
        @if($chatEnabled)
            @persist('chat-overlay')
            <div x-show="chatOpen" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-full"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-full"
                 class="fixed inset-0 z-[60] bg-white flex flex-col"
                 style="display: none;">
                 
                 <!-- Chat Header -->
                 <div class="px-6 pt-[calc(var(--safe-top)+10px)] pb-4 border-b border-slate-100 flex items-center justify-between bg-white/80 backdrop-blur-md sticky top-0 z-10">
                     <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-[var(--theme)] flex items-center justify-center text-white shadow-lg shadow-indigo-500/30">
                            <x-heroicon-s-sparkles class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="font-black text-slate-800 text-lg">Mentor AI</div>
                            <div class="text-xs text-slate-400 font-medium">Selalu aktif 24/7</div>
                        </div>
                     </div>
                     <button @click="chatOpen = false" class="w-9 h-9 rounded-full bg-slate-50 border border-slate-100 flex items-center justify-center text-slate-800">
                         <x-heroicon-s-x-mark class="w-5 h-5" />
                     </button>
                 </div>

                 <!-- Chat Body (Copy Logic JS from old file here, wrapped in Alpine if preferred, or keep Vanilla for logic) -->
                 <div id="chatBody" class="flex-1 overflow-y-auto p-5 space-y-4 bg-slate-50">
                    <!-- History & Messages rendered via JS/Blade -->
                    @foreach($history as $log)
                        <div class="{{ 'flex w-full ' . 'justify-end' }}">
                             <div class="max-w-[85%] p-3.5 rounded-[20px] rounded-tr-none bg-[var(--theme)] text-white text-[14px] shadow-sm">
                                {{ $log->question }}
                             </div>
                        </div>
                        <div class="flex w-full justify-start">
                             <div class="max-w-[90%] p-4 rounded-[20px] rounded-tl-none bg-white border border-slate-200 text-slate-700 text-[14px] shadow-sm leading-relaxed">
                                {!! nl2br(e($log->answer)) !!}
                             </div>
                        </div>
                    @endforeach
                 </div>

                 <!-- Chat Input -->
                 <div class="p-4 bg-white border-t border-slate-100 pb-[calc(var(--safe-bottom)+10px)]">
                    <div class="flex gap-2 items-end bg-slate-50 border border-slate-200 p-1.5 rounded-[24px] focus-within:ring-2 focus-within:ring-[var(--theme)] transition-all">
                        <input type="text" id="promptInput" class="flex-1 bg-transparent border-0 focus:ring-0 text-sm p-3 max-h-24" placeholder="Tanya sesuatu..." autocomplete="off">
                        <button id="sendButton" class="p-3 bg-[var(--theme)] text-white rounded-[20px] shadow-md hover:scale-105 active:scale-95 transition-all">
                            <x-heroicon-s-paper-airplane class="w-5 h-5 -ml-0.5 mt-0.5 -rotate-45" />
                        </button>
                    </div>
                 </div>
            </div>
            
            <!-- Re-attach JS Logic for Chat (Simplified) -->
            <script>
                document.addEventListener('alpine:init', () => {
                    // Logic to scroll bottom on open
                    Alpine.effect(() => {
                        if(Alpine.store('chatOpen')) {
                             const b = document.getElementById('chatBody');
                             if(b) b.scrollTop = b.scrollHeight;
                        }
                    });
                });
                // ... (Existing JS for fetchJson and sending messages goes here) ...
                // Pastikan untuk mengupdate ID element agar sesuai dengan markup baru
            </script>
            @endpersist
        @endif

    </div>

    @livewireScripts
    <script>
        // Simple navigation highlighter logic
        function updateNav(key) {
            document.querySelectorAll('[data-nav]').forEach(el => {
                const active = el.getAttribute('data-nav') === key;
                el.classList.toggle('text-[var(--theme)]', active);
                el.classList.toggle('bg-slate-50/80', active);
                el.classList.toggle('text-slate-400', !active);
            });
        }
        document.addEventListener('livewire:navigating', () => {
            document.getElementById('top-loader').style.display = 'block';
        });
        document.addEventListener('livewire:navigated', () => {
            document.getElementById('top-loader').style.display = 'none';
        });
    </script>
    @stack('scripts')
</body>
</html>