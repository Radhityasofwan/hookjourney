<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
        $themeColor = $branding->theme_color ?? '#1a73e8'; // Google Blue
        $logoUrl    = $branding->logo_url ? \Illuminate\Support\Facades\Storage::url($branding->logo_url) : null;
        $iconUrl    = $branding->icon_url ? \Illuminate\Support\Facades\Storage::url($branding->icon_url) : null;
        
        // Data Kontak untuk WA
        $waNumber = $merchant->phone ?? '6281234567890'; // Fallback number
        $waNumber = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $waNumber)); // Format 62...
        
        // Payment & Links
        $globalPayUrl   = $settings['payment_default_url'] ?? null;
        $globalPayLabel = $settings['payment_contact_label'] ?? 'Hubungi Admin';
        
        // Helper
        $getImg = fn($path) => $path ? \Illuminate\Support\Facades\Storage::url($path) : null;
    @endphp

    <title>{{ $title }}</title>
    <meta name="description" content="{{ $desc }}">
    <meta name="theme-color" content="#ffffff">
    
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

    <!-- AOS Animation CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- Tailwind & Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { 
                        primary: '{{ $themeColor }}',
                        slate: {
                            50: '#f8f9fa', 100: '#f1f3f4', 200: '#e8eaed',
                            300: '#dadce0', 400: '#bdc1c6', 500: '#9aa0a6',
                            600: '#80868b', 700: '#5f6368', 800: '#3c4043', 900: '#202124',
                        }
                    },
                    fontFamily: { 
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'] 
                    },
                    boxShadow: {
                        'soft': '0 2px 10px rgba(0,0,0,0.05), 0 10px 40px rgba(0,0,0,0.03)',
                        'float': '0 20px 40px -10px rgba(0,0,0,0.12), 0 0 20px -5px rgba(0,0,0,0.05)',
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-font-smoothing: antialiased; }
        
        /* Lenis Smooth Scroll Fixes */
        html.lenis { height: auto; }
        .lenis.lenis-smooth { scroll-behavior: auto !important; }
        .lenis.lenis-smooth [data-lenis-prevent] { overscroll-behavior: contain; }
        .lenis.lenis-stopped { overflow: hidden; }
        
        /* Button Styles */
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 0.7rem 1.8rem; border-radius: 9999px; font-weight: 600; font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
        }
        .btn-primary {
            background-color: {{ $themeColor }}; color: white; border: 1px solid transparent;
        }
        .btn-primary:hover {
            box-shadow: 0 8px 20px -4px rgba(var(--primary-rgb), 0.4); /* Fallback safe */
            box-shadow: 0 8px 20px -4px {{ $themeColor }}66;
            transform: translateY(-2px); filter: brightness(105%);
        }
        .btn-text {
            color: {{ $themeColor }}; background: transparent; padding: 0.625rem 1.25rem; border-radius: 9999px;
        }
        .btn-text:hover { background-color: #f1f3f4; }

        /* Animations */
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] summary ~ * { animation: slideDown 0.3s cubic-bezier(0.2, 0.8, 0.2, 1); }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }

        /* Floating WA */
        .wa-float-enter { animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
        @keyframes popIn { from { opacity: 0; transform: scale(0.8) translateY(20px); } to { opacity: 1; transform: scale(1) translateY(0); } }
    </style>
</head>

<body class="bg-white text-slate-800 antialiased overflow-x-hidden">

    {{-- HEADER / NAVBAR --}}
    <header class="fixed top-0 inset-x-0 z-50 bg-white/80 backdrop-blur-xl border-b border-slate-200/60 transition-all duration-500">
        <div class="max-w-screen-xl mx-auto px-6 h-20 flex items-center justify-between">
            <a href="/{{ $merchant->slug }}" class="flex items-center gap-3 group relative z-10">
                @if($logoUrl) 
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-9 w-auto object-contain transition group-hover:scale-105">
                @else 
                    <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary text-white font-bold text-lg shadow-lg shadow-primary/20 transition group-hover:shadow-primary/40">
                        {{ substr($appName, 0, 1) }}
                    </div>
                @endif
                <span class="font-bold text-xl tracking-tight text-slate-700 group-hover:text-slate-900 transition-colors">{{ $appName }}</span>
            </a>

            <div class="flex items-center gap-2">
                @if($globalPayUrl) 
                    <a href="{{ $globalPayUrl }}" target="_blank" class="hidden sm:inline-flex btn-text text-sm font-semibold">
                        {{ $globalPayLabel }}
                    </a> 
                @endif
                <a href="/{{ $merchant->slug }}/login" class="btn btn-primary text-sm py-2.5 px-6 shadow-md shadow-primary/20">
                    Masuk
                </a>
            </div>
        </div>
    </header>

    {{-- MAIN CONTENT --}}
    <main class="flex-grow pt-20">
        
        @forelse($blocks as $index => $block)
            @php
                $type = $block->block_type;
                $data = $block->data ?? [];
                $img  = $getImg($block->image_path);
                
                $resolveCta = function($customUrl, $customLabel) use ($globalPayUrl, $globalPayLabel, $merchant) {
                    $url   = $customUrl ?: ($globalPayUrl ?: "/{$merchant->slug}/login");
                    $label = $customLabel ?: ($globalPayUrl ? $globalPayLabel : 'Mulai Sekarang');
                    $isExt = \Illuminate\Support\Str::startsWith($url, ['http', 'wa.me']);
                    return [$url, $label, $isExt];
                };
            @endphp

            {{-- HERO BLOCK --}}
            @if($type === 'hero')
                <section class="relative pt-16 pb-24 lg:pt-32 lg:pb-40 overflow-hidden">
                    {{-- BG Gradient Blob --}}
                    <div class="absolute top-0 right-0 -mr-40 -mt-40 w-[600px] h-[600px] bg-gradient-to-br from-blue-100/40 to-purple-100/40 rounded-full blur-[120px] -z-10 pointer-events-none"></div>
                    <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-[400px] h-[400px] bg-gradient-to-tr from-emerald-100/40 to-teal-100/40 rounded-full blur-[100px] -z-10 pointer-events-none"></div>

                    <div class="max-w-screen-xl mx-auto px-6">
                        <div class="flex flex-col lg:flex-row items-center gap-16 lg:gap-24">
                            <div class="flex-1 text-center lg:text-left max-w-2xl lg:max-w-none mx-auto" data-aos="fade-right" data-aos-duration="1000">
                                <span class="inline-flex items-center gap-2 py-1.5 px-4 rounded-full bg-slate-100/80 border border-slate-200 text-slate-600 font-semibold text-xs uppercase tracking-wider mb-8 backdrop-blur-sm">
                                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                                    Platform Belajar Masa Depan
                                </span>
                                <h1 class="text-5xl lg:text-7xl font-extrabold tracking-tight text-slate-900 leading-[1.1] mb-8">
                                    {{ $block->heading }}
                                </h1>
                                @if($block->body) 
                                    <p class="text-xl text-slate-500 leading-relaxed mb-10 max-w-lg mx-auto lg:mx-0">{{ $block->body }}</p> 
                                @endif
                                
                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="btn btn-primary text-lg px-10 py-4 shadow-xl shadow-primary/20 hover:scale-105 transition-transform duration-300">
                                        {{ $label }}
                                    </a>
                                    @if($globalPayUrl)
                                        <a href="{{ $globalPayUrl }}" target="_blank" class="btn btn-text border border-slate-200 text-slate-600 hover:bg-slate-50 text-lg px-8 py-4">
                                            Tanya Admin
                                        </a>
                                    @endif
                                </div>
                            </div>
                            
                            @if($img) 
                                <div class="flex-1 w-full max-w-xl lg:max-w-none relative perspective-1000" data-aos="fade-left" data-aos-duration="1200">
                                    <div class="relative rounded-[2.5rem] overflow-hidden shadow-2xl bg-white border border-slate-100 ring-1 ring-slate-900/5 transform transition-all duration-700 hover:rotate-1 hover:scale-[1.01]">
                                        <img src="{{ $img }}" class="w-full h-auto object-cover" alt="Hero Image">
                                        {{-- Overlay Gradient --}}
                                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/10 to-transparent pointer-events-none"></div>
                                    </div>
                                    {{-- Decor Dots --}}
                                    <div class="absolute -z-10 -bottom-12 -right-12 text-slate-200/50">
                                        <svg width="100" height="100" fill="currentColor" viewBox="0 0 100 100"><pattern id="dots" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="2"></circle></pattern><rect width="100" height="100" fill="url(#dots)"></rect></svg>
                                    </div>
                                </div> 
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- FEATURES BLOCK --}}
            @if($type === 'features')
                <section class="py-24 bg-white relative">
                    <div class="max-w-screen-xl mx-auto px-6">
                        <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                            <h2 class="text-3xl md:text-5xl font-bold text-slate-900 tracking-tight">{{ $block->heading ?? 'Keunggulan Kami' }}</h2>
                            @if($block->body) <p class="mt-6 text-xl text-slate-500">{{ $block->body }}</p> @endif
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            @foreach(($data['items'] ?? []) as $item)
                                <div class="p-8 rounded-[2rem] border border-slate-100 bg-white shadow-card hover:shadow-float hover:-translate-y-2 transition-all duration-300 group" 
                                     data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                                    <div class="w-14 h-14 rounded-2xl bg-slate-50 flex items-center justify-center mb-6 text-primary group-hover:bg-primary group-hover:text-white transition-colors duration-300">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                    <h3 class="font-bold text-xl text-slate-900 mb-3">{{ $item['title'] ?? 'Fitur' }}</h3>
                                    <p class="text-slate-500 leading-relaxed">{{ $item['desc'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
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
                    <section class="py-24 bg-slate-50 border-y border-slate-200/50">
                        <div class="max-w-screen-xl mx-auto px-6">
                            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="zoom-in">
                                <h2 class="text-3xl md:text-4xl font-bold text-slate-900 tracking-tight">{{ $block->heading ?? 'Kata Alumni' }}</h2>
                                @if($block->body) <p class="mt-4 text-lg text-slate-500">{{ $block->body }}</p> @endif
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                @foreach($reviews as $review)
                                    <div class="bg-white p-8 rounded-[2rem] border border-slate-100 shadow-sm hover:shadow-md transition-shadow"
                                         data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                                        <div class="flex items-center gap-1 text-yellow-400 mb-6">
                                            @for($i=0; $i<5; $i++)
                                                <svg class="w-5 h-5 {{ $i < $review->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @endfor
                                        </div>
                                        <p class="text-slate-600 italic mb-8 flex-grow leading-relaxed">"{{ $review->review }}"</p>
                                        <div class="flex items-center gap-4 pt-6 border-t border-slate-50">
                                            @php
                                                $userAvatar = $review->user->avatar_url 
                                                    ? \Illuminate\Support\Facades\Storage::url($review->user->avatar_url) 
                                                    : 'https://ui-avatars.com/api/?name='.urlencode($review->user->name).'&background=random&color=fff';
                                            @endphp
                                            <img src="{{ $userAvatar }}" class="w-10 h-10 rounded-full object-cover shadow-sm bg-slate-50">
                                            <div>
                                                <div class="font-bold text-slate-900 text-sm">{{ $review->user->name }}</div>
                                                <div class="text-xs text-slate-400 font-medium mt-0.5">{{ $review->course->title ?? 'Siswa' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif
            @endif

            {{-- PRICING BLOCK --}}
            @if($type === 'pricing')
                <section class="py-24 bg-white">
                    <div class="max-w-screen-xl mx-auto px-6">
                        <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                            <h2 class="text-3xl md:text-5xl font-bold text-slate-900 tracking-tight">{{ $block->heading ?? 'Investasi Belajar' }}</h2>
                            @if($block->body) <p class="mt-6 text-xl text-slate-500">{{ $block->body }}</p> @endif
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                            @foreach(($data['plans'] ?? []) as $plan)
                                @php 
                                    $isHighlight = !empty($plan['highlight']); 
                                    $pUrl = ($plan['payment_url'] ?? null) ?: ($globalPayUrl ?: "/{$merchant->slug}/login");
                                    $pLabel = ($plan['cta_label'] ?? null) ?: ($globalPayUrl ? $globalPayLabel : 'Daftar Sekarang');
                                    $pExt = \Illuminate\Support\Str::startsWith($pUrl, ['http', 'wa.me']);
                                @endphp
                                <div class="flex flex-col p-8 bg-white rounded-[2.5rem] border {{ $isHighlight ? 'border-primary ring-4 ring-primary/5 shadow-2xl scale-105 z-10' : 'border-slate-100' }} transition-all duration-300"
                                     data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                                    @if($isHighlight) 
                                        <div class="self-start bg-primary/10 text-primary text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest mb-6">
                                            Rekomendasi
                                        </div> 
                                    @endif
                                    
                                    <h3 class="text-xl font-bold text-slate-900 mb-2">{{ $plan['name'] ?? 'Paket' }}</h3>
                                    <div class="flex items-baseline gap-1 mb-8">
                                        <span class="text-4xl lg:text-5xl font-extrabold tracking-tight text-slate-900">{{ $plan['price'] ?? 'Rp 0' }}</span>
                                        <span class="text-slate-400 font-medium">{{ $plan['note'] ?? '' }}</span>
                                    </div>
                                    
                                    <ul class="space-y-4 flex-1 mb-10">
                                        @foreach(($plan['benefits'] ?? []) as $benefit)
                                            <li class="flex items-start gap-3 text-slate-600">
                                                <svg class="w-5 h-5 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                <span class="text-sm font-medium">{{ $benefit['text'] ?? '' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    
                                    <a href="{{ $pUrl }}" @if($pExt) target="_blank" @endif class="w-full block text-center py-3.5 rounded-full font-bold transition-all {{ $isHighlight ? 'btn-primary' : 'bg-slate-50 text-slate-900 hover:bg-slate-100 border border-slate-200' }}">
                                        {{ $pLabel }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- FAQ BLOCK --}}
                @if($type === 'faq')
                    <section class="py-24">
                        <div class="max-w-3xl mx-auto px-6">
                            <div class="text-center mb-16" data-aos="fade-up">
                                <h2 class="text-3xl md:text-4xl font-bold text-slate-900">{{ $block->heading ?? 'FAQ' }}</h2>
                            </div>
                            <div class="space-y-4">
                                @foreach(($data['items'] ?? []) as $item)
                                    <details class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition-all duration-300" data-aos="fade-up" data-aos-delay="{{ $loop->index * 50 }}">
                                        <summary class="flex items-center justify-between p-6 cursor-pointer font-bold text-lg text-slate-800 hover:bg-slate-50 transition select-none">
                                            <span>{{ $item['q'] ?? '' }}</span>
                                            <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center group-open:bg-primary group-open:text-white transition-colors duration-300 ml-4 shrink-0">
                                                <svg class="w-4 h-4 transition-transform duration-300 group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                                            </div>
                                        </summary>
                                        <div class="px-6 pb-8 pt-0 text-slate-500 leading-relaxed">
                                            {{ $item['a'] ?? '' }}
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

                {{-- CTA BLOCK --}}
                @if($type === 'cta')
                    <section class="py-24" data-aos="fade-up">
                        <div class="max-w-7xl mx-auto px-6">
                            <div class="bg-primary rounded-[3rem] p-12 lg:p-24 text-center lg:text-left flex flex-col lg:flex-row items-center justify-between gap-12 relative overflow-hidden shadow-2xl shadow-primary/30">
                                <div class="absolute inset-0 bg-white/5 opacity-50 pattern-grid"></div>
                                <div class="relative z-10 max-w-3xl text-white">
                                    <h2 class="text-4xl lg:text-6xl font-bold tracking-tight mb-6">{{ $block->heading ?? 'Siap Memulai?' }}</h2>
                                    @if($block->body) <p class="text-xl lg:text-2xl text-white/90 font-medium leading-relaxed">{{ $block->body }}</p> @endif
                                </div>
                                
                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="relative z-10 shrink-0">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="inline-flex items-center justify-center px-10 py-5 rounded-full bg-white text-primary font-bold text-lg shadow-xl hover:bg-slate-50 hover:scale-105 transition-all duration-300">
                                        {{ $label }}
                                        <svg class="w-5 h-5 ml-2 -mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- RICH TEXT BLOCK --}}
                @if($type === 'rich')
                    <section class="py-24 bg-white" data-aos="fade-up">
                        <div class="max-w-5xl mx-auto px-6 prose prose-xl prose-slate prose-headings:font-bold prose-a:text-primary">
                            {!! $block->content_html !!}
                        </div>
                    </section>
                @endif
        @empty
            <div class="min-h-[80vh] flex flex-col items-center justify-center px-6 text-center" data-aos="zoom-in">
                <div class="w-20 h-20 rounded-3xl bg-slate-100 flex items-center justify-center mb-6">
                    <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <h2 class="text-2xl font-bold text-slate-900">{{ $appName }}</h2>
                <p class="text-slate-500 mt-2">Halaman belum dikonfigurasi.</p>
            </div>
        @endforelse

        {{-- ACCESS REQUEST --}}
        <section class="py-24 bg-slate-50 border-t border-slate-200">
            <div class="max-w-xl mx-auto px-6 text-center" data-aos="fade-up">
                <h3 class="text-xl font-bold text-slate-900 mb-2">Akses Terbatas</h3>
                <p class="text-slate-500 mb-8">Masukkan email untuk request akses ke kelas ini.</p>
                
                @if(session('invite_requested')) 
                    <div class="p-4 bg-emerald-50 text-emerald-700 rounded-2xl text-sm font-bold border border-emerald-100 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Terkirim!
                    </div>
                @else
                    <form method="POST" action="{{ route('public.request-invite', ['merchant' => $merchant->slug]) }}" class="relative">
                        @csrf
                        <input type="email" name="email" required placeholder="Masukkan alamat email..." class="w-full rounded-full border-slate-300 focus:border-primary focus:ring-primary py-4 pl-6 pr-32 shadow-sm transition-shadow focus:shadow-lg outline-none">
                        <button type="submit" class="absolute right-2 top-2 bottom-2 bg-primary text-white px-6 rounded-full font-bold text-sm shadow-md hover:shadow-lg transition-all hover:scale-105 active:scale-95">
                            Kirim
                        </button>
                    </form>
                @endif
            </div>
        </section>

    </main>

    {{-- FLOATING WHATSAPP WIDGET --}}
    <div id="wa-widget" class="fixed bottom-8 right-6 z-[60] flex flex-col items-end gap-3 font-sans">
        {{-- Chat Box (Hidden) --}}
        <div id="wa-box" class="bg-white rounded-3xl shadow-[0_8px_40px_-10px_rgba(0,0,0,0.15)] border border-slate-100 w-[300px] overflow-hidden transition-all duration-300 origin-bottom-right scale-0 opacity-0 mb-2">
            {{-- Header --}}
            <div class="bg-[#25D366] p-5 text-white">
                <h4 class="font-bold text-lg leading-tight">Halo! 👋</h4>
                <p class="text-white/90 text-xs mt-1">Ada yang bisa kami bantu seputar kelas?</p>
            </div>
            
            {{-- Questions List --}}
            <div class="p-2 bg-slate-50/50">
                @php
                    $phone = $waNumber; 
                    $questions = [
                        'Halo admin, saya mau tanya cara daftarnya bagaimana?',
                        'Apakah ada promo untuk bulan ini?',
                        'Materi apa saja yang akan dipelajari?',
                        'Metode pembayaran apa saja yang tersedia?'
                    ];
                @endphp
                @foreach($questions as $q)
                    <a href="https://wa.me/{{ $phone }}?text={{ urlencode($q) }}" target="_blank" 
                       class="block p-3 mb-1 bg-white rounded-xl border border-slate-100 hover:border-[#25D366]/30 hover:bg-emerald-50/50 text-slate-600 text-sm transition-colors text-left">
                        {{ $q }}
                    </a>
                @endforeach
            </div>
            
            {{-- Custom Message Link --}}
            <div class="p-3 border-t border-slate-100 bg-white text-center">
                 <a href="https://wa.me/{{ $phone }}" target="_blank" class="text-xs font-bold text-[#25D366] hover:underline">
                     Chat Langsung ke WhatsApp &rarr;
                 </a>
            </div>
        </div>

        {{-- Toggle Button --}}
        <button onclick="toggleWa()" class="group flex items-center justify-center w-16 h-16 bg-[#25D366] rounded-full shadow-xl shadow-green-500/30 hover:scale-110 active:scale-95 transition-all duration-300 relative">
            {{-- WA Icon --}}
            <svg class="w-8 h-8 text-white transition-transform duration-300 group-[.open]:rotate-90 group-[.open]:opacity-0 absolute" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
            {{-- Close Icon --}}
            <svg class="w-8 h-8 text-white transition-all duration-300 opacity-0 rotate-90 group-[.open]:rotate-0 group-[.open]:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>

    {{-- FOOTER --}}
    <footer class="bg-white border-t border-slate-100 py-12">
        <div class="max-w-7xl mx-auto px-6 text-center">
            @if($logoUrl) <img src="{{ $logoUrl }}" class="h-7 mx-auto mb-6 opacity-40 grayscale hover:grayscale-0 transition duration-500"> @endif
            <p class="text-sm font-semibold text-slate-400">&copy; {{ date('Y') }} {{ $appName }}. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    {{-- SCRIPTS --}}
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.29/dist/lenis.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // 1. Initialize Lenis (Smooth Scroll)
        const lenis = new Lenis({
            duration: 1.2,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            direction: 'vertical',
            gestureDirection: 'vertical',
            smooth: true,
            mouseMultiplier: 1,
            smoothTouch: false,
            touchMultiplier: 2,
        });

        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }
        requestAnimationFrame(raf);

        // 2. Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 40,
            easing: 'ease-out-cubic',
        });

        // 3. WA Widget Logic
        function toggleWa() {
            const box = document.getElementById('wa-box');
            const btn = document.querySelector('#wa-widget button');
            
            if (box.classList.contains('scale-0')) {
                // Open
                box.classList.remove('scale-0', 'opacity-0');
                btn.classList.add('open');
            } else {
                // Close
                box.classList.add('scale-0', 'opacity-0');
                btn.classList.remove('open');
            }
        }

        // Close WA on click outside
        document.addEventListener('click', function(e) {
            const widget = document.getElementById('wa-widget');
            const box = document.getElementById('wa-box');
            const btn = document.querySelector('#wa-widget button');
            
            if (!widget.contains(e.target) && !box.classList.contains('scale-0')) {
                box.classList.add('scale-0', 'opacity-0');
                btn.classList.remove('open');
            }
        });
    </script>
</body>
</html>