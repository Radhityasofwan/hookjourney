<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        /** @var \App\Models\Merchant $merchant */
        /** @var \App\Models\LandingPage $page */
        /** @var \Illuminate\Support\Collection|\App\Models\LandingBlock[] $blocks */

        // Data Setup
        $branding = $merchant->branding ?? null;
        $settings = $page->settings ?? [];

        // SEO Defaults
        $appName = $branding->app_name ?? $merchant->name;
        $title   = ($settings['seo_title'] ?? null) ?: $appName;
        $desc    = $settings['seo_description'] ?? 'Platform belajar online terbaik.';
        $ogImage = $settings['og_image_url'] ?? null;

        // Visuals
        $themeColor = $branding->theme_color ?? '#111827';
        $logoUrl    = $branding->logo_url ? \Illuminate\Support\Facades\Storage::url($branding->logo_url) : null;
        $iconUrl    = $branding->icon_url ? \Illuminate\Support\Facades\Storage::url($branding->icon_url) : null;

        // Global Payment/Action Settings
        $globalPayUrl   = $settings['payment_default_url'] ?? null;
        $globalPayLabel = $settings['payment_contact_label'] ?? 'Hubungi Admin';
        $globalPayNote  = $settings['payment_note'] ?? null;

        // Helper untuk Image URL
        $getImg = fn($path) => $path ? \Illuminate\Support\Facades\Storage::url($path) : null;
    @endphp

    <title>{{ $title }}</title>
    <meta name="description" content="{{ $desc }}">
    <meta name="theme-color" content="{{ $themeColor }}">

    <!-- Open Graph -->
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $desc }}">
    @if($ogImage) <meta property="og:image" content="{{ $ogImage }}"> @endif

    <!-- PWA / Icons -->
    @if($iconUrl) <link rel="icon" href="{{ $iconUrl }}"> @endif
    
    {{-- Manifest Link: Added error handling check via JS console if 500 occurs, but link stays for PWA support --}}
    <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest">

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- TAILWIND CDN (FALLBACK/FIX FOR BROKEN STYLES) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '{{ $themeColor }}',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; }
        
        /* Modern Utilities Override */
        .btn-primary {
            background-color: {{ $themeColor }};
            color: white;
            transition: all 0.2s;
        }
        .btn-primary:hover {
            filter: brightness(110%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0, 0.15);
        }

        .btn-outline {
            border: 1px solid {{ $themeColor }};
            color: {{ $themeColor }};
            background: transparent;
            transition: all 0.2s;
        }
        .btn-outline:hover {
            background-color: rgba(0,0,0, 0.05);
        }

        /* FAQ Details Animation */
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] summary ~ * { animation: sweep .3s ease-in-out; }
        @keyframes sweep { 0% {opacity: 0; transform: translateY(-5px)} 100% {opacity: 1; transform: translateY(0)} }
    </style>
</head>

<body class="bg-gray-50 text-gray-900 antialiased selection:bg-primary selection:text-white">
    <div class="min-h-screen flex flex-col">

        {{-- HEADER --}}
        <header class="sticky top-0 z-50 w-full transition-all duration-300 bg-white/80 backdrop-blur-md border-b border-gray-100">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                {{-- Logo / Name --}}
                <a href="/{{ $merchant->slug }}" class="flex items-center gap-3 hover:opacity-80 transition">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo" class="h-9 w-auto object-contain">
                    @else
                        <span class="font-bold text-xl tracking-tight text-gray-900">{{ $appName }}</span>
                    @endif
                </a>

                {{-- Actions --}}
                <div class="flex items-center gap-3">
                    @if($globalPayUrl)
                        <a href="{{ $globalPayUrl }}" target="_blank" class="hidden sm:inline-flex btn-outline px-4 py-2 rounded-xl text-sm font-semibold">
                            {{ $globalPayLabel }}
                        </a>
                    @endif
                    <a href="/{{ $merchant->slug }}/login" class="text-sm font-medium text-gray-600 hover:text-primary transition">
                        Login
                    </a>
                </div>
            </div>
        </header>

        {{-- MAIN CONTENT --}}
        <main class="flex-grow space-y-16 py-10">

            @forelse($blocks as $block)
                @php
                    $type = $block->block_type;
                    $data = $block->data ?? [];
                    $img  = $getImg($block->image_path);

                    // Resolve CTA logic per block
                    $resolveCta = function($customUrl, $customLabel) use ($globalPayUrl, $globalPayLabel, $merchant) {
                        $url   = $customUrl ?: ($globalPayUrl ?: "/{$merchant->slug}/login");
                        $label = $customLabel ?: ($globalPayUrl ? $globalPayLabel : 'Mulai Sekarang');
                        $isExt = \Illuminate\Support\Str::startsWith($url, ['http', 'wa.me']);
                        return [$url, $label, $isExt];
                    };
                @endphp

                {{-- BLOCK: HERO --}}
                @if($type === 'hero')
                    <section class="max-w-6xl mx-auto px-4 sm:px-6">
                        <div class="bg-white rounded-3xl p-8 md:p-12 lg:p-16 shadow-sm border border-gray-100 flex flex-col lg:flex-row items-center gap-10">
                            <div class="flex-1 text-center lg:text-left space-y-6">
                                <h1 class="text-4xl lg:text-5xl font-extrabold tracking-tight text-gray-900 leading-tight">
                                    {{ $block->heading }}
                                </h1>
                                @if($block->body)
                                    <p class="text-lg text-gray-600 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                                        {{ $block->body }}
                                    </p>
                                @endif

                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start pt-2">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="btn-primary px-8 py-4 rounded-2xl font-bold text-lg shadow-lg shadow-primary/20">
                                        {{ $label }}
                                    </a>
                                </div>
                                @if($globalPayNote)
                                    <p class="text-xs text-gray-400 font-medium">{{ $globalPayNote }}</p>
                                @endif
                            </div>
                            
                            @if($img)
                                <div class="flex-1 w-full max-w-lg lg:max-w-none">
                                    <img src="{{ $img }}" alt="Hero" class="w-full h-auto rounded-2xl shadow-2xl shadow-gray-200 rotate-1 hover:rotate-0 transition duration-500">
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                {{-- BLOCK: FEATURES --}}
                @if($type === 'features')
                    <section class="max-w-6xl mx-auto px-4 sm:px-6">
                        <div class="text-center max-w-3xl mx-auto mb-12">
                            <h2 class="text-3xl font-bold text-gray-900">{{ $block->heading ?? 'Fitur Unggulan' }}</h2>
                            @if($block->body) <p class="mt-4 text-gray-600">{{ $block->body }}</p> @endif
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach(($data['items'] ?? []) as $item)
                                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition duration-300">
                                    <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center mb-4 text-primary">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                    <h3 class="font-bold text-lg text-gray-900 mb-2">{{ $item['title'] ?? '' }}</h3>
                                    <p class="text-sm text-gray-600 leading-relaxed">{{ $item['desc'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- BLOCK: PRICING --}}
                @if($type === 'pricing')
                    <section class="max-w-6xl mx-auto px-4 sm:px-6">
                        <div class="text-center max-w-3xl mx-auto mb-12">
                            <h2 class="text-3xl font-bold text-gray-900">{{ $block->heading ?? 'Pilih Paket' }}</h2>
                            @if($block->body) <p class="mt-4 text-gray-600">{{ $block->body }}</p> @endif
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                            @foreach(($data['plans'] ?? []) as $plan)
                                @php 
                                    $isHighlight = !empty($plan['highlight']); 
                                    
                                    // FIX: Array key safety
                                    $planName = $plan['name'] ?? 'Paket';
                                    $planPrice = $plan['price'] ?? '';
                                    $planNote = $plan['note'] ?? '';
                                    $planBenefits = $plan['benefits'] ?? [];

                                    // FIX: Null coalescing for optional keys
                                    $planPayUrl = $plan['payment_url'] ?? null;
                                    $planCtaLabel = $plan['cta_label'] ?? null;

                                    // Logic Priority
                                    $pUrl = $planPayUrl ?: ($globalPayUrl ?: "/{$merchant->slug}/login");
                                    $pLabel = $planCtaLabel ?: ($globalPayUrl ? $globalPayLabel : 'Ambil Paket');
                                    $pExt = \Illuminate\Support\Str::startsWith($pUrl, ['http', 'wa.me']);
                                @endphp

                                <div class="relative flex flex-col p-8 bg-white rounded-3xl border {{ $isHighlight ? 'border-primary ring-2 ring-primary ring-offset-2 shadow-xl scale-105 z-10' : 'border-gray-100 shadow-sm' }} transition-all duration-300">
                                    @if($isHighlight)
                                        <div class="absolute top-0 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-primary text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide">
                                            Rekomendasi
                                        </div>
                                    @endif

                                    <h3 class="text-xl font-bold text-gray-900">{{ $planName }}</h3>
                                    <div class="mt-4 flex items-baseline gap-1">
                                        <span class="text-3xl font-extrabold tracking-tight">{{ $planPrice }}</span>
                                        @if(!empty($planNote))
                                            <span class="text-sm text-gray-500 font-medium">{{ $planNote }}</span>
                                        @endif
                                    </div>

                                    <ul class="mt-8 space-y-4 flex-1">
                                        @foreach($planBenefits as $benefit)
                                            <li class="flex items-start gap-3 text-sm text-gray-600">
                                                <svg class="w-5 h-5 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                <span>{{ $benefit }}</span>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="mt-8 pt-6 border-t border-gray-50">
                                        <a href="{{ $pUrl }}" @if($pExt) target="_blank" @endif class="w-full block text-center py-3 rounded-xl font-bold {{ $isHighlight ? 'btn-primary' : 'bg-gray-50 text-gray-900 hover:bg-gray-100' }}">
                                            {{ $pLabel }}
                                        </a>
                                        @if($globalPayNote)
                                            <p class="mt-3 text-center text-xs text-gray-400">{{ $globalPayNote }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- BLOCK: FAQ --}}
                @if($type === 'faq')
                    <section class="max-w-3xl mx-auto px-4 sm:px-6">
                        <div class="text-center mb-10">
                            <h2 class="text-2xl font-bold text-gray-900">{{ $block->heading ?? 'FAQ' }}</h2>
                        </div>
                        <div class="space-y-4">
                            @foreach(($data['items'] ?? []) as $item)
                                <details class="group bg-white rounded-2xl border border-gray-100 overflow-hidden">
                                    <summary class="flex items-center justify-between p-5 cursor-pointer font-semibold text-gray-900 hover:bg-gray-50 transition select-none">
                                        <span>{{ $item['q'] ?? '' }}</span>
                                        <svg class="w-5 h-5 text-gray-400 group-open:rotate-180 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                    </summary>
                                    <div class="px-5 pb-5 pt-0 text-gray-600 text-sm leading-relaxed border-t border-transparent group-open:border-gray-50">
                                        {{ $item['a'] ?? '' }}
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- BLOCK: CTA --}}
                @if($type === 'cta')
                    <section class="max-w-6xl mx-auto px-4 sm:px-6">
                        <div class="bg-primary rounded-3xl p-8 md:p-12 text-center md:text-left flex flex-col md:flex-row items-center justify-between gap-8 relative overflow-hidden">
                            <!-- Background Pattern -->
                            <div class="absolute top-0 right-0 -mt-10 -mr-10 w-64 h-64 bg-white/10 rounded-full blur-3xl opacity-20"></div>
                            
                            <div class="relative z-10 max-w-2xl text-white">
                                <h2 class="text-3xl font-bold">{{ $block->heading ?? 'Siap Memulai?' }}</h2>
                                @if($block->body) <p class="mt-3 text-white/90 text-lg">{{ $block->body }}</p> @endif
                            </div>

                            @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                            <div class="relative z-10 flex flex-col items-center gap-2">
                                <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="bg-white text-gray-900 px-8 py-4 rounded-xl font-bold hover:bg-gray-50 transition shadow-lg">
                                    {{ $label }}
                                </a>
                                @if($globalPayNote)
                                    <span class="text-xs text-white/80">{{ $globalPayNote }}</span>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif

                {{-- BLOCK: RICH HTML --}}
                @if($type === 'rich')
                    <section class="max-w-4xl mx-auto px-4 sm:px-6 prose prose-lg prose-indigo bg-white p-8 rounded-3xl border border-gray-100">
                        {!! $block->content_html !!}
                    </section>
                @endif

            @empty
                {{-- Fallback Empty State --}}
                <div class="text-center py-20 px-4">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900">Selamat Datang di {{ $appName }}</h2>
                    <p class="text-gray-500 mt-2">Halaman ini belum dikonfigurasi oleh merchant.</p>
                </div>
            @endforelse

            {{-- REQUEST INVITE SECTION --}}
            <section class="max-w-2xl mx-auto px-4 sm:px-6">
                <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center shadow-sm">
                    <h2 class="text-xl font-bold text-gray-900">Akses Terbatas</h2>
                    <p class="text-sm text-gray-600 mt-2 mb-6">
                        Kelas ini bersifat invite-only. Masukkan email Anda untuk meminta akses.
                    </p>

                    @if(session('invite_requested'))
                        <div class="p-4 bg-green-50 text-green-700 rounded-xl text-sm font-medium animate-pulse">
                            ✅ Permintaan terkirim! Silakan tunggu persetujuan admin.
                        </div>
                    @else
                        <form method="POST" action="{{ route('public.request-invite', ['merchant' => $merchant->slug]) }}" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            <input type="email" name="email" required placeholder="Masukkan alamat email Anda..." 
                                class="flex-1 rounded-xl border-gray-300 focus:border-primary focus:ring-primary py-3 px-4 text-sm shadow-sm">
                            
                            <button type="submit" class="btn-primary px-6 py-3 rounded-xl font-bold text-sm whitespace-nowrap">
                                Minta Akses
                            </button>
                        </form>
                        @error('email')
                            <p class="text-red-500 text-xs mt-2 text-left">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            </section>

        </main>

        {{-- FOOTER --}}
        <footer class="bg-white border-t border-gray-100 py-10">
            <div class="max-w-6xl mx-auto px-4 text-center">
                <p class="text-sm text-gray-500 font-medium">
                    &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.
                </p>
                <p class="text-xs text-gray-400 mt-2">Powered by {{ config('app.name') }} SaaS</p>
            </div>
        </footer>
    </div>
</body>
</html>