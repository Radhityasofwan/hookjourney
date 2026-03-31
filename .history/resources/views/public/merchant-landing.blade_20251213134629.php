<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  @php
    /** @var \App\Models\Merchant $merchant */
    /** @var \App\Models\LandingPage $page */
    /** @var \Illuminate\Support\Collection|\App\Models\LandingBlock[] $blocks */

    $branding = $branding ?? null;

    $title = ($page->settings['seo_title'] ?? null)
      ?: (($branding->app_name ?? null) ?: ($merchant->name ?? 'Landing'));

    $desc  = $page->settings['seo_description'] ?? 'Kelas online, rapi dan bertahap.';

    // ✅ Always defined (fix error)
    $theme = $branding->theme_color ?? '#111827';

    // Payment settings (NEXT 5E UI)
    $payUrl   = $page->settings['payment_default_url'] ?? null;
    $payLabel = $page->settings['payment_contact_label'] ?? 'Chat Admin';
    $payNote  = $page->settings['payment_note'] ?? null;
  @endphp

  <title>{{ $title }}</title>
  <meta name="description" content="{{ $desc }}">
  <meta name="theme-color" content="{{ $theme }}">

  <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest?v={{ optional($branding)->updated_version ?? 1 }}">
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>

<body class="bg-gray-50 text-gray-900">
  <div class="min-h-screen">

    {{-- HEADER --}}
    <header class="sticky top-0 z-10 bg-white/80 backdrop-blur border-b">
      <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
        <div class="font-semibold truncate">
          {{ $branding->app_name ?? $merchant->name }}
        </div>

        <div class="flex items-center gap-2">
          @if(!empty($payUrl))
            <a
              href="{{ $payUrl }}"
              class="text-sm font-semibold rounded-xl px-3 py-2 border"
              style="border-color: {{ $theme }}; color: {{ $theme }};"
              target="_blank" rel="noopener"
            >
              {{ $payLabel }}
            </a>
          @endif

          <a href="/{{ $merchant->slug }}/login" class="text-sm font-medium text-gray-700">
            Login
          </a>
        </div>
      </div>
    </header>

    {{-- CONTENT --}}
    <main class="max-w-5xl mx-auto px-4 py-8 space-y-10">

      @foreach($blocks as $block)
        @php $t = $block->block_type ?? ($block->type ?? null); @endphp

        {{-- HERO --}}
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

            <div class="mt-6 flex flex-col sm:flex-row gap-3">
              <a
                href="{{ $block->cta_url ?? '/'.$merchant->slug.'/login' }}"
                class="inline-flex items-center justify-center rounded-xl px-5 py-3 text-white font-semibold"
                style="background: {{ $theme }};"
              >
                {{ $block->cta_label ?? 'Mulai' }}
              </a>

              @if(!empty($payUrl))
                <a
                  href="{{ $payUrl }}"
                  class="inline-flex items-center justify-center rounded-xl px-5 py-3 font-semibold border"
                  style="border-color: {{ $theme }}; color: {{ $theme }};"
                  target="_blank" rel="noopener"
                >
                  {{ $payLabel }}
                </a>
              @endif
            </div>

            @if(!empty($payNote))
              <p class="mt-3 text-sm text-gray-500">{{ $payNote }}</p>
            @endif
          </section>
        @endif

        {{-- FEATURES --}}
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

        {{-- PRICING --}}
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
                @php $hl = (bool)($p['highlight'] ?? false); @endphp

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

                  @php
                    $ctaUrl = $p['cta_url'] ?? null;
                    if (empty($ctaUrl) && !empty($payUrl)) $ctaUrl = $payUrl; // prefer payment link
                    if (empty($ctaUrl)) $ctaUrl = '/'.$merchant->slug.'/login';
                  @endphp

                  <a
                    href="{{ $ctaUrl }}"
                    class="mt-5 inline-flex w-full items-center justify-center rounded-xl px-4 py-2.5 font-semibold text-white"
                    style="background: {{ $theme }};"
                    @if(str_starts_with($ctaUrl, 'http')) target="_blank" rel="noopener" @endif
                  >
                    {{ $p['cta_label'] ?? 'Ambil' }}
                  </a>

                  @if(!empty($payNote))
                    <div class="mt-3 text-xs text-gray-500">{{ $payNote }}</div>
                  @endif
                </div>
              @endforeach
            </div>
          </section>
        @endif

        {{-- FAQ --}}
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

        {{-- CTA --}}
        @if($t === 'cta')
          <section class="bg-white border rounded-2xl p-6 md:p-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
              <h2 class="text-xl md:text-2xl font-bold">
                {{ $block->heading ?? 'Mulai' }}
              </h2>

              @if(!empty($block->body))
                <p class="mt-2 text-gray-600">{{ $block->body }}</p>
              @endif

              @if(!empty($payNote))
                <p class="mt-2 text-sm text-gray-500">{{ $payNote }}</p>
              @endif
            </div>

            <div class="flex gap-2">
              <a
                href="{{ $block->cta_url ?? '/'.$merchant->slug.'/login' }}"
                class="inline-flex items-center justify-center rounded-xl px-5 py-3 text-white font-semibold"
                style="background: {{ $theme }};"
              >
                {{ $block->cta_label ?? 'Masuk' }}
              </a>

              @if(!empty($payUrl))
                <a
                  href="{{ $payUrl }}"
                  class="inline-flex items-center justify-center rounded-xl px-5 py-3 font-semibold border"
                  style="border-color: {{ $theme }}; color: {{ $theme }};"
                  target="_blank" rel="noopener"
                >
                  {{ $payLabel }}
                </a>
              @endif
            </div>
          </section>
        @endif

        {{-- RICH --}}
        @if($t === 'rich')
          <section class="bg-white border rounded-2xl p-6 md:p-10 prose max-w-none">
            {!! $block->content_html !!}
          </section>
        @endif

      @endforeach

      {{-- REQUEST INVITE (Merchant Approval) --}}
      <section class="bg-white border rounded-2xl p-6 md:p-10">
        <h2 class="text-xl md:text-2xl font-bold">Minta Undangan</h2>
        <p class="mt-2 text-gray-600 text-sm">
          Karena kelas ini invite-only, masukkan email untuk minta akses. Merchant akan approve & mengirim link undangan.
        </p>

        @if(session('invite_requested'))
          <div class="mt-4 rounded-xl border p-4 text-sm text-green-700 bg-green-50">
            Permintaan terkirim ✅ Silakan tunggu undangan dari merchant.
          </div>
        @endif

        <form
          method="POST"
          action="{{ route('public.request-invite', ['merchant' => $merchant->slug]) }}"
          class="mt-4 flex flex-col md:flex-row gap-3"
        >
          @csrf

          <input
            type="email"
            name="email"
            value="{{ old('email') }}"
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
      </section>

    </main>

    <footer class="py-10 text-center text-xs text-gray-500">
      © {{ date('Y') }} {{ $branding->app_name ?? $merchant->name }}
    </footer>
  </div>
</body>
</html>
