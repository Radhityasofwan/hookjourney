<!DOCTYPE html>
<html>
<head>
    <title>Sertifikat Kelulusan</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; text-align: center; color: #333; margin: 0; padding: 0; }
        .border-pattern {
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            border: 10px solid {{ $merchant->branding?->theme_color ?? '#111827' }};
            margin: 0;
            z-index: -1;
        }
        .content { margin-top: 60px; padding: 40px; }
        .logo { margin-bottom: 20px; max-height: 80px; object-fit: contain; }
        h1 { font-size: 48px; margin-bottom: 0; text-transform: uppercase; letter-spacing: 2px; color: #111827; }
        .subtitle { font-size: 18px; color: #666; margin-top: 10px; margin-bottom: 40px; }
        
        .presented-to { font-size: 16px; margin-bottom: 10px; font-style: italic; }
        .student-name { font-size: 32px; font-weight: bold; border-bottom: 1px solid #ccc; display: inline-block; padding-bottom: 5px; margin-bottom: 20px; width: 60%; }
        
        .course-label { font-size: 16px; margin-bottom: 10px; }
        .course-title { font-size: 24px; font-weight: bold; color: #111827; margin-bottom: 40px; }
        
        .footer { position: absolute; bottom: 60px; left: 0; right: 0; width: 100%; }
        .footer-table { width: 100%; margin: 0 auto; text-align: center; }
        .signature-line { border-top: 1px solid #333; width: 200px; margin: 0 auto; padding-top: 10px; font-weight: bold; }
        .signature-img { max-height: 80px; max-width: 180px; display: block; margin: 0 auto 5px auto; }
        .date { font-size: 14px; color: #666; }
        
        .verification { position: absolute; bottom: 20px; width: 100%; font-size: 10px; color: #999; text-align: center; }
    </style>
</head>
<body>
    <div class="border-pattern"></div>

    <div class="content">
        @php
            // [FIX LOGO] Prioritaskan logo dari Branding, lalu cek logo default merchant
            $logoPath = null;

            // 1. Cek Branding Logo
            if ($merchant->branding?->logo_path) {
                $path = public_path('storage/' . $merchant->branding->logo_path);
                if (file_exists($path)) {
                    $logoPath = $path;
                }
            }
            
            // 2. Fallback ke Merchant Logo (jika ada kolom logo_path di tabel merchants)
            if (!$logoPath && $merchant->logo_path) {
                $path = public_path('storage/' . $merchant->logo_path);
                if (file_exists($path)) {
                    $logoPath = $path;
                }
            }
        @endphp

        @if($logoPath)
            <img src="{{ $logoPath }}" class="logo" alt="Logo">
        @else
            <h2 style="margin:0; margin-bottom:20px; color: {{ $merchant->branding?->theme_color ?? '#111827' }};">
                {{ $merchant->name }}
            </h2>
        @endif

        <h1>Sertifikat Kelulusan</h1>
        <p class="subtitle">Diberikan sebagai tanda bukti penyelesaian materi</p>

        <p class="presented-to">Diberikan kepada:</p>
        <div class="student-name">{{ $user->name }}</div>

        <p class="course-label">Telah sukses menyelesaikan kursus:</p>
        <div class="course-title">{{ $course->title }}</div>

        <div class="footer">
            <table class="footer-table">
                <tr>
                    <td width="50%" valign="bottom">
                        <div class="date">
                            Diterbitkan pada:<br>
                            <strong>{{ $certificate->issued_at->translatedFormat('d F Y') }}</strong>
                        </div>
                    </td>
                    <td width="50%" valign="bottom">
                        <div style="margin-bottom: 10px;">
                            {{-- LOGIC SIGNATURE --}}
                            @php
                                $sigPath = $merchant->branding?->signature_path 
                                    ? public_path('storage/' . $merchant->branding->signature_path) 
                                    : null;
                                $hasSig = $sigPath && file_exists($sigPath);
                            @endphp

                            @if($hasSig)
                                <img src="{{ $sigPath }}" class="signature-img" alt="Signature">
                            @else
                                <div style="font-family: serif; font-size: 24px; font-style: italic; color: #333; margin-bottom: 30px;">
                                    Approved
                                </div>
                            @endif
                        </div>
                        <div class="signature-line">{{ $merchant->name }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="verification">
            Certificate ID: {{ $certificate->certificate_code }} | Verifikasi dokumen ini di {{ config('app.url') }}
        </div>
    </div>
</body>
</html>