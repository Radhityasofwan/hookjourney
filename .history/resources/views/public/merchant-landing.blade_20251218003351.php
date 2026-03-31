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
        $themeColor = $branding->theme_color ?? '#1a73e8'; // Google Blue Style Default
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind & Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { 
                        primary: '{{ $themeColor }}',
                        slate: {
                            50: '#f8f9fa',  /* Google Light Gray */
                            100: '#f1f3f4',
                            200: '#e8eaed',
                            300: '#dadce0',
                            400: '#bdc1c6',
                            500: '#9aa0a6',
                            600: '#80868b',
                            700: '#5f6368', /* Google Dark Gray Text */
                            800: '#3c4043', /* Google Darker Gray */
                            900: '#202124', /* Google Black */
                        }
                    },
                    fontFamily: { 
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'] 
                    },
                    boxShadow: {
                        'soft': '0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15)',
                        'card': '0 1px 3px 0 rgba(0,0,0,0.1), 0 1px 2px 0 rgba(0,0,0,0.06)',
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-font-smoothing: antialiased; }
        
        /* Google-style Buttons */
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
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-1px);
            filter: brightness(95%);
        }
        .btn-text {
            color: {{ $themeColor }}; background: transparent;
            padding: 0.625rem 1.25rem;
        }
        .btn-text:hover {
            background-color: rgba(var(--primary-rgb), 0.04); /* Need rgb fallback, using opacity instead */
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

        /* Custom Scrollbar for cleaner look */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f3f4; }
        ::-webkit-scrollbar-thumb { background: #dadce0; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #bdc1c6; }
    </style>
</head>

<body class="bg-white text-slate-800">

    {{-- HEADER / NAVBAR --}}
    {{-- Minimalist, Sticky, White Background --}}
    <header class="fixed top-0 inset-x-0 z-50 bg-white/95 backdrop-blur-sm border-b border-slate-200 transition-all duration-300">
        <div class="max-w-screen-xl mx-auto px-6 h-16 flex items-center justify-between">
            {{-- Logo Area --}}
            <a href="/{{ $merchant->slug }}" class="flex items-center gap-2.5 group">
                @if($logoUrl) 
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-8 w-auto object-contain">
                @else 
                    <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-primary text-white font-bold text-lg">
                        {{ substr($appName, 0, 1) }}
                    </div>
                @endif
                <span class="font-semibold text-xl tracking-tight text-slate-700 group-hover:text-slate-900 transition-colors">{{ $appName }}</span>
            </a>

            {{-- Actions --}}
            <div class="flex items-center gap-3">
                @if($globalPayUrl) 
                    <a href="{{ $globalPayUrl }}" target="_blank" class="hidden sm:inline-flex btn-text text-sm">
                        {{ $globalPayLabel }}
                    </a> 
                @endif
                <a href="/{{ $merchant->slug }}/login" class="btn btn-primary text-sm py-2 px-6">
                    Masuk
                </a>
            </div>
        </div>
    </header>

    {{-- MAIN CONTENT --}}
    <main class="flex-grow pt-16">
        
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
                <section class="relative pt-20 pb-16 lg:pt-32 lg:pb-24 overflow-hidden">
                    <div class="max-w-screen-xl mx-auto px-6">
                        <div class="flex flex-col lg:flex-row items-center gap-12 lg:gap-20">
                            {{-- Text Content --}}
                            <div class="flex-1 text-center lg:text-left max-w-2xl lg:max-w-none mx-auto">
                                <h1 class="text-4xl lg:text-6xl font-bold tracking-tight text-slate-900 leading-[1.15] mb-6">
                                    {{ $block->heading }}
                                </h1>
                                @if($block->body) 
                                    <p class="text-lg text-slate-600 leading-relaxed mb-8">{{ $block->body }}</p> 
                                @endif
                                
                                @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                                    <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="btn btn-primary text-lg px-8">
                                        {{ $label }}
                                    </a>
                                </div>
                            </div>
                            
                            {{-- Image Content --}}
                            @if($img) 
                                <div class="flex-1 w-full max-w-lg lg:max-w-none relative">
                                    {{-- Simple elegant image container --}}
                                    <div class="relative rounded-2xl overflow-hidden shadow-soft border border-slate-100 bg-white">
                                        <img src="{{ $img }}" class="w-full h-auto object-cover" alt="Hero Image">
                                    </div>
                                </div> 
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- FEATURES BLOCK --}}
            @if($type === 'features')
                <section class="py-20 bg-white">
                    <div class="max-w-screen-xl mx-auto px-6">
                        <div class="text-center max-w-3xl mx-auto mb-16">
                            <h2 class="text-3xl font-bold text-slate-900">{{ $block->heading ?? 'Fitur Unggulan' }}</h2>
                            @if($block->body) <p class="mt-4 text-lg text-slate-600">{{ $block->body }}</p> @endif
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                            @foreach(($data['items'] ?? []) as $item)
                                <div class="p-8 rounded-2xl border border-slate-200 hover:border-slate-300 transition-colors bg-white">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mb-6 text-primary">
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
                    <section class="py-20 bg-slate-50 border-y border-slate-100">
                        <div class="max-w-screen-xl mx-auto px-6">
                            <div class="text-center max-w-3xl mx-auto mb-16">
                                <h2 class="text-3xl font-bold text-slate-900">{{ $block->heading ?? 'Kata Alumni' }}</h2>
                                @if($block->body) <p class="mt-4 text-lg text-slate-600">{{ $block->body }}</p> @endif
                            </div>
                            <div class="columns-1 md:columns-2 lg:columns-3 gap-6 space-y-6">
                                @foreach($reviews as $review)
                                    <div class="break-inside-avoid bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                                        <div class="flex items-center gap-1 text-yellow-400 mb-4">
                                            @for($i=0; $i<5; $i++)
                                                <svg class="w-4 h-4 {{ $i < $review->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            @endfor
                                        </div>
                                        <p class="text-slate-700 leading-relaxed mb-6 text-sm">"{{ $review->review }}"</p>
                                        <div class="flex items-center gap-3">
                                            @php
                                                $userAvatar = $review->user->avatar_url 
                                                    ? \Illuminate\Support\Facades\Storage::url($review->user->avatar_url) 
                                                    : 'https://ui-avatars.com/api/?name='.urlencode($review->user->name).'&background=random&color=fff';
                                            @endphp
                                            <img src="{{ $userAvatar }}" class="w-10 h-10 rounded-full object-cover bg-slate-100">
                                            <div>
                                                <div class="font-bold text-sm text-slate-900">{{ $review->user->name }}</div>
                                                <div class="text-xs text-slate-500">{{ $review->course->title ?? 'Siswa' }}</div>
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
                <section class="py-20 bg-white">
                    <div class="max-w-screen-xl mx-auto px-6">
                        <div class="text-center max-w-3xl mx-auto mb-16">
                            <h2 class="text-3xl font-bold text-slate-900">{{ $block->heading ?? 'Pilih Paket' }}</h2>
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
                                <div class="flex flex-col p-8 bg-white rounded-2xl border {{ $isHighlight ? 'border-primary ring-1 ring-primary shadow-lg scale-105 z-10' : 'border-slate-200' }} transition-all">
                                    <h3 class="text-lg font-bold text-slate-900 mb-2">{{ $plan['name'] ?? 'Paket' }}</h3>
                                    <div class="flex items-baseline gap-1 mb-6">
                                        <span class="text-4xl font-bold text-slate-900">{{ $plan['price'] ?? 'Rp 0' }}</span>
                                        <span class="text-sm text-slate-500">{{ $plan['note'] ?? '' }}</span>
                                    </div>
                                    
                                    <ul class="space-y-4 flex-1 mb-8">
                                        @foreach(($plan['benefits'] ?? []) as $benefit)
                                            <li class="flex items-start gap-3 text-sm text-slate-600">
                                                <svg class="w-5 h-5 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                <span>{{ $benefit['text'] ?? '' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    
                                    <a href="{{ $pUrl }}" @if($pExt) target="_blank" @endif class="w-full block text-center py-2.5 rounded-full font-bold transition-all {{ $isHighlight ? 'btn-primary' : 'bg-slate-100 text-slate-900 hover:bg-slate-200' }}">
                                        {{ $pLabel }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- FAQ BLOCK --}}
                @if($type === 'faq')
                    <section class="py-20 bg-slate-50 border-y border-slate-100">
                        <div class="max-w-3xl mx-auto px-6">
                            <div class="text-center mb-12">
                                <h2 class="text-3xl font-bold text-slate-900">{{ $block->heading ?? 'FAQ' }}</h2>
                            </div>
                            <div class="space-y-4">
                                @foreach(($data['items'] ?? []) as $item)
                                    <details class="group bg-white rounded-xl border border-slate-200 overflow-hidden">
                                        <summary class="flex items-center justify-between p-5 cursor-pointer font-medium text-slate-900 hover:bg-slate-50 transition select-none">
                                            <span>{{ $item['q'] ?? '' }}</span>
                                            <svg class="w-5 h-5 text-slate-400 group-open:rotate-180 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                        </summary>
                                        <div class="px-5 pb-5 pt-0 text-slate-600 text-sm leading-7">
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
                    <section class="py-20 bg-white">
                        <div class="max-w-5xl mx-auto px-6 text-center">
                            <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-6">{{ $block->heading ?? 'Mulai Belajar Hari Ini' }}</h2>
                            @if($block->body) <p class="text-lg text-slate-600 mb-10 max-w-2xl mx-auto">{{ $block->body }}</p> @endif
                            
                            @php list($url, $label, $isExt) = $resolveCta($block->cta_url, $block->cta_label); @endphp
                            <a href="{{ $url }}" @if($isExt) target="_blank" @endif class="btn btn-primary text-lg px-10 py-4">
                                {{ $label }}
                            </a>
                        </div>
                    </section>
                @endif

                {{-- RICH TEXT BLOCK --}}
                @if($type === 'rich')
                    <section class="py-20 bg-white">
                        <div class="max-w-4xl mx-auto px-6 prose prose-lg prose-slate prose-headings:font-bold prose-a:text-primary">
                            {!! $block->content_html !!}
                        </div>
                    </section>
                @endif
        @empty
            {{-- EMPTY STATE --}}
            <div class="min-h-[60vh] flex flex-col items-center justify-center px-6 text-center">
                <div class="w-20 h-20 rounded-2xl bg-slate-100 flex items-center justify-center mb-6">
                    <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <h2 class="text-2xl font-bold text-slate-900">{{ $appName }}</h2>
                <p class="text-slate-500 mt-2">Halaman ini belum dikonfigurasi.</p>
            </div>
        @endforelse

        {{-- ACCESS REQUEST --}}
        <section class="py-20 bg-slate-50 border-t border-slate-200">
            <div class="max-w-xl mx-auto px-6 text-center">
                <h3 class="text-lg font-bold text-slate-900 mb-2">Belum punya akses?</h3>
                <p class="text-sm text-slate-600 mb-6">Masukkan email Anda untuk mengajukan permohonan akses ke kelas ini.</p>
                
                @if(session('invite_requested')) 
                    <div class="p-3 bg-green-50 text-green-700 rounded-lg text-sm font-medium border border-green-100">
                        ✅ Permintaan berhasil dikirim!
                    </div>
                @else
                    <form method="POST" action="{{ route('public.request-invite', ['merchant' => $merchant->slug]) }}" class="flex gap-2">
                        @csrf
                        <input type="email" name="email" required placeholder="nama@email.com" class="flex-1 rounded-full border-slate-300 focus:border-primary focus:ring-primary px-5 py-2.5 text-sm">
                        <button type="submit" class="btn btn-primary py-2.5 px-6 whitespace-nowrap">Kirim</button>
                    </form>
                @endif
            </div>
        </section>

    </main>

    {{-- FOOTER --}}
    <footer class="bg-white border-t border-slate-200 py-12">
        <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="text-sm text-slate-500">
                &copy; {{ date('Y') }} <strong>{{ $appName }}</strong>. All rights reserved.
            </div>
            <div class="flex gap-6">
                {{-- Social Icons Placeholder --}}
                <a href="#" class="text-slate-400 hover:text-slate-600 transition"><span class="sr-only">Instagram</span><svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.468.4c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd" /></svg></a>
            </div>
        </div>
    </footer>

</body>
</html>