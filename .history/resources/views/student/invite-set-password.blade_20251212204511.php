
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Aktivasi Akun</title>
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-white rounded-2xl shadow p-6 space-y-4">
    <h1 class="text-xl font-semibold">Aktivasi Akun</h1>
    <p class="text-sm text-gray-600">Email: <span class="font-medium">{{ $email }}</span></p>

    <form method="POST" action="/{{ $merchant->slug }}/invite/{{ $token }}" class="space-y-3">
      @csrf
      <div>
        <label class="text-sm font-medium">Password</label>
        <input type="password" name="password" class="mt-1 w-full rounded-xl border-gray-300" required>
        @error('password')<div class="text-sm text-red-600 mt-1">{{ $message }}</div>@enderror
      </div>
      <div>
        <label class="text-sm font-medium">Ulangi Password</label>
        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-xl border-gray-300" required>
      </div>
      <button class="w-full rounded-xl bg-gray-900 text-white py-2.5 font-medium">Aktifkan & Masuk</button>
    </form>
  </div>
</body>
</html>
