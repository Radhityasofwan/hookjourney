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
        $themeColor = $branding->theme_color ?? '#1a73e8'; // Google Blue Style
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
                            50: '#f8f9fa',
                            100: '#f1f3f4',
                            200: '#e8eaed',
                            300: '#dadce0',
                            400: '#bdc1c6',
                            500: '#9aa0a6',
                            600: '#80868b',
                            700: '#5f6368',
                            800: '#3c4043',
                            900: '#202124',
                        }
                    },
                    fontFamily: { 
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'] 
                    },
                    boxShadow: {
                        'soft': '0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15)',
                        'float': '0 20px 40px -10px rgba(0,0,0,0.1), 0 0 20px -5px rgba(0,0,0,0.05)',
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-font-smoothing: antialiased; }
        
        /* Button Styles */
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 0.625rem 1.75rem; border-radius: 9999px; font-weight: 600; font-size: 0.95rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-primary {
            background-color: {{ $themeColor }}; color: white;
            border: 1px solid transparent;
        }
        .btn-primary:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(-1px);
            filter: brightness(95%);
        }
        .btn-text {
            color: {{ $themeColor }}; background: transparent;
            padding: 0.625rem 1.25rem; border-radius: 9999px;
        }
        .btn-text:hover {
            background-color: #f1f3f4;
        }

        /* Detail/FAQ Animation */
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] summary ~ * { animation: slideDown 0.2s ease-in-out; }
        @keyframes slideDown { 
            0% { opacity: 0; transform: translateY(-5px); } 
            100% { opacity: 1; transform: translateY(0); } 
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f3f4; }
        ::-webkit-scrollbar-thumb { background: #dadce0; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #bdc1c6; }
    </style>
</head>

<body class="bg-white text-slate-800">

    {{-- HEADER / NAVBAR (Floating Capsule Glassmorph) --}}
    <header class="fixed top-6 inset-x-0 z-50 flex justify-center pointer-events-none px-4">
        <div class="pointer-events-auto w-full max-w-5xl bg-white/80 backdrop-blur-xl border border-white/60 shadow-float rounded-full px-3 py-2 flex items-center justify-between transition-all duration-300 ring-1 ring-slate-900/5"
             data-aos="fade-down" data-aos-duration="800">
            
            {{-- Logo Area --}}
            <a href="/{{ $merchant->slug }}" class="flex items-center gap-3 pl-4 group">
                @if($logoUrl) 
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-8 w-auto object-contain">
                @else 
                    <div class="flex items-center justify-center w-9 h-9 rounded-full bg-primary text-white font-bold text-lg shadow-md shadow-primary/30">
                        {{ substr($appName, 0, 1) }}
                    </div>
                @endif
                <span class="font-bold text-lg tracking-tight text-slate-700 group-hover:text-slate-900 transition-colors">{{ $appName }}</span>
            </a>

            {{-- Actions --}}
            <div class="flex items-center gap-1 pr-1">
                @if($globalPayUrl) 
                    <a href="{{ $globalPayUrl }}" target="_blank" class="hidden md:inline-flex btn-text text-sm font-semibold">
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
    <main class="flex-grow pt-32">
        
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

                // AOS Delay Stagger
                $aosDelay = ($index % 3) * 100;
            @endphp

            {{-- HERO BLOCK --}}
            @if($type === 'hero')
                <section class="relative pt-10 pb-20 lg:pt-20 lg:pb-32 overflow-hidden">
                    <div class="max-w-7xl mx-auto px-6">
                        <div class="flex flex-col lg:flex-row items-center gap-12 lg:gap-20">
                            {{-- Text Content --}}
                            <div class="flex-1 text-center lg:text-left max-w-2xl lg:max-w-none mx-auto" data-aos="fade-right" data-aos-duration="1000">
                                <span class="inline-block py-1.5 px-4 rounded-full bg-primary/10 text-primary font-bold text-xs uppercase tracking-wider mb-6">
                                    Platform Belajar Masa Depan
                                </span>
                                <h1 class="text-4xl lg:text-6xl font-extrabold tracking-tight text-slate-900 leading-[1.1] mb-8">
                                    {{ $block->heading }}
                                </h1>
                                @if($block->body) 
                                    <p class="text-xl text-slate-600 leading-relaxed mb-10 max-w-lg mx-auto lg:mx-0">{{ $block->body }}</p> 
                                @endif
                                
                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="btn btn-primary text-lg px-10 py-4 shadow-xl shadow-primary/20">
                                        {{ $label }}
                                    </a>
                                    @if($globalPayUrl)
                                        <a href="{{ $globalPayUrl }}" target="_blank" class="btn btn-text border border-slate-200 text-slate-600 hover:bg-slate-50 text-lg px-8 py-4">
                                            Konsultasi
                                        </a>
                                    @endif
                                </div>
                            </div>
                            
                            {{-- Image Content --}}
                            @if($img) 
                                <div class="flex-1 w-full max-w-xl lg:max-w-none relative" data-aos="fade-left" data-aos-duration="1000" data-aos-delay="200">
                                    {{-- Simple Clean Image Container --}}
                                    <div class="relative rounded-[32px] overflow-hidden shadow-2xl bg-white border-4 border-white/50 ring-1 ring-slate-900/5 transform hover:scale-[1.01] transition-transform duration-500">
                                        <img src="{{ $img }}" class="w-full h-auto object-cover" alt="Hero Image">
                                    </div>
                                    <!-- Decorative Elements (Minimalist) -->
                                    <div class="absolute -z-10 -bottom-10 -right-10 w-40 h-40 bg-primary/20 rounded-full blur-3xl opacity-50"></div>
                                </div> 
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- FEATURES BLOCK --}}
            @if($type === 'features')
                <section class="py-24 bg-white relative rounded-[40px] my-10 border border-slate-100 mx-4 lg:mx-10 overflow-hidden shadow-sm">
                    <div class="max-w-7xl mx-auto px-6">
                        <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                            <h2 class="text-3xl md:text-5xl font-bold text-slate-900 tracking-tight">{{ $block->heading ?? 'Fitur Unggulan' }}</h2>
                            @if($block->body) <p class="mt-6 text-xl text-slate-600">{{ $block->body }}</p> @endif
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            @foreach(($data['items'] ?? []) as $item)
                                <div class="p-8 rounded-[24px] border border-slate-100 bg-white hover:border-slate-200 hover:shadow-lg transition-all duration-300 group" 
                                     data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                                    <div class="w-12 h-12 rounded-2xl bg-primary/10 flex items-center justify-center mb-6 text-primary">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                    <h3 class="font-bold text-xl text-slate-900 mb-3">{{ $item['title'] ?? 'Fitur' }}</h3>
                                    <p class="text-slate-600 leading-relaxed">{{ $item['desc'] ?? '' }}</p>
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
                    <section class="py-24">
                        <div class="max-w-7xl mx-auto px-6">
                            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="zoom-in">
                                <h2 class="text-3xl md:text-4xl font-bold text-slate-900 tracking-tight">{{ $block->heading ?? 'Kata Alumni' }}</h2>
                                @if($block->body) <p class="mt-6 text-xl text-slate-600">{{ $block->body }}</p> @endif
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                                @foreach($reviews as $review)
                                    <div class="bg-white p-8 rounded-[24px] border border-slate-100 shadow-card hover:shadow-soft transition-all"
                                         data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                                        <div class="flex items-center gap-1 text-yellow-400 mb-6">
                                            @for($i=0; $i<5; $i++)
                                                <svg class="w-5 h-5 {{ $i < $review->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @endfor
                                        </div>
                                        <p class="text-slate-700 italic mb-8 flex-grow leading-relaxed text-lg">"{{ $review->review }}"</p>
                                        <div class="flex items-center gap-4 pt-6 border-t border-slate-50">
                                            @php
                                                $userAvatar = $review->user->avatar_url 
                                                    ? \Illuminate\Support\Facades\Storage::url($review->user->avatar_url) 
                                                    : 'https://ui-avatars.com/api/?name='.urlencode($review->user->name).'&background=random&color=fff';
                                            @endphp
                                            <img src="{{ $userAvatar }}" class="w-10 h-10 rounded-full object-cover shadow-sm bg-slate-50">
                                            <div>
                                                <div class="font-bold text-slate-900">{{ $review->user->name }}</div>
                                                <div class="text-xs text-slate-500 font-medium">{{ $review->course->title ?? 'Siswa' }}</div>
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
                        <div class="text-center max-w-3xl mx-auto mb-16">
                            <h2 class="text-3xl md:text-5xl font-bold text-slate-900 tracking-tight">{{ $block->heading ?? 'Pilih Paket' }}</h2>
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
                                <div class="flex flex-col p-8 bg-white rounded-[32px] border {{ $isHighlight ? 'border-primary ring-1 ring-primary shadow-xl scale-105 z-10' : 'border-slate-200' }} transition-all"
                                     data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
                                    @if($isHighlight) 
                                        <div class="self-start bg-primary/10 text-primary text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest mb-6">
                                            Rekomendasi
                                        </div> 
                                    @endif
                                    
                                    <h3 class="text-xl font-bold text-slate-900 mb-2">{{ $plan['name'] ?? 'Paket' }}</h3>
                                    <div class="flex items-baseline gap-1 mb-8">
                                        <span class="text-4xl font-bold text-slate-900">{{ $plan['price'] ?? 'Rp 0' }}</span>
                                        <span class="text-sm text-slate-500">{{ $plan['note'] ?? '' }}</span>
                                    </div>
                                    
                                    <ul class="space-y-4 flex-1 mb-10">
                                        @foreach(($plan['benefits'] ?? []) as $benefit)
                                            <li class="flex items-start gap-3 text-slate-600">
                                                <svg class="w-5 h-5 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                <span>{{ $benefit['text'] ?? '' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    
                                    <a href="{{ $pUrl }}" @if($pExt) target="_blank" @endif class="w-full block text-center py-3 rounded-full font-bold transition-all {{ $isHighlight ? 'btn-primary' : 'bg-slate-50 text-slate-900 hover:bg-slate-100 border border-slate-200' }}">
                                        {{ $pLabel }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- FAQ BLOCK --}}
                @if($type === 'faq')
                    <section class="py-24 bg-slate-50 border-t border-slate-200">
                        <div class="max-w-3xl mx-auto px-6">
                            <div class="text-center mb-12">
                                <h2 class="text-3xl font-bold text-slate-900">{{ $block->heading ?? 'FAQ' }}</h2>
                            </div>
                            <div class="space-y-4">
                                @foreach(($data['items'] ?? []) as $item)
                                    <details class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition-all duration-300" data-aos="fade-up">
                                        <summary class="flex items-center justify-between p-6 cursor-pointer font-medium text-slate-900 hover:bg-slate-50 transition select-none">
                                            <span>{{ $item['q'] ?? '' }}</span>
                                            <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center group-open:bg-primary group-open:text-white transition-colors duration-300 ml-4 shrink-0">
                                                <svg class="w-4 h-4 transition-transform duration-300 group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                                            </div>
                                        </summary>
                                        <div class="px-6 pb-8 pt-0 text-slate-600 text-sm leading-relaxed">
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
                            <div class="bg-primary rounded-[3rem] p-12 lg:p-20 text-center lg:text-left flex flex-col lg:flex-row items-center justify-between gap-12 relative overflow-hidden shadow-2xl shadow-primary/20">
                                <div class="absolute inset-0 bg-white/10 opacity-20"></div>
                                <div class="relative z-10 max-w-2xl text-white">
                                    <h2 class="text-3xl md:text-5xl font-bold mb-6">{{ $block->heading ?? 'Siap Memulai?' }}</h2>
                                    @if($block->body) <p class="text-xl text-white/90 leading-relaxed">{{ $block->body }}</p> @endif
                                </div>
                                
                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="relative z-10 shrink-0">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="inline-flex items-center justify-center px-10 py-5 rounded-full bg-white text-primary font-bold text-lg shadow-xl hover:bg-slate-50 hover:scale-105 transition-all duration-300">
                                        {{ $label }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- RICH TEXT BLOCK --}}
                @if($type === 'rich')
                    <section class="py-24 bg-white" data-aos="fade-up">
                        <div class="max-w-4xl mx-auto px-6 prose prose-lg prose-slate prose-headings:font-bold prose-a:text-primary">
                            {!! $block->content_html !!}
                        </div>
                    </section>
                @endif
        @empty
            <div class="min-h-[80vh] flex flex-col items-center justify-center px-6 text-center" data-aos="zoom-in">
                <div class="w-24 h-24 rounded-3xl bg-slate-100 flex items-center justify-center mb-8">
                    <svg class="w-12 h-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <h2 class="text-3xl font-bold text-slate-900">{{ $appName }}</h2>
                <p class="text-slate-500 mt-4 text-xl">Halaman ini belum dikonfigurasi.</p>
            </div>
        @endforelse

        {{-- ACCESS REQUEST --}}
        <section class="py-24 bg-white border-t border-slate-100">
            <div class="max-w-xl mx-auto px-6 text-center" data-aos="fade-up">
                <h3 class="text-2xl font-bold text-slate-900 mb-3">Belum punya akses?</h3>
                <p class="text-lg text-slate-600 mb-10">Masukkan email Anda untuk mengajukan permohonan akses.</p>
                
                @if(session('invite_requested')) 
                    <div class="p-6 bg-emerald-50 text-emerald-700 rounded-2xl text-lg font-bold border border-emerald-100">
                        ✅ Permintaan berhasil dikirim!
                    </div>
                @else
                    <form method="POST" action="{{ route('public.request-invite', ['merchant' => $merchant->slug]) }}" class="relative group">
                        @csrf
                        <input type="email" name="email" required placeholder="Masukkan alamat email..." class="w-full rounded-full border-slate-300 focus:border-primary focus:ring-primary py-5 pl-8 pr-32 text-lg shadow-sm transition-all focus:shadow-md outline-none">
                        <button type="submit" class="absolute right-2 top-2 bottom-2 bg-primary text-white px-8 rounded-full font-bold text-sm shadow-md hover:shadow-lg transition-all hover:scale-105 active:scale-95">
                            Kirim
                        </button>
                    </form>
                @endif
            </div>
        </section>

    </main>

    {{-- FOOTER --}}
    <footer class="bg-white border-t border-slate-100 py-16">
        <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between gap-8">
            <div class="text-slate-500 font-medium">
                &copy; {{ date('Y') }} <strong>{{ $appName }}</strong>. All rights reserved.
            </div>
            <div class="flex gap-6">
                {{-- Social Icons --}}
                <a href="#" class="text-slate-400 hover:text-slate-600 transition"><span class="sr-only">Facebook</span><svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" /></svg></a>
                <a href="#" class="text-slate-400 hover:text-slate-600 transition"><span class="sr-only">Twitter</span><svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84" /></svg></a>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true,
            offset: 40,
            easing: 'ease-out-cubic',
        });
    </script>
</body>
</html>