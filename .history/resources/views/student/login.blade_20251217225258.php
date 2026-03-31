<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  @php
    use App\Models\Merchant as MerchantModel;

    // Logika Resolusi Merchant
    $merchantModel = null;
    if (isset($merchant) && $merchant instanceof MerchantModel) {
      $merchantModel = $merchant;
    } else {
      $routeMerchant = request()->route('merchant');
      if ($routeMerchant instanceof MerchantModel) {
        $merchantModel = $routeMerchant;
      } elseif (is_string($routeMerchant) && $routeMerchant !== '') {
        $merchantModel = MerchantModel::query()->where('slug', $routeMerchant)->with('branding')->first();
      } elseif (isset($merchant) && is_string($merchant) && $merchant !== '') {
        $merchantModel = MerchantModel::query()->where('slug', $merchant)->with('branding')->first();
      }
    }

    // Branding Setup
    $branding = $merchantModel?->branding;
    $appName = $branding?->app_name ?: ($merchantModel?->name ?? 'Ecourse');
    $theme = $branding?->theme_color ?: '#4f46e5'; // Default Indigo
    $ver = (int)($branding?->updated_version ?: 1);

    $merchantSlug = $merchantModel?->slug ?? null;
    $logoUrl = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;
  @endphp

  <title>Login — {{ $appName }}</title>
  
  {{-- Meta PWA --}}
  <meta name="theme-color" content="#ffffff">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  
  @if($merchantSlug)
    <link rel="manifest" href="/{{ $merchantSlug }}/manifest.webmanifest?v={{ $ver }}">
  @endif

  {{-- Vite Resources --}}
  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    :root { --theme: {{ $theme }}; }
    body { 
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; 
        -webkit-tap-highlight-color: transparent;
        touch-action: manipulation;
    }
  </style>
</head>
<body class="antialiased text-slate-800 bg-slate-50 min-h-screen flex flex-col items-center justify-center p-6 relative overflow-hidden">

  {{-- Background Decoration (Konsisten) --}}
  <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
      <div class="absolute top-[-10%] left-[-10%] w-[80%] h-[80%] rounded-full bg-blue-100/50 blur-[100px]"></div>
      <div class="absolute bottom-[-10%] right-[-10%] w-[80%] h-[80%] rounded-full bg-purple-100/50 blur-[100px]"></div>
      <div class="absolute inset-0 opacity-[0.4]" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 24px 24px;"></div>
  </div>

  {{-- Main Card --}}
  <div class="w-full max-w-[380px] bg-white/80 backdrop-blur-2xl rounded-[40px] shadow-2xl shadow-slate-200/50 border border-white/60 relative z-10 overflow-hidden animate-[fadeIn_0.6s_cubic-bezier(0.16,1,0.3,1)]">
    
    {{-- Header --}}
    <div class="p-8 pb-6 border-b border-slate-100/50 text-center relative">
        <div class="absolute inset-0 bg-gradient-to-b from-white/50 to-transparent"></div>
        <div class="relative z-10">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo" class="w-20 h-20 rounded-[24px] object-cover mx-auto mb-5 shadow-xl shadow-indigo-500/10 border-[4px] border-white">
            @else
                <div class="w-20 h-20 rounded-[24px] bg-[var(--theme)] flex items-center justify-center mx-auto mb-5 shadow-xl shadow-indigo-500/20 text-white font-black text-3xl border-[4px] border-white">
                    {{ substr($appName, 0, 1) }}
                </div>
            @endif
            
            <h1 class="text-[22px] font-black text-slate-900 leading-tight tracking-tight">Selamat Datang</h1>
            <p class="text-[13px] text-slate-500 mt-1.5 font-medium">{{ $appName }}</p>
        </div>
    </div>

    {{-- Body --}}
    <div class="p-8 pt-6">
        @if(!$merchantSlug)
          <div class="mb-6 p-4 rounded-[24px] bg-rose-50 border border-rose-100 text-rose-600 text-[12px] font-bold text-center shadow-sm">
            Merchant tidak valid atau tidak ditemukan.
          </div>
        @else
            @if(session('error'))
                <div class="mb-6 p-4 rounded-[24px] bg-rose-50 border border-rose-100 text-rose-600 text-[12px] font-bold shadow-sm flex items-start gap-3 animate-pulse">
                    <x-heroicon-s-exclamation-circle class="w-5 h-5 shrink-0 mt-0.5" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 rounded-[24px] bg-rose-50 border border-rose-100 text-rose-600 text-[12px] font-bold shadow-sm">
                    <div class="flex items-center gap-2 mb-1.5">
                        <x-heroicon-s-exclamation-triangle class="w-4 h-4 shrink-0" />
                        <span>Periksa input:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-0.5 opacity-90 font-medium">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="/{{ $merchantSlug }}/login" autocomplete="on" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 ml-1">Email</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <x-heroicon-s-envelope class="w-5 h-5 text-slate-300 group-focus-within:text-[var(--theme)] transition-colors" />
                        </div>
                        <input name="email" type="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                            class="w-full pl-11 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-[24px] text-slate-800 text-[14px] font-bold focus:bg-white focus:border-[var(--theme)] focus:ring-0 transition-all placeholder:text-slate-300 outline-none shadow-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 ml-1">Password</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <x-heroicon-s-lock-closed class="w-5 h-5 text-slate-300 group-focus-within:text-[var(--theme)] transition-colors" />
                        </div>
                        <input name="password" id="passwordInput" type="password" required placeholder="••••••••"
                            class="w-full pl-11 pr-12 py-4 bg-slate-50 border border-slate-200 rounded-[24px] text-slate-800 text-[14px] font-bold focus:bg-white focus:border-[var(--theme)] focus:ring-0 transition-all placeholder:text-slate-300 outline-none shadow-sm">
                        
                        {{-- Toggle Password Button --}}
                        <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-[var(--theme)] transition-colors focus:outline-none">
                            <x-heroicon-s-eye id="iconEye" class="w-5 h-5" />
                            <x-heroicon-s-eye-slash id="iconEyeSlash" class="w-5 h-5 hidden" />
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-4 rounded-[24px] bg-[var(--theme)] text-white font-black text-[14px] shadow-xl shadow-indigo-500/20 active:scale-[0.98] transition-all hover:shadow-indigo-500/40 hover:-translate-y-0.5 flex items-center justify-center gap-2 mt-8">
                    <span>Masuk Aplikasi</span>
                    <x-heroicon-s-arrow-right-on-rectangle class="w-4 h-4" />
                </button>
                
                <div class="text-center px-2">
                    <p class="text-[11px] text-slate-400 font-medium leading-relaxed">
                        Akses login terbatas hanya untuk member yang telah diundang.
                    </p>
                </div>
            </form>
        @endif
    </div>
  </div>

  <script>
    function togglePasswordVisibility() {
        const input = document.getElementById('passwordInput');
        const iconEye = document.getElementById('iconEye');
        const iconSlash = document.getElementById('iconEyeSlash');
        
        if (input.type === 'password') {
            input.type = 'text';
            iconEye.classList.add('hidden');
            iconSlash.classList.remove('hidden');
        } else {
            input.type = 'password';
            iconEye.classList.remove('hidden');
            iconSlash.classList.add('hidden');
        }
    }
  </script>

</body>
</html>