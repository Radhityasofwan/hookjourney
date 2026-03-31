<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  @php
    $branding = $merchant->branding ?? null;
    $appName = $branding?->app_name ?: ($merchant->name ?? 'Student App');
    $theme = $branding?->theme_color ?: '#111827';
    $bg = $branding?->background_color ?: '#ffffff';
    $ver = (int)($branding?->updated_version ?: 1);
    $slug = $merchant->slug ?? null;
  @endphp

  <title>{{ $appName }}</title>

  @if(!empty($slug))
    <link rel="manifest" href="/{{ $slug }}/manifest.webmanifest?v={{ $ver }}">
  @endif

  <meta name="theme-color" content="{{ $theme }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  @vite(['resources/css/app.css','resources/js/app.js'])
  @stack('head')

  <script>
    window.__STUDENT_APP__ = {
      merchantSlug: @json($slug),
      csrfToken: @json(csrf_token()),
    };

    // helper minimal untuk fetch JSON (biar CSRF konsisten)
    window.fetchJson = async (url, opts = {}) => {
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      const headers = Object.assign({
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token || '',
      }, (opts.headers || {}));

      const res = await fetch(url, Object.assign({}, opts, { headers }));
      const text = await res.text();

      let json = null;
      try { json = text ? JSON.parse(text) : null; } catch (e) {}

      if (!res.ok) {
        const message = (json && (json.message || json.error)) ? (json.message || json.error) : `HTTP ${res.status}`;
        const err = new Error(message);
        err.status = res.status;
        err.payload = json;
        throw err;
      }

      return json;
    };
  </script>
</head>

<body class="bg-gray-50 min-h-screen" style="background-color: {{ $bg }};">
  <div class="max-w-md mx-auto min-h-screen bg-white flex flex-col">

    <header class="px-4 py-3 border-b flex items-center justify-between gap-3">
      <div class="flex items-center gap-2 min-w-0">
        @if(!empty($branding?->logo_path))
          <img
            src="/storage/{{ $branding->logo_path }}?v={{ $ver }}"
            alt="Logo"
            class="w-8 h-8 rounded-xl object-cover border"
          />
        @endif

        <div class="font-semibold truncate">
          {{ $appName }}
        </div>
      </div>

      @if(!empty($slug))
        <a class="text-sm text-gray-600 hover:text-gray-900"
           href="/{{ $slug }}/logout"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
          Keluar
        </a>

        <form id="logout-form" method="POST" action="/{{ $slug }}/logout" class="hidden">
          @csrf
        </form>
      @endif
    </header>

    <main class="p-4 flex-1 pb-24">
      @if(session('locked'))
        <div class="mb-3 rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">
          {{ session('locked') }}
        </div>
      @endif

      @if(session('status'))
        <div class="mb-3 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-900">
          {{ session('status') }}
        </div>
      @endif

      @if ($errors->any())
        <div class="mb-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-900">
          <div class="font-medium mb-1">Ada yang perlu diperbaiki:</div>
          <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @yield('content')
    </main>

    <nav class="sticky bottom-0 border-t bg-white px-4 py-3 flex justify-around text-sm">
      @if(!empty($slug))
        <a href="/{{ $slug }}/app" class="font-medium">Home</a>
        <a href="/{{ $slug }}/app" class="text-gray-600">Kelas</a>
        <a href="/{{ $slug }}/app" class="text-gray-600">Profil</a>
      @else
        <span class="text-gray-400">Home</span>
        <span class="text-gray-400">Kelas</span>
        <span class="text-gray-400">Profil</span>
      @endif
    </nav>
  </div>

  {{-- Chatbot floating --}}
  @if(($merchant ?? null) && method_exists($merchant, 'featureEnabled') && $merchant->featureEnabled('chatbot'))
    <button id="chatbotBtn"
      class="fixed bottom-20 right-5 w-14 h-14 rounded-full bg-gray-900 text-white shadow-lg">
      💬
    </button>

    <div id="chatbotPanel"
      class="hidden fixed bottom-36 right-5 w-[320px] max-w-[90vw] bg-white border rounded-2xl shadow-xl overflow-hidden">
      <div class="px-4 py-3 bg-gray-900 text-white font-medium">Chat</div>
      <div class="p-3 text-sm text-gray-600">
        Chatbot akan kita sambungkan ke KB merchant (step berikutnya).
      </div>
    </div>

    <script>
      const btn = document.getElementById('chatbotBtn');
      const panel = document.getElementById('chatbotPanel');
      btn?.addEventListener('click', () => panel.classList.toggle('hidden'));
    </script>
  @endif

  @stack('scripts')
</body>
</html>
