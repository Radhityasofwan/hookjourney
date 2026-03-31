<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $page->seo_title ?: ($page->title ?: $merchant->name) }}</title>
  <meta name="description" content="{{ $page->seo_description ?: '' }}">
  <meta name="theme-color" content="{{ $branding->theme_color ?? '#111827' }}">

  @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900">
  <header class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <div class="flex items-center gap-3">
        @if(!empty($branding?->logo_path))
          <img src="{{ \Illuminate\Support\Facades\Storage::url($branding->logo_path) }}" class="h-9 w-9 rounded-xl object-cover" alt="Logo">
        @else
          <div class="h-9 w-9 rounded-xl bg-gray-900"></div>
        @endif
        <div class="font-semibold">{{ $merchant->name }}</div>
      </div>
      <a href="/{{ $merchant->slug }}/login" class="text-sm font-medium text-gray-700 hover:text-gray-900">
        Masuk
      </a>
    </div>
  </header>

  <main>
    @foreach($blocks as $block)
      @php $d = $block->data ?? []; @endphp

      {{-- HERO --}}
      @if($block->block_type === 'hero')
        <section class="bg-white">
          <div class="max-w-6xl mx-auto px-4 py-14">
            <div class="grid lg:grid-cols-2 gap-10 items-center">
              <div>
                <h1 class="text-3xl lg:text-5xl font-bold tracking-tight">
                  {{ $d['headline'] ?? ($page->title ?? 'Kelas Online') }}
                </h1>
                <p class="mt-4 text-gray-600 text-base lg:text-lg">
                  {{ $d['subheadline'] ?? 'Belajar terstruktur, progress tercatat, akses mobile seperti aplikasi.' }}
                </p>
                <div class="mt-6 flex gap-3">
                  <a href="{{ $d['cta_url'] ?? ('/'.$merchant->slug.'/login') }}"
                     class="inline-flex items-center justify-center rounded-2xl px-5 py-3 bg-gray-900 text-white text-sm font-medium">
                    {{ $d['cta_label'] ?? 'Mulai Belajar' }}
                  </a>
                  @if(!empty($d['secondary_label']) && !empty($d['secondary_url']))
                    <a href="{{ $d['secondary_url'] }}"
                       class="inline-flex items-center justify-center rounded-2xl px-5 py-3 border bg-white text-sm font-medium">
                      {{ $d['secondary_label'] }}
                    </a>
                  @endif
                </div>
                @if(!empty($d['note']))
                  <div class="mt-3 text-xs text-gray-500">{{ $d['note'] }}</div>
                @endif
              </div>
              <div class="rounded-3xl border bg-gradient-to-b from-gray-50 to-white p-6">
                <div class="rounded-2xl border bg-white p-4">
                  <div class="text-sm font-semibold">Preview App</div>
                  <div class="mt-2 text-xs text-gray-500">Tampilan mobile-first untuk student.</div>
                  <div class="mt-4 h-44 rounded-xl bg-gray-100"></div>
                </div>
              </div>
            </div>
          </div>
        </section>
      @endif

      {{-- FEATURES --}}
      @if($block->block_type === 'features')
        <section class="py-14">
          <div class="max-w-6xl mx-auto px-4">
            <h2 class="text-2xl font-bold">{{ $d['title'] ?? 'Fitur Utama' }}</h2>
            <p class="mt-2 text-gray-600">{{ $d['subtitle'] ?? 'Semua yang dibutuhkan untuk kelas online yang rapi.' }}</p>
            <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
              @foreach(($d['items'] ?? []) as $it)
                <div class="rounded-3xl border bg-white p-5">
                  <div class="font-semibold">{{ $it['title'] ?? 'Feature' }}</div>
                  <div class="mt-2 text-sm text-gray-600">{{ $it['desc'] ?? '' }}</div>
                </div>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      {{-- PRICING --}}
      @if($block->block_type === 'pricing')
        <section class="py-14 bg-white border-y">
          <div class="max-w-6xl mx-auto px-4">
            <h2 class="text-2xl font-bold">{{ $d['title'] ?? 'Paket & Harga' }}</h2>
            <p class="mt-2 text-gray-600">{{ $d['subtitle'] ?? 'Pilih paket sesuai kebutuhan.' }}</p>
            <div class="mt-8 grid lg:grid-cols-3 gap-4">
              @foreach(($d['plans'] ?? []) as $p)
                <div class="rounded-3xl border p-6 {{ !empty($p['highlight']) ? 'border-gray-900' : 'bg-gray-50' }}">
                  <div class="font-semibold">{{ $p['name'] ?? 'Paket' }}</div>
                  <div class="mt-2 text-3xl font-bold">{{ $p['price'] ?? '' }}</div>
                  <div class="mt-1 text-sm text-gray-600">{{ $p['period'] ?? '' }}</div>
                  <ul class="mt-4 space-y-2 text-sm text-gray-700">
                    @foreach(($p['features'] ?? []) as $f)
                      <li>• {{ $f }}</li>
                    @endforeach
                  </ul>
                  <a href="{{ $p['cta_url'] ?? ('/'.$merchant->slug.'/login') }}"
                     class="mt-6 inline-flex w-full items-center justify-center rounded-2xl px-4 py-3 bg-gray-900 text-white text-sm font-medium">
                    {{ $p['cta_label'] ?? 'Daftar' }}
                  </a>
                </div>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      {{-- FAQ --}}
      @if($block->block_type === 'faq')
        <section class="py-14">
          <div class="max-w-6xl mx-auto px-4">
            <h2 class="text-2xl font-bold">{{ $d['title'] ?? 'FAQ' }}</h2>
            <div class="mt-6 space-y-3">
              @foreach(($d['items'] ?? []) as $it)
                <details class="rounded-2xl border bg-white p-4">
                  <summary class="font-medium cursor-pointer">{{ $it['q'] ?? 'Pertanyaan' }}</summary>
                  <div class="mt-2 text-sm text-gray-600">{{ $it['a'] ?? '' }}</div>
                </details>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      {{-- CTA --}}
      @if($block->block_type === 'cta')
        <section class="py-14">
          <div class="max-w-6xl mx-auto px-4">
            <div class="rounded-3xl bg-gray-900 text-white p-8 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
              <div>
                <div class="text-2xl font-bold">{{ $d['title'] ?? 'Siap mulai?' }}</div>
                <div class="mt-2 text-white/80">{{ $d['subtitle'] ?? 'Masuk untuk akses materi yang sudah diundang oleh admin kelas.' }}</div>
              </div>
              <a href="{{ $d['cta_url'] ?? ('/'.$merchant->slug.'/login') }}"
                 class="inline-flex items-center justify-center rounded-2xl px-5 py-3 bg-white text-gray-900 text-sm font-medium">
                {{ $d['cta_label'] ?? 'Masuk' }}
              </a>
            </div>
          </div>
        </section>
      @endif

      {{-- FOOTER --}}
      @if($block->block_type === 'footer')
        <footer class="py-10 border-t bg-white">
          <div class="max-w-6xl mx-auto px-4 text-sm text-gray-600">
            <div class="font-medium text-gray-900">{{ $merchant->name }}</div>
            <div class="mt-2">{{ $d['text'] ?? '© '.date('Y').' Semua hak dilindungi.' }}</div>
          </div>
        </footer>
      @endif

    @endforeach
  </main>
</body>
</html>
