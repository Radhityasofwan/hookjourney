<!doctype html>
<html>
<head><meta charset="utf-8"></head>
<body>
  <p>Halo,</p>
  <p>Kamu mendapat undangan untuk bergabung di <b>{{ $merchant->name }}</b>.</p>

  <p><b>Link Invite:</b><br>
    <a href="{{ $link }}">{{ $link }}</a>
  </p>

  <p>Link ini berlaku sampai: <b>{{ optional($invite->expires_at)->format('d M Y H:i') }}</b></p>

  <p>Terima kasih.</p>
</body>
</html>
