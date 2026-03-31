<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #111;">
    <h2>Undangan Akses Kelas</h2>

    <p>
        Halo, <b>{{ $invite->email }}</b>
    </p>

    <p>
        Admin telah menyetujui permintaan invite untuk merchant: <b>{{ $merchant->slug }}</b>.
    </p>

    <p>
        Silakan buka link berikut untuk melanjutkan:
    </p>

    <p>
        <a href="{{ $inviteUrl }}" target="_blank" rel="noopener noreferrer">
            {{ $inviteUrl }}
        </a>
    </p>

    <p style="font-size: 12px; color: #666;">
        Link ini berlaku sampai: {{ optional($invite->expires_at)->format('d M Y H:i') }} (UTC).
    </p>
</body>
</html>
