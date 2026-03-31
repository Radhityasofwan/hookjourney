<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        /** @var \App\Models\Merchant $merchant */
        $user = auth()->guard('student')->user();

        // 1. DATA UTAMA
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

        // 3. STATISTIK REAL
        $stats = [
            'days_left' => 0,
            'exp_text' => 'Selamanya',
            'exp_color' => 'bg-emerald-400',
            'quiz_avg' => 0,
            'quiz_count' => 0,
            'cert_count' => 0,
            'download_count' => 0,
            'total_courses' => 0,
            'completed_courses' => 0,
            'total_modules' => 0,
            'completed_modules' => 0,
            'total_lessons' => 0,
            'completed_lessons' => 0,
        ];

        if ($user) {
            // A. Expiration Logic
            if ($membership && $membership->expires_at) {
                $diff = now()->diffInDays($membership->expires_at, false);
                $stats['days_left'] = $diff;
                if ($diff < 0) {
                    $stats['exp_text'] = 'Expired';
                    $stats['exp_color'] = 'bg-rose-400';
                } elseif ($diff <= 7) {
                    $stats['exp_text'] = intval($diff) . ' hari lagi';
                    $stats['exp_color'] = 'bg-amber-400';
                } else {
                    $stats['exp_text'] = intval($diff) . ' hari lagi';
                    $stats['exp_color'] = 'bg-blue-400';
                }
            }

            // B. Quiz Stats
            $quizAttempts = \App\Models\QuizAttempt::where('user_id', $user->id)
                ->whereHas('quiz', function($q) use ($merchant) {
                    $q->where('merchant_id', $merchant->id);
                })
                ->get();
            $stats['quiz_count'] = $quizAttempts->count();
            $bestScores = $quizAttempts->groupBy('quiz_id')->map(fn($attempts) => $attempts->max('score'));
            $stats['quiz_avg'] = $bestScores->count() > 0 ? round($bestScores->avg()) : 0;

            // C. Progress Raw
            $progressRaw = \App\Models\LessonProgress::where('user_id', $user->id)
                ->whereHas('lesson', fn($q) => $q->where('merchant_id', $merchant->id))
                ->get();
            
            // D. Sertifikat & Download
            $stats['cert_count'] = \App\Models\Certificate::where('user_id', $user->id)
                ->whereHas('course', fn($q) => $q->where('merchant_id', $merchant->id))
                ->count();

            $stats['download_count'] = $progressRaw->filter(function($p) {
                return $p->lesson && in_array($p->lesson->type, ['file', 'document', 'asset', 'pdf']) && $p->completed_at;
            })->count();

            // E. CALCULATE COURSES, MODULES, LESSONS
            $allCourses = \App\Models\Course::where('merchant_id', $merchant->id)
                ->where('status', 'published')
                ->with(['modules' => function($q) {
                    $q->orderBy('sort_order')->with(['lessons' => function($q2) {
                        $q2->where('is_published', true);
                    }]);
                }])
                ->get();

            $stats['total_courses'] = $allCourses->count();
            $stats['total_modules'] = $allCourses->pluck('modules')->flatten()->count();
            $stats['total_lessons'] = $allCourses->pluck('modules')->flatten()->pluck('lessons')->flatten()->count();

            $completedLessonIds = $progressRaw->whereNotNull('completed_at')->pluck('lesson_id')->toArray();
            $stats['completed_lessons'] = count($completedLessonIds);

            $completedCourses = 0;
            $completedModules = 0;

            foreach ($allCourses as $course) {
                $courseLessons = $course->modules->pluck('lessons')->flatten();
                if ($courseLessons->isEmpty()) continue;
                $isCourseDone = $courseLessons->every(fn($l) => in_array($l->id, $completedLessonIds));
                if ($isCourseDone) $completedCourses++;

                foreach ($course->modules as $module) {
                    if ($module->lessons->isEmpty()) continue;
                    $isModuleDone = $module->lessons->every(fn($l) => in_array($l->id, $completedLessonIds));
                    if ($isModuleDone) $completedModules++;
                }
            }

            $stats['completed_courses'] = $completedCourses;
            $stats['completed_modules'] = $completedModules;
        }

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

    @if(!empty($slug))
      <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
    @endif
    <meta name="theme-color" content="{{ $theme }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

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
        -webkit-tap-highlight-color: transparent;
      }
      .hide-scroll::-webkit-scrollbar { display: none; }
      .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }

      /* Animasi Loading */
      .loader-line {
          height: 3px;
          width: 100%;
          position: fixed;
          top: 0; left: 0; z-index: 9999;
          overflow: hidden;
          background-color: rgba(var(--theme), 0.1);
          display: none;
      }
      .loader-line::before {
          content: '';
          position: absolute;
          left: -50%;
          height: 3px;
          width: 40%;
          background-color: var(--theme);
          animation: lineAnim 1s linear infinite;
      }
      @keyframes lineAnim {
          0% { left: -40%; width: 10%; }
          50% { left: 20%; width: 80%; }
          100% { left: 100%; width: 100%; }
      }

      /* Animasi Blob Background */
      @keyframes blob {
          0% { transform: translate(0px, 0px) scale(1); }
          33% { transform: translate(30px, -50px) scale(1.1); }
          66% { transform: translate(-20px, 20px) scale(0.9); }
          100% { transform: translate(0px, 0px) scale(1); }
      }
      .animate-blob {
          animation: blob 10s infinite;
      }
      .animation-delay-2000 { animation-delay: 2s; }
      .animation-delay-4000 { animation-delay: 4s; }
    </style>
</head>

<body class="antialiased text-slate-800 relative" x-data="{ chatOpen: false }">

    <div id="loader" class="loader-line"></div>

    <!-- BACKGROUND DECORATION -->
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
        <div class="absolute top-0 left-0 w-96 h-96 bg-blue-200 rounded-full mix-blend-multiply filter blur-[80px] opacity-40 animate-blob"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-purple-200 rounded-full mix-blend-multiply filter blur-[80px] opacity-40 animate-blob animation-delay-2000"></div>
        <div class="absolute -bottom-32 left-20 w-96 h-96 bg-pink-200 rounded-full mix-blend-multiply filter blur-[80px] opacity-40 animate-blob animation-delay-4000"></div>
        <div class="absolute inset-0 opacity-[0.4]" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 24px 24px;"></div>
    </div>

    <!-- MAIN APP SHELL -->
    <div class="mx-auto max-w-[480px] min-h-screen relative shadow-2xl overflow-hidden flex flex-col bg-white/30 backdrop-blur-sm border-x border-white/20">

        <!-- HEADER: STICKY & SUPER ROUNDED -->
        <!-- Menambahkan backdrop-blur dan sedikit transparansi agar elemen di bawahnya (saat scroll) terlihat natural -->
        <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-xl rounded-b-[50px] shadow-[0_25px_50px_-12px_rgba(0,0,0,0.08)] border-b border-slate-100/50 pb-8 transition-all duration-300">
            
            <!-- 1. Top Bar -->
            <div class="pt-[calc(var(--safe-top)+16px)] px-7 flex items-center justify-between mb-6">
                <a href="/{{ $slug }}/app" wire:navigate.prefetch class="flex items-center gap-3.5 group">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" class="w-[42px] h-[42px] rounded-[14px] object-cover shadow-sm border border-slate-100 group-active:scale-95 transition-transform" alt="Logo">
                    @else
                        <div class="w-[42px] h-[42px] rounded-[14px] bg-[var(--theme)] flex items-center justify-center shadow-lg shadow-indigo-500/20 text-white font-bold text-lg">
                            {{ substr($appName, 0, 1) }}
                        </div>
                    @endif
                    <div class="flex flex-col">
                        <span class="text-[16px] font-black leading-tight tracking-tight text-slate-900">{{ $appName }}</span>
                        <span class="text-[11px] font-semibold text-slate-400">Welcome back, {{ explode(' ', $user->name)[0] }}</span>
                    </div>
                </a>

                <form action="/{{ $slug }}/logout" method="POST">
                    @csrf
                    <button type="submit" class="w-10 h-10 rounded-full bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-500 active:bg-slate-200 transition-colors">
                        <x-heroicon-o-arrow-right-on-rectangle class="w-5 h-5" />
                    </button>
                </form>
            </div>

            <!-- 2. CAROUSEL STATS -->
            <div class="flex overflow-x-auto hide-scroll snap-x snap-mandatory px-7 gap-4 pb-2">
                
                <!-- Card 1: Membership (Clean & Natural) - Updated per Request -->
                <div class="snap-center shrink-0 w-[280px] h-[150px] p-6 rounded-[32px] relative overflow-hidden shadow-[0_20px_40px_-15px_rgba(0,0,0,0.3)] group transition-transform active:scale-[0.98]">
                    <!-- Basis Warna dari Theme -->
                    <div class="absolute inset-0 bg-[var(--theme)]"></div>
                    <!-- Gradient Halus -->
                    <div class="absolute inset-0 bg-gradient-to-tr from-black/10 via-transparent to-white/10"></div>
                    <!-- Dekorasi Garis Natural -->
                    <div class="absolute -right-8 -top-8 w-40 h-40 rounded-full border border-white/10 opacity-60"></div>
                    <div class="absolute -right-4 -top-4 w-32 h-32 rounded-full border border-white/20 opacity-40"></div>
                    
                    <div class="relative z-10 flex flex-col justify-between h-full text-white">
                        <div class="flex justify-between items-start">
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/10 shadow-sm">
                                <span class="w-2 h-2 rounded-full {{ $stats['exp_color'] }} shadow-[0_0_6px_currentColor]"></span>
                                <span class="text-[11px] font-bold tracking-wide text-white/90">Paket Aktif</span>
                            </div>
                            <div class="opacity-80">
                                <x-heroicon-m-identification class="w-6 h-6 text-white" />
                            </div>
                        </div>
                        <div>
                            <h3 class="text-[24px] font-black leading-tight tracking-tight drop-shadow-sm truncate">
                                {{ $membership->package->name ?? 'Membership' }}
                            </h3>
                            <div class="flex items-center gap-1.5 mt-1 text-white/70">
                                <x-heroicon-m-calendar-days class="w-3.5 h-3.5" />
                                <span class="text-[11px] font-medium">{{ $stats['exp_text'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    // Helper Style untuk Card Secondary agar konsisten & clean
                    $cardBaseClass = "snap-center shrink-0 w-[140px] h-[150px] p-4 rounded-[32px] bg-gradient-to-b from-white to-slate-50 border border-slate-100 shadow-[0_10px_30px_-10px_rgba(0,0,0,0.05)] flex flex-col justify-between relative overflow-hidden group hover:border-slate-200 transition-colors";
                    $iconBaseClass = "w-9 h-9 rounded-[14px] flex items-center justify-center mb-1";
                    // Dekorasi Ring Transparan di setiap card secondary
                    $decorRing = '<div class="absolute -right-4 -top-4 w-20 h-20 rounded-full border border-slate-200/50 opacity-50 pointer-events-none"></div>';
                @endphp

                <!-- Card 2: Stats COURSE -->
                <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-violet-50 text-violet-600">
                        <x-heroicon-s-academic-cap class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-2xl font-black text-slate-800 leading-none tracking-tight">
                            {{ $stats['completed_courses'] }} <span class="text-xs text-slate-400 font-normal">/ {{ $stats['total_courses'] }}</span>
                        </div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">Kelas Selesai</div>
                        <div class="mt-2 w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                             <div class="h-full bg-violet-500 rounded-full" style="width: {{ $stats['total_courses'] > 0 ? min(100, ($stats['completed_courses'] / $stats['total_courses']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Stats MODUL -->
                <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-teal-50 text-teal-600">
                        <x-heroicon-s-rectangle-stack class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-2xl font-black text-slate-800 leading-none tracking-tight">
                            {{ $stats['completed_modules'] }} <span class="text-xs text-slate-400 font-normal">/ {{ $stats['total_modules'] }}</span>
                        </div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">Modul Tuntas</div>
                        <div class="mt-2 w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                             <div class="h-full bg-teal-500 rounded-full" style="width: {{ $stats['total_modules'] > 0 ? min(100, ($stats['completed_modules'] / $stats['total_modules']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Stats LESSON -->
                <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-blue-50 text-blue-600">
                        <x-heroicon-s-book-open class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-2xl font-black text-slate-800 leading-none tracking-tight">
                            {{ $stats['completed_lessons'] }} <span class="text-xs text-slate-400 font-normal">/ {{ $stats['total_lessons'] }}</span>
                        </div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">Materi Selesai</div>
                        <div class="mt-2 w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                             <div class="h-full bg-blue-500 rounded-full" style="width: {{ $stats['total_lessons'] > 0 ? min(100, ($stats['completed_lessons'] / $stats['total_lessons']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 5: Durasi Belajar -->
                <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-rose-50 text-rose-600">
                        <x-heroicon-s-clock class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-2xl font-black text-slate-800 leading-none tracking-tight" id="daily-usage-time">0m</div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">Durasi Hari Ini</div>
                        <div class="mt-2 inline-flex items-center gap-1 text-[10px] font-semibold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full">
                            <span class="relative flex h-1.5 w-1.5">
                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                              <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-rose-500"></span>
                            </span>
                            Tracking
                        </div>
                    </div>
                </div>

                <!-- Card 6: Sertifikat -->
                <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-indigo-50 text-indigo-600">
                        <x-heroicon-s-check-badge class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-3xl font-black text-slate-800 leading-none tracking-tight">{{ $stats['cert_count'] }}</div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">Sertifikat</div>
                        <div class="mt-2 text-[10px] font-semibold text-indigo-600 bg-indigo-50 inline-block px-2 py-0.5 rounded-full border border-indigo-100">
                            Terverifikasi
                        </div>
                    </div>
                </div>
              
                <!-- Card 7: Materi Download -->
               <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-cyan-50 text-cyan-600">
                        <x-heroicon-s-arrow-down-tray class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-3xl font-black text-slate-800 leading-none tracking-tight">{{ $stats['download_count'] }}</div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">File Diunduh</div>
                        <div class="mt-2 w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                             <div class="h-full bg-cyan-500 rounded-full" style="width: 50%"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 8: Quiz Stats -->
                <div class="{{ $cardBaseClass }}">
                    {!! $decorRing !!}
                    <div class="{{ $iconBaseClass }} bg-amber-50 text-amber-600">
                        <x-heroicon-s-chart-bar class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-3xl font-black text-slate-800 leading-none tracking-tight">{{ $stats['quiz_avg'] }}</div>
                        <div class="text-[11px] font-bold text-slate-500 mt-1">Rata-rata Skor</div>
                        <div class="mt-2 text-[10px] font-semibold text-amber-600 bg-amber-50 inline-block px-2 py-0.5 rounded-full border border-amber-100">
                            {{ $stats['quiz_count'] }}x Kuis
                        </div>
                    </div>
                </div>
                
                <div class="snap-start shrink-0 w-2"></div>
            </div>
        </header>

        <!-- MAIN CONTENT -->
        <main class="flex-1 w-full pb-[110px] px-6 pt-6 overflow-y-auto relative z-10">
            @if(session('error') || session('locked'))
                <div class="mb-5 p-4 rounded-[24px] bg-red-50 border border-red-100 text-red-700 flex items-center gap-3 shadow-sm animate-bounce-short">
                    <x-heroicon-s-lock-closed class="w-5 h-5 shrink-0" />
                    <div class="text-xs font-bold leading-relaxed">{{ session('error') ?? session('locked') }}</div>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- BOTTOM NAV -->
        @persist('student-bottom-nav')
        <div class="fixed bottom-[max(24px,env(safe-area-inset-bottom))] left-0 right-0 z-40 flex justify-center pointer-events-none">
            <nav class="pointer-events-auto bg-slate-900/90 backdrop-blur-xl shadow-[0_20px_40px_-4px_rgba(0,0,0,0.3)] rounded-[30px] p-1.5 flex items-center gap-1 mx-6 max-w-[320px] w-full border border-white/10 ring-1 ring-white/5">
                
                @php
                    $navBase = "flex-1 flex flex-col items-center justify-center gap-1 py-3.5 px-2 rounded-[24px] transition-all duration-300 relative group";
                    $navActive = "text-white bg-white/10 shadow-inner";
                    $navInactive = "text-slate-400 hover:text-white hover:bg-white/5";
                @endphp

                <a href="/{{ $slug }}/app" wire:navigate.prefetch onclick="updateNav(this)"
                   class="{{ $navBase }} {{ request()->is('*/app') ? $navActive : $navInactive }}">
                    <x-heroicon-s-home class="w-[22px] h-[22px]" />
                </a>

                @if($chatEnabled)
                <a href="/{{ $slug }}/app/chatbot" wire:navigate.prefetch onclick="updateNav(this)"
                   class="{{ $navBase }} {{ request()->is('*/chatbot') ? $navActive : $navInactive }}">
                    <x-heroicon-s-chat-bubble-left-right class="w-[22px] h-[22px]" />
                </a>
                @endif

                <a href="/{{ $slug }}/app/profile" wire:navigate.prefetch onclick="updateNav(this)"
                   class="{{ $navBase }} {{ request()->is('*/profile') ? $navActive : $navInactive }}">
                    <x-heroicon-s-user class="w-[22px] h-[22px]" />
                </a>
            </nav>
        </div>
        @endpersist

        <!-- Chat Overlay -->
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
                 <div class="px-6 pt-[calc(var(--safe-top)+10px)] pb-4 border-b flex justify-between items-center bg-white sticky top-0">
                    <span class="font-bold text-lg">Mentor AI</span>
                    <button @click="chatOpen=false"><x-heroicon-s-x-mark class="w-6 h-6"/></button>
                 </div>
                 <div id="chatBody" class="flex-1 overflow-y-auto p-5 space-y-4 bg-slate-50"></div>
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

        // --- AUTO DETECT DURATION SCRIPT ---
        (function() {
            const STORAGE_KEY = 'app_daily_usage';
            
            function getTodayStr() {
                return new Date().toISOString().split('T')[0];
            }

            function loadUsage() {
                try {
                    const data = JSON.parse(localStorage.getItem(STORAGE_KEY));
                    if (data && data.date === getTodayStr()) {
                        return data.seconds || 0;
                    }
                } catch(e) {}
                return 0;
            }

            function saveUsage(seconds) {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    date: getTodayStr(),
                    seconds: seconds
                }));
            }

            function formatTime(seconds) {
                if (seconds < 60) return seconds + 'd';
                const m = Math.floor(seconds / 60);
                if (m < 60) return m + 'm';
                const h = Math.floor(m / 60);
                const remM = m % 60;
                return h + 'j ' + remM + 'm';
            }

            let seconds = loadUsage();
            const el = document.getElementById('daily-usage-time');
            if(el) el.innerText = formatTime(seconds);

            // Update setiap 10 detik agar tidak terlalu spam storage, tapi counter internal per detik
            setInterval(() => {
                seconds++;
                if (seconds % 5 === 0) { // Update display & storage tiap 5 detik
                    saveUsage(seconds);
                    if(el) el.innerText = formatTime(seconds);
                }
            }, 1000);
        })();
    </script>
    @stack('scripts')
</body>
</html>