<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  @php
    use App\Models\Merchant as MerchantModel;

    // $merchant idealnya sudah Merchant model dari binding/middleware.
    $merchantModel = null;

    if (isset($merchant) && $merchant instanceof MerchantModel) {
      $merchantModel = $merchant;
    } else {
      $routeMerchant = request()->route('merchant');

      if ($routeMerchant instanceof MerchantModel) {
        $merchantModel = $routeMerchant;
      } elseif (is_string($routeMerchant) && $routeMerchant !== '') {
        $merchantModel = MerchantModel::query()->where('slug', $routeMerchant)->first();
      } elseif (isset($merchant) && is_string($merchant) && $merchant !== '') {
        $merchantModel = MerchantModel::query()->where('slug', $merchant)->first();
      }
    }

    $merchantName = $merchantModel?->name ?? 'Ecourse';
    $merchantSlug = $merchantModel?->slug ?? null;
  @endphp

  <title>Login - {{ $merchantName }}</title>

  @if($merchantSlug)
    <link rel="manifest" href="/{{ $merchantSlug }}/manifest.webmanifest">
  @endif

  @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-white rounded-2xl shadow p-6 space-y-4">
    <h1 class="text-xl font-semibold">Login</h1>
    <p class="text-sm text-gray-600">{{ $merchantName }}</p>

    @if(!$merchantSlug)
      <div class="text-sm text-red-600">
        Merchant tidak valid / tidak ditemukan.
      </div>
    @else
      <form method="POST" action="/{{ $merchantSlug }}/login" class="space-y-3">
        @csrf

        <div>
          <label class="text-sm font-medium">Email</label>
          <input name="email" type="email" value="{{ old('email') }}" class="mt-1 w-full rounded-xl border-gray-300" required>
          @error('email')<div class="text-sm text-red-600 mt-1">{{ $message }}</div>@enderror
        </div>

        <div>
          <label class="text-sm font-medium">Password</label>
          <input name="password" type="password" class="mt-1 w-full rounded-xl border-gray-300" required>
          @error('password')<div class="text-sm text-red-600 mt-1">{{ $message }}</div>@enderror
        </div>

        <button class="w-full rounded-xl bg-gray-900 text-white py-2.5 font-medium">Masuk</button>
      </form>
    @endif
  </div>
</body>
</html>
