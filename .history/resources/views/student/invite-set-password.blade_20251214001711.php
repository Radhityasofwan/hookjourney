<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  @php
    $branding = $merchant->branding ?? null;
    $appName = $branding?->app_name ?: ($merchant->name ?? 'Ecourse');
    $theme = $branding?->theme_color ?: '#111827';
    $bg = $branding?->background_color ?: '#f9fafb';
    $ver = (int)($branding?->updated_version ?: 1);
    $logoUrl = !empty($branding?->logo_path) ? "/storage/{$branding->logo_path}?v={$ver}" : null;
  @endphp

  <title>Aktivasi Akun — {{ $appName }}</title>
  <meta name="theme-color" content="{{ $theme }}">
  <link rel="manifest" href="/{{ $merchant->slug }}/manifest.webmanifest?v={{ $ver }}">

  <style>
    :root{
      --theme: {{ $theme }};
      --bg: {{ $bg }};
      --card: #ffffff;
      --text: #111827;
      --muted:#6b7280;
      --border:#e5e7eb;
      --shadow: 0 18px 45px rgba(0,0,0,.12);
      --radius: 18px;
    }
    *{box-sizing:border-box}
    body{
      margin:0;
      min-height:100vh;
      font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
      background: radial-gradient(1200px 600px at 50% 0%, rgba(17,24,39,.08), transparent 60%), var(--bg);
      color:var(--text);
      display:flex; align-items:center; justify-content:center;
      padding:24px;
    }
    .wrap{width:100%; max-width:420px;}
    .card{
      background:var(--card);
      border:1px solid var(--border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      overflow:hidden;
    }
    .top{padding:22px; border-bottom:1px solid var(--border); display:flex; gap:12px; align-items:center;}
    .logo{width:44px;height:44px;border-radius:14px;border:1px solid var(--border);background:#f3f4f6;object-fit:cover}
    h1{margin:0;font-size:18px}
    p{margin:4px 0 0;font-size:13px;color:var(--muted)}
    .body{padding:18px 22px 22px}
    label{display:block;font-size:13px;font-weight:600;margin:12px 0 6px}
    input{
      width:100%; padding:12px 12px; border-radius:14px; border:1px solid var(--border);
      outline:none; font-size:14px;
    }
    input:focus{border-color: rgba(17,24,39,.35); box-shadow:0 0 0 4px rgba(17,24,39,.08)}
    .btn{
      width:100%; margin-top:14px; padding:12px 14px; border-radius:14px; border:0;
      background:var(--theme); color:#fff; font-weight:700; font-size:14px; cursor:pointer;
    }
    .alert{margin-top:10px; border-radius:14px; padding:10px 12px; font-size:13px; border:1px solid #fecaca; background:#fff1f2; color:#991b1b;}
    .hint{margin-top:10px; font-size:12px; color:var(--muted)}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="top">
        @if($logoUrl)
          <img class="logo" src="{{ $logoUrl }}" alt="Logo">
        @else
          <div class="logo" aria-hidden="true"></div>
        @endif
        <div>
          <h1>Aktivasi Akun</h1>
          <p>{{ $appName }}</p>
        </div>
      </div>

      <div class="body">
        <div class="hint">Email: <b>{{ $email }}</b></div>

        @if ($errors->any())
          <div class="alert">
            <div style="font-weight:700;margin-bottom:6px;">Periksa input:</div>
            <ul style="margin:0;padding-left:18px;">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="/{{ $merchant->slug }}/invite/{{ $token }}">
          @csrf

          <label>Password</label>
          <input type="password" name="password" required placeholder="Minimal 8 karakter">

          <label>Ulangi Password</label>
          <input type="password" name="password_confirmation" required placeholder="Ulangi password">

          <button class="btn" type="submit">Aktifkan & Masuk</button>
          <div class="hint">Setelah aktivasi, kamu langsung login ke aplikasi.</div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
