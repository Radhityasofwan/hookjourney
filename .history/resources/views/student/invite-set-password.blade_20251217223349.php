<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  @php
    $branding = $merchant->branding ?? null;
    $appName = $branding?->app_name ?: ($merchant->name ?? 'Ecourse');
    $theme = $branding?->theme_color ?: '#4f46e5'; // Default indigo
    $ver = (int)($branding?->updated_version ?: 1);
    $logoUrl = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;
  @endphp

  <title>Aktivasi Akun — {{ $appName }}</title>
  
  {{-- Meta PWA --}}
  <meta name="theme-color" content="#ffffff">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest?v={{ $ver }}">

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

  {{-- Background Decoration (Konsisten dengan Layout) --}}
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
            
            <h1 class="text-[22px] font-black text-slate-900 leading-tight tracking-tight">Aktivasi Akun</h1>
            <p class="text-[13px] text-slate-500 mt-1.5 font-medium">{{ $appName }}</p>
        </div>
    </div>

    {{-- Body --}}
    <div class="p-8 pt-6">
        {{-- Email Badge --}}
        <div class="flex items-center justify-center gap-3 mb-8 p-3 rounded-[20px] bg-slate-50 border border-slate-100 shadow-inner">
            <div class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center shrink-0 text-[var(--theme)] border border-slate-100">
                <x-heroicon-s-envelope class="w-4 h-4" />
            </div>
            <div class="text-[12px] text-slate-600 font-bold truncate max-w-[200px]">
                {{ $email }}
            </div>
        </div>

        @if ($errors->any())
          <div class="mb-6 p-4 rounded-[24px] bg-rose-50 border border-rose-100 text-rose-600 text-[12px] font-bold shadow-sm animate-pulse">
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

        <form method="POST" action="/{{ $merchant->slug }}/invite/{{ $token }}" class="space-y-5">
          @csrf

          <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 ml-1">Password Baru</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <x-heroicon-s-lock-closed class="w-5 h-5 text-slate-300 group-focus-within:text-[var(--theme)] transition-colors" />
                </div>
                <input type="password" name="password" required placeholder="Minimal 8 karakter"
                    class="w-full pl-11 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-[24px] text-slate-800 text-[14px] font-bold focus:bg-white focus:border-[var(--theme)] focus:ring-0 transition-all placeholder:text-slate-300 outline-none shadow-sm">
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2 ml-1">Ulangi Password</label>
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <x-heroicon-s-arrow-path class="w-5 h-5 text-slate-300 group-focus-within:text-[var(--theme)] transition-colors" />
                </div>
                <input type="password" name="password_confirmation" required placeholder="Ketik ulang password"
                    class="w-full pl-11 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-[24px] text-slate-800 text-[14px] font-bold focus:bg-white focus:border-[var(--theme)] focus:ring-0 transition-all placeholder:text-slate-300 outline-none shadow-sm">
            </div>
          </div>

          <button type="submit" class="w-full py-4 rounded-[24px] bg-[var(--theme)] text-white font-black text-[14px] shadow-xl shadow-indigo-500/20 active:scale-[0.98] transition-all hover:shadow-indigo-500/40 hover:-translate-y-0.5 flex items-center justify-center gap-2 mt-6">
              <span>Aktifkan & Masuk</span>
              <x-heroicon-s-arrow-right class="w-4 h-4" />
          </button>
          
          <p class="text-center text-[11px] text-slate-400 font-medium leading-relaxed px-4">
            Setelah aktivasi, kamu akan langsung diarahkan ke halaman utama aplikasi.
          </p>
        </form>
    </div>
  </div>

</body>
</html>