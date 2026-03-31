<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        /** @var \App\Models\Merchant $merchant */
        /** @var \App\Models\LandingPage $page */
        
        $branding = $merchant->branding ?? null;
        $settings = $page->settings ?? [];
        $appName  = $branding->app_name ?? $merchant->name;
        
        // SEO & Meta
        $title   = ($settings['seo_title'] ?? null) ?: $appName;
        $desc    = $settings['seo_description'] ?? 'Platform belajar online terbaik untuk meningkatkan keahlian Anda.';
        $ogImage = $settings['og_image_url'] ?? null;
        
        // Visual Config
        $themeColor = $branding->theme_color ?? '#4f46e5'; // Default Indigo
        $logoUrl    = $branding->logo_url ? \Illuminate\Support\Facades\Storage::url($branding->logo_url) : null;
        $iconUrl    = $branding->icon_url ? \Illuminate\Support\Facades\Storage::url($branding->icon_url) : null;
        
        // Payment & Links
        $globalPayUrl   = $settings['payment_default_url'] ?? null;
        $globalPayLabel = $settings['payment_contact_label'] ?? 'Hubungi Admin';
        
        // Helper
        $getImg = fn($path) => $path ? \Illuminate\Support\Facades\Storage::url($path) : null;
    @endphp

    <title>{{ $title }}</title>
    <meta name="description" content="{{ $desc }}">
    <meta name="theme-color" content="{{ $themeColor }}">
    
    <!-- Open Graph -->
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $desc }}">
    @if($ogImage) <meta property="og:image" content="{{ $ogImage }}"> @endif
    @if($iconUrl) <link rel="icon" href="{{ $iconUrl }}"> @endif
    
    <!-- PWA -->
    <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind & Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { 
                        primary: '{{ $themeColor }}',
                        dark: '#0f172a',
                        light: '#f8fafc'
                    },
                    fontFamily: { 
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'] 
                    },
                    animation: {
                        'fade-up': 'fadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                        'blob': 'blob 10s infinite',
                    },
                    keyframes: {
                        fadeUp: {
                            '0%': { opacity: 0, transform: 'translateY(20px)' },
                            '100%': { opacity: 1, transform: 'translateY(0)' },
                        },
                        blob: {
                            '0%': { transform: 'translate(0px, 0px) scale(1)' },
                            '33%': { transform: 'translate(30px, -50px) scale(1.1)' },
                            '66%': { transform: 'translate(-20px, 20px) scale(0.9)' },
                            '100%': { transform: 'translate(0px, 0px) scale(1)' },
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-font-smoothing: antialiased; }
        
        /* Custom Button Styles */
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 0.75rem 1.5rem; border-radius: 1rem; font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-primary {
            background-color: {{ $themeColor }}; color: white;
            box-shadow: 0 10px 20px -10px {{ $themeColor }}80;
        }
        .btn-primary:hover {
            transform: translateY(-2px); box-shadow: 0 15px 25px -10px {{ $themeColor }}90; filter: brightness(110%);
        }
        .btn-outline {
            background: white; color: {{ $themeColor }}; border: 2px solid {{ $themeColor }}20;
        }
        .btn-outline:hover {
            border-color: {{ $themeColor }}; background: {{ $themeColor }}05;
        }

        /* FAQ Details */
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] summary ~ * { animation: sweep .3s ease-in-out; }
        @keyframes sweep { 0% {opacity: 0; transform: translateY(-10px)} 100% {opacity: 1; transform: translateY(0)} }

        /* Hide Scrollbar */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 relative overflow-x-hidden">

    {{-- Background Decoration (Konsisten dengan App) --}}
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
        <div class="absolute top-0 left-[-10%] w-[60%] h-[60%] rounded-full bg-blue-200/30 blur-[100px] animate-blob"></div>
        <div class="absolute bottom-0 right-[-10%] w-[60%] h-[60%] rounded-full bg-purple-200/30 blur-[100px] animate-blob animation-delay-2000"></div>
        <div class="absolute top-[40%] left-[30%] w-[40%] h-[40%] rounded-full bg-pink-200/20 blur-[100px] animate-blob animation-delay-4000"></div>
        <div class="absolute inset-0 opacity-[0.4]" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 32px 32px;"></div>
    </div>

    <div class="relative z-10 flex flex-col min-h-screen">
        
        {{-- HEADER / NAVBAR --}}
        <header class="sticky top-0 z-50 w-full transition-all duration-300 bg-white/80 backdrop-blur-xl border-b border-slate-200/60">
            <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
                {{-- Logo --}}
                <a href="/{{ $merchant->slug }}" class="flex items-center gap-3 group">
                    @if($logoUrl) 
                        <img src="{{ $logoUrl }}" alt="Logo" class="h-10 w-auto object-contain transition group-hover:scale-105">
                    @else 
                        <div class="h-10 w-10 rounded-xl bg-primary flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-primary/30">
                            {{ substr($appName, 0, 1) }}
                        </div>
                        <span class="font-bold text-xl tracking-tight text-slate-900 group-hover:text-primary transition-colors">{{ $appName }}</span> 
                    @endif
                </a>

                {{-- Actions --}}
                <div class="flex items-center gap-4">
                    @if($globalPayUrl) 
                        <a href="{{ $globalPayUrl }}" target="_blank" class="hidden sm:inline-flex text-sm font-bold text-slate-600 hover:text-primary transition">
                            {{ $globalPayLabel }}
                        </a> 
                    @endif
                    <a href="/{{ $merchant->slug }}/login" class="btn btn-primary py-2.5 px-6 rounded-xl text-sm shadow-primary/30">
                        Masuk
                    </a>
                </div>
            </div>
        </header>

        {{-- MAIN CONTENT --}}
        <main class="flex-grow space-y-24 py-16">
            
            @forelse($blocks as $index => $block)
                @php
                    $type = $block->block_type;
                    $data = $block->data ?? [];
                    $img  = $getImg($block->image_path);
                    
                    // Resolve CTA
                    $resolveCta = function($customUrl, $customLabel) use ($globalPayUrl, $globalPayLabel, $merchant) {
                        $url   = $customUrl ?: ($globalPayUrl ?: "/{$merchant->slug}/login");
                        $label = $customLabel ?: ($globalPayUrl ? $globalPayLabel : 'Mulai Belajar');
                        $isExt = \Illuminate\Support\Str::startsWith($url, ['http', 'wa.me']);
                        return [$url, $label, $isExt];
                    };

                    // Animation Delay Stagger
                    $animDelay = 'animation-delay: ' . ($index * 100) . 'ms';
                @endphp

                {{-- HERO BLOCK --}}
                @if($type === 'hero')
                    <section class="max-w-7xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                        <div class="bg-white/60 backdrop-blur-sm rounded-[40px] p-8 md:p-16 border border-white/60 shadow-xl shadow-slate-200/50 flex flex-col lg:flex-row items-center gap-12 lg:gap-20 overflow-hidden relative">
                            <!-- Decor -->
                            <div class="absolute top-0 right-0 w-64 h-64 bg-primary/5 rounded-full blur-3xl -mr-16 -mt-16"></div>

                            <div class="flex-1 text-center lg:text-left space-y-8 z-10">
                                <span class="inline-block py-1.5 px-4 rounded-full bg-primary/10 text-primary font-bold text-xs uppercase tracking-wider mb-2">Platform Belajar Online</span>
                                <h1 class="text-4xl lg:text-6xl font-extrabold tracking-tight text-slate-900 leading-[1.15]">
                                    {{ $block->heading }}
                                </h1>
                                @if($block->body) 
                                    <p class="text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto lg:mx-0">{{ $block->body }}</p> 
                                @endif
                                
                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start pt-2">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="btn btn-primary text-lg px-8 py-4">
                                        {{ $label }}
                                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                                    </a>
                                </div>
                            </div>
                            
                            @if($img) 
                                <div class="flex-1 w-full max-w-lg lg:max-w-none relative z-10 perspective">
                                    <div class="relative transform transition-transform duration-500 hover:scale-[1.02] hover:-rotate-1">
                                        <div class="absolute inset-0 bg-primary/20 rounded-[32px] transform translate-x-4 translate-y-4 -z-10"></div>
                                        <img src="{{ $img }}" class="w-full h-auto rounded-[32px] shadow-2xl shadow-slate-900/10 border-4 border-white/50">
                                    </div>
                                </div> 
                            @endif
                        </div>
                    </section>
                @endif

                {{-- FEATURES BLOCK --}}
                @if($type === 'features')
                    <section class="max-w-7xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                        <div class="text-center max-w-3xl mx-auto mb-16">
                            <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">{{ $block->heading ?? 'Kenapa Memilih Kami?' }}</h2>
                            @if($block->body) <p class="mt-4 text-lg text-slate-600">{{ $block->body }}</p> @endif
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            @foreach(($data['items'] ?? []) as $item)
                                <div class="group bg-white p-8 rounded-[32px] border border-slate-100 shadow-lg shadow-slate-200/40 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                                    <div class="w-14 h-14 rounded-2xl bg-primary/10 flex items-center justify-center mb-6 text-primary group-hover:bg-primary group-hover:text-white transition-colors duration-300">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                    </div>
                                    <h3 class="font-bold text-xl text-slate-900 mb-3">{{ $item['title'] ?? 'Fitur Unggulan' }}</h3>
                                    <p class="text-slate-600 leading-relaxed">{{ $item['desc'] ?? 'Deskripsi fitur singkat dan padat.' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- REVIEWS BLOCK --}}
                @if($type === 'reviews')
                    @php
                        $limit = $data['limit'] ?? 6;
                        $reviews = \App\Models\CourseReview::with(['user', 'course'])
                            ->where('merchant_id', $merchant->id)
                            ->orderBy('created_at', 'desc')
                            ->take($limit)
                            ->get();
                    @endphp
                    @if($reviews->count() > 0)
                        <section class="max-w-7xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                            <div class="text-center max-w-3xl mx-auto mb-16">
                                <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">{{ $block->heading ?? 'Apa Kata Mereka?' }}</h2>
                                @if($block->body) <p class="mt-4 text-lg text-slate-600">{{ $block->body }}</p> @endif
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                @foreach($reviews as $review)
                                    <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex flex-col h-full hover:border-primary/20 transition-colors">
                                        <div class="flex items-center gap-1 text-amber-400 mb-6">
                                            @for($i=0; $i<5; $i++)
                                                <svg class="w-5 h-5 {{ $i < $review->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @endfor
                                        </div>
                                        <p class="text-slate-700 italic mb-6 flex-grow leading-relaxed">"{{ $review->review }}"</p>
                                        <div class="flex items-center gap-4 pt-6 border-t border-slate-50">
                                            @php
                                                $userAvatar = $review->user->avatar_url 
                                                    ? \Illuminate\Support\Facades\Storage::url($review->user->avatar_url) 
                                                    : 'https://ui-avatars.com/api/?name='.urlencode($review->user->name).'&background=random&color=fff';
                                            @endphp
                                            <img src="{{ $userAvatar }}" class="w-12 h-12 rounded-full object-cover shadow-sm bg-slate-100">
                                            <div>
                                                <div class="font-bold text-slate-900">{{ $review->user->name }}</div>
                                                <div class="text-xs font-bold text-primary bg-primary/5 px-2 py-0.5 rounded-full inline-block mt-0.5">{{ $review->course->title ?? 'Student' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endif

                {{-- PRICING BLOCK --}}
                @if($type === 'pricing')
                    <section class="max-w-7xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                        <div class="text-center max-w-3xl mx-auto mb-16">
                            <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">{{ $block->heading ?? 'Investasi Belajar' }}</h2>
                            @if($block->body) <p class="mt-4 text-lg text-slate-600">{{ $block->body }}</p> @endif
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                            @foreach(($data['plans'] ?? []) as $plan)
                                @php 
                                    $isHighlight = !empty($plan['highlight']); 
                                    $pUrl = ($plan['payment_url'] ?? null) ?: ($globalPayUrl ?: "/{$merchant->slug}/login");
                                    $pLabel = ($plan['cta_label'] ?? null) ?: ($globalPayUrl ? $globalPayLabel : 'Daftar Sekarang');
                                    $pExt = \Illuminate\Support\Str::startsWith($pUrl, ['http', 'wa.me']);
                                @endphp
                                <div class="relative flex flex-col p-8 bg-white rounded-[36px] border {{ $isHighlight ? 'border-primary ring-4 ring-primary/10 shadow-2xl scale-105 z-10' : 'border-slate-100 shadow-lg shadow-slate-200/40' }} transition-all duration-300">
                                    @if($isHighlight) 
                                        <div class="absolute top-0 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-primary text-white text-xs font-black px-4 py-1.5 rounded-full uppercase tracking-widest shadow-lg">
                                            Most Popular
                                        </div> 
                                    @endif
                                    
                                    <h3 class="text-xl font-bold text-slate-900 mb-2">{{ $plan['name'] ?? 'Paket' }}</h3>
                                    <div class="flex items-baseline gap-1 mb-6">
                                        <span class="text-4xl font-extrabold tracking-tight text-slate-900">{{ $plan['price'] ?? 'Rp 0' }}</span>
                                        <span class="text-sm text-slate-400 font-medium">{{ $plan['note'] ?? '' }}</span>
                                    </div>
                                    
                                    <ul class="space-y-4 flex-1 mb-8">
                                        @foreach(($plan['benefits'] ?? []) as $benefit)
                                            <li class="flex items-start gap-3 text-sm text-slate-600">
                                                <div class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                                </div>
                                                <span>{{ $benefit['text'] ?? '' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    
                                    <a href="{{ $pUrl }}" @if($pExt) target="_blank" @endif class="w-full block text-center py-4 rounded-2xl font-bold transition-all {{ $isHighlight ? 'btn-primary' : 'bg-slate-50 text-slate-900 hover:bg-slate-100 border border-slate-200' }}">
                                        {{ $pLabel }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- FAQ BLOCK --}}
                @if($type === 'faq')
                    <section class="max-w-3xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                        <div class="text-center mb-12">
                            <h2 class="text-3xl font-extrabold text-slate-900">{{ $block->heading ?? 'Pertanyaan Umum' }}</h2>
                        </div>
                        <div class="space-y-4">
                            @foreach(($data['items'] ?? []) as $item)
                                <details class="group bg-white rounded-[24px] border border-slate-100 shadow-sm overflow-hidden">
                                    <summary class="flex items-center justify-between p-6 cursor-pointer font-bold text-slate-900 hover:bg-slate-50 transition select-none">
                                        <span>{{ $item['q'] ?? '' }}</span>
                                        <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center group-open:bg-primary group-open:text-white transition-colors">
                                            <svg class="w-4 h-4 transition-transform duration-300 group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                                        </div>
                                    </summary>
                                    <div class="px-6 pb-6 pt-0 text-slate-600 text-sm leading-7">
                                        {{ $item['a'] ?? '' }}
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- CTA BLOCK --}}
                @if($type === 'cta')
                    <section class="max-w-7xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                        <div class="bg-primary rounded-[40px] p-10 md:p-20 text-center md:text-left flex flex-col md:flex-row items-center justify-between gap-10 relative overflow-hidden shadow-2xl shadow-primary/30">
                            <!-- Decor -->
                            <div class="absolute top-0 right-0 w-96 h-96 bg-white/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
                            <div class="absolute bottom-0 left-0 w-64 h-64 bg-black/10 rounded-full blur-3xl -ml-16 -mb-16"></div>

                            <div class="relative z-10 max-w-3xl text-white">
                                <h2 class="text-3xl md:text-5xl font-extrabold tracking-tight mb-4">{{ $block->heading ?? 'Siap Memulai?' }}</h2>
                                @if($block->body) <p class="text-lg md:text-xl text-white/90 font-medium leading-relaxed">{{ $block->body }}</p> @endif
                            </div>
                            
                            @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                            <div class="relative z-10">
                                <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="inline-flex items-center justify-center px-10 py-5 rounded-2xl bg-white text-primary font-black text-lg shadow-xl hover:bg-slate-50 hover:scale-105 transition-all duration-300">
                                    {{ $label }}
                                    <svg class="w-5 h-5 ml-2 -mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                                </a>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- RICH TEXT BLOCK --}}
                @if($type === 'rich')
                    <section class="max-w-5xl mx-auto px-6 animate-fade-up" style="{{ $animDelay }}">
                        <div class="prose prose-lg prose-slate max-w-none bg-white p-8 md:p-12 rounded-[32px] border border-slate-100 shadow-sm">
                            {!! $block->content_html !!}
                        </div>
                    </section>
                @endif
            @empty
                {{-- EMPTY STATE --}}
                <div class="text-center py-32 px-6">
                    <div class="w-24 h-24 rounded-[32px] bg-slate-100 flex items-center justify-center mx-auto mb-6 shadow-inner">
                        <svg class="w-12 h-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-900">Selamat Datang di {{ $appName }}</h2>
                    <p class="text-slate-500 mt-2 max-w-md mx-auto">Halaman ini belum dikonfigurasi. Silakan tambahkan konten melalui dashboard admin.</p>
                </div>
            @endforelse

            {{-- ACCESS REQUEST --}}
            <section class="max-w-2xl mx-auto px-6">
                <div class="bg-white rounded-[32px] border border-slate-200 p-10 text-center shadow-lg shadow-slate-200/50">
                    <h2 class="text-2xl font-bold text-slate-900 mb-2">Akses Terbatas</h2>
                    <p class="text-slate-600 mb-8">Kelas ini bersifat <i>invite-only</i>. Masukkan email Anda untuk meminta akses.</p>
                    
                    @if(session('invite_requested')) 
                        <div class="p-4 bg-emerald-50 text-emerald-700 rounded-2xl text-sm font-bold border border-emerald-100 animate-pulse flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Permintaan akses berhasil dikirim!
                        </div>
                    @else
                        <form method="POST" action="{{ route('public.request-invite', ['merchant' => $merchant->slug]) }}" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            <input type="email" name="email" required placeholder="Masukkan alamat email..." class="flex-1 rounded-xl border-slate-300 focus:border-primary focus:ring-primary py-3.5 px-5 text-sm shadow-sm transition-all focus:shadow-md">
                            <button type="submit" class="btn btn-primary px-8 py-3.5 rounded-xl whitespace-nowrap shadow-lg shadow-primary/20">
                                Minta Akses
                            </button>
                        </form>
                    @endif
                </div>
            </section>
        </main>

        {{-- FOOTER --}}
        <footer class="bg-white border-t border-slate-100 pt-16 pb-10">
            <div class="max-w-7xl mx-auto px-6 text-center">
                @if($logoUrl) <img src="{{ $logoUrl }}" class="h-8 mx-auto mb-6 opacity-50 grayscale hover:grayscale-0 transition duration-500"> @endif
                <p class="text-sm font-bold text-slate-400">&copy; {{ date('Y') }} {{ $appName }}. Hak Cipta Dilindungi.</p>
            </div>
        </footer>
    </div>
</body>
</html>