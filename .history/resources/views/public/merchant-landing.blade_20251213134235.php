<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  @php
    // Pastikan $merchant, $page tersedia dari controller.
    // $branding boleh null.
    $branding = $branding ?? null;

    $title = ($page->settings['seo_title'] ?? null) ?: (($branding->app_name ?? null) ?: ($merchant->name ?? 'Landing'));
    $desc  = $page->settings['seo_description'] ?? 'Kelas online, rapi dan bertahap.';

    // ✅ FIX: define theme dengan fallback aman
    $theme = $branding->theme_color ?? '#111827';
  @endphp

  <title>{{ $title }}</title>
  <meta name="description" content="{{ $desc }}">
  <meta name="theme-color" content="{{ $theme }}">

  <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest?v={{ optional($branding)->updated_version ?? 1 }}">
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900">
  {{-- ... sisa file kamu tetap ... --}}

  {{-- Button kirim --}}
  <button
    type="submit"
    class="rounded-xl px-5 py-3 text-white font-semibold"
    style="background: {{ $theme }};"
  >
    Kirim
  </button>

  {{-- ... --}}
</body>
</html>
