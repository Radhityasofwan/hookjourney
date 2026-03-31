<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  @php
    $title = ($page->settings['seo_title'] ?? null) ?: (($branding->app_name ?? null) ?: $merchant->name);
    $desc  = $page->settings['seo_description'] ?? 'Kelas online, rapi dan bertahap.';
    $theme = $branding->theme_color ?? '#111827';

    // NEW 5E: default payment url dari settings (optional)
    $paymentDefaultUrl = $page->settings['payment_default_url'] ?? null;
    $paymentCtaLabel   = $page->settings['payment_contact_label'] ?? 'Hubungi Admin';
    $paymentNote       = $page->settings['payment_note'] ?? null;
  @endphp

  <title>{{ $title }}</title>
  <meta name="description" content="{{ $desc }}">
  <meta name="theme-color" content="{{ $theme }}">

  <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest?v={{ optional($branding)->updated_version ?? 1 }}">
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900">
  <div class="min-h-screen">
    <header class="sticky top-0 z-10 bg-white/80 backdrop-blur border-b">
      <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="font-semibold">{{ $branding->app_name ?? $merchant->name }}</div>
        <a href="/{{ $merchant->slug }}/login" class="text-sm font-medium text-gray-700">Login</a>
      </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-8 space-y-10">
      @foreach($blocks as $block)
        @php $t = $block->block_type ?? $block->type; @endphp

        @if($t === 'hero')
          <section class="bg-white border rounded-2xl p-6 md:p-10">
            <h1 class="text-2xl md:text-4xl font-bold tracking-tight">
              {{ $block->heading }}
            </h1>

            @if(!empty($block->body))
              <p class="mt-3 text-gray-600 text-base md:text-lg">
                {{ $block->body }}
              </p>
            @endif

            <div class="mt-6">
              <a
                href="{{ $block->cta_url ?? '/'.$merchant->slug.'/login' }}"
                class="inline-flex items-center justify-center rounded-xl px-5 py-3 text-white font-semibold"
                style="background: {{ $theme }};"
              >
                {{ $block->cta_label ?? 'Mulai' }}
              </a>
            </div>
          </section>
        @endif

        @if($t === 'features')
          @php $items = $block->data['items'] ?? []; @endphp
          <section class="bg-white border rounded-2xl p-6 md:p-10">
            <h2 class="text-xl md:text-2xl font-bold">
              {{ $block->heading ?? 'Fitur' }}
            </h2>

            @if(!empty($block->body))
              <p class="mt-2 text-gray-600">{{ $block->body }}</p>
            @endif

            <div class="mt-6 grid gap-4 md:grid-cols-2">
              @foreach($items as $it)
                <div class="rounded-xl border p-4">
                  <div class="font-semibold">{{ $it['title'] ?? '' }}</div>
                  <div class="text-sm text-gray-600 mt-1">{{ $it['desc'] ?? '' }}</div>
                </div>
              @endforeach
            </div>
          </section>
        @endif

        @if($t === 'pricing')
          @php $plans = $block->data['plans'] ?? []; @endphp
          <section class="bg-white border rounded-2xl p-6 md:p-10">
            <h2 class="text-xl md:text-2xl font-bold">
              {{ $block->heading ?? 'Paket & Harga' }}
            </h2>

            @if(!empty($block->body))
              <p class="mt-2 text-gray-600">{{ $block->body }}</p>
            @endif

            <div class="mt-6 grid gap-4 md:grid-cols-3">
              @foreach($plans as $p)
                @php
                  $hl = (bool)($p['highlight'] ?? false);

                  // 5E: Payment URL priority:
                  // 1) plan.payment_url
                  // 2) page.settings.payment_default_url
                  // 3) plan.cta_url
                  // 4) login
                  $href = ($p['payment_url'] ?? null)
                    ?: ($paymentDefaultUrl ?: null)
                    ?: ($p['cta_url'] ?? null)
                    ?: ('/'.$merchant->slug.'/login');

                  $cta = ($p['payment_url'] ?? null) || $paymentDefaultUrl
                    ? ($p['cta_label'] ?? $paymentCtaLabel)
                    : ($p['cta_label'] ?? 'Ambil');
                @endphp

                <div
                  class="rounded-2xl border p-5 {{ $hl ? 'ring-2 ring-offset-2' : '' }}"
                  style="{{ $hl ? 'border-color:'.$theme.'; --tw-ring-color: '.$theme.';' : '' }}"
                >
                  <div class="font-semibold text-lg">{{ $p['name'] ?? 'Paket' }}</div>
                  <div class="mt-1 text-2xl font-bold">{{ $p['price'] ?? '' }}</div>

                  @if(!empty($p['note']))
                    <div class="text-sm text-gray-600 mt-1">{{ $p['note'] }}</div>
                  @endif

                  @if(!empty($p['benefits']))
                    <ul class="mt-4 space-y-2 text-sm text-gray-700">
                      @foreach($p['benefits'] as $b)
                        <li>✅ {{ $b }}</li>
                      @endforeach
                    </ul>
                  @endif

                  <a
                    href="{{ $href }}"
                    class="mt-5 inline-flex w-full items-center justify-center rounded-xl px-4 py-2.5 font-semibold text-white"
                    style="background: {{ $theme }};"
                    @if(str_starts_with($href, 'http')) target="_blank" rel="noopener noreferrer" @endif
                  >
                    {{ $cta }}
                  </a>

                  @if(($p['payment_url'] ?? null) || $paymentDefaultUrl)
                    @if(!empty($paymentNote))
                      <div class="mt-3 text-xs text-gray-500">
                        {{ $paymentNote }}
                      </div>
                    @endif
                  @endif
                </div>
              @endforeach
            </div>
          </section>
        @endif

        @if($t === 'faq')
          @php $items = $block->data['items'] ?? []; @endphp
          <section class="bg-white border rounded-2xl p-6 md:p-10">
            <h2 class="text-xl md:text-2xl font-bold">
              {{ $block->heading ?? 'FAQ' }}
            </h2>

            <div class="mt-6 space-y-3">
              @foreach($items as $it)
                <details class="rounded-xl border p-4">
                  <summary class="font-semibold cursor-pointer">{{ $it['q'] ?? '' }}</summary>
                  <div class="mt-2 text-sm text-gray-600">{{ $it['a'] ?? '' }}</div>
                </details>
              @endforeach
            </div>
          </section>
        @endif

        @if($t === 'cta')
          <section class="bg-white border rounded-2xl p-6 md:p-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
              <h2 class="text-xl md:text-2xl font-bold">
                {{ $block->heading ?? 'Mulai' }}
              </h2>

              @if(!empty($block->body))
                <p class="mt-2 text-gray-600">{{ $block->body }}</p>
              @endif
            </div>

            <a
              href="{{ $block->cta_url ?? '/'.$merchant->slug.'/login' }}"
              class="inline-flex items-center justify-center rounded-xl px-5 py-3 text-white font-semibold"
              style="background: {{ $theme }};"
            >
              {{ $block->cta_label ?? 'Masuk' }}
            </a>
          </section>
        @endif

        @if($t === 'rich')
          <section class="bg-white border rounded-2xl p-6 md:p-10 prose max-w-none">
            {!! $block->content_html !!}
          </section>
        @endif

      @endforeach

      {{-- Request Invite Section (invite-only) --}}
      <section class="pb-10">
        <div class="bg-white border rounded-2xl p-6 md:p-10">
          <h2 class="text-xl md:text-2xl font-bold">Minta Undangan</h2>
          <p class="mt-2 text-gray-600 text-sm">
            Karena kelas ini invite-only, masukkan email untuk minta akses. Merchant akan approve & mengirim link undangan.
          </p>

          @if(session('invite_requested'))
            <div class="mt-4 rounded-xl border p-4 text-sm text-green-700 bg-green-50">
              Permintaan terkirim ✅ Silakan tunggu undangan dari merchant.
            </div>
          @endif

          <form method="POST" action="/{{ $merchant->slug }}/request-invite" class="mt-4 flex flex-col md:flex-row gap-3">
            @csrf
            <input
              type="email"
              name="email"
              required
              placeholder="email kamu"
              class="w-full md:flex-1 rounded-xl border px-4 py-3"
            />
            <button
              type="submit"
              class="rounded-xl px-5 py-3 text-white font-semibold"
              style="background: {{ $theme }};"
            >
              Kirim
            </button>
          </form>

          @error('email')
            <div class="mt-2 text-sm text-red-600">{{ $message }}</div>
          @enderror
        </div>
      </section>
    </main>

    <footer class="py-10 text-center text-xs text-gray-500">
      © {{ date('Y') }} {{ $branding->app_name ?? $merchant->name }}
    </footer>
  </div>
</body>
</html>
