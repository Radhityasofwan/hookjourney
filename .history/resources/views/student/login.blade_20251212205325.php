<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - {{ $merchant->name }}</title>
  <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest">
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-white rounded-2xl shadow p-6 space-y-4">
    <h1 class="text-xl font-semibold">Login</h1>
    <p class="text-sm text-gray-600">{{ $merchant->name }}</p>

    <form method="POST" action="/{{ $merchant->slug }}/login" class="space-y-3">
      @csrf
      <div>
        <label class="text-sm font-medium">Email</label>
        <input name="email" type="email" class="mt-1 w-full rounded-xl border-gray-300" required>
        @error('email')<div class="text-sm text-red-600 mt-1">{{ $message }}</div>@enderror
      </div>
      <div>
        <label class="text-sm font-medium">Password</label>
        <input name="password" type="password" class="mt-1 w-full rounded-xl border-gray-300" required>
      </div>
      <button class="w-full rounded-xl bg-gray-900 text-white py-2.5 font-medium">Masuk</button>
    </form>
  </div>
</body>
</html>
