<!DOCTYPE html>
<html>
<head>
    <title>Sertifikat Kelulusan</title>
    <style>
        @page { margin: 0px; }
        body { 
            font-family: 'Helvetica', sans-serif; 
            text-align: center; 
            color: #1f2937; 
            margin: 0; 
            padding: 0; 
        }
        
        /* Decorative Borders (Double Border) */
        .border-outer {
            position: fixed; top: 15px; left: 15px; right: 15px; bottom: 15px;
            border: 3px solid {{ $merchant->branding?->theme_color ?? '#111827' }};
            z-index: -2;
        }
        .border-inner {
            position: fixed; top: 22px; left: 22px; right: 22px; bottom: 22px;
            border: 1px solid #d1d5db;
            z-index: -1;
        }

        .container {
            padding: 60px 50px;
            position: relative;
        }

        /* Header Section */
        .header { margin-bottom: 40px; }
        .logo { height: 70px; object-fit: contain; margin-bottom: 20px; }
        
        .title { 
            font-family: 'Times New Roman', serif;
            font-size: 38px; 
            text-transform: uppercase; 
            letter-spacing: 4px; 
            color: {{ $merchant->branding?->theme_color ?? '#111827' }};
            margin: 0;
            font-weight: 900;
        }
        .subtitle { 
            font-size: 14px; 
            text-transform: uppercase; 
            letter-spacing: 3px; 
            color: #6b7280; 
            margin-top: 5px; 
        }

        /* Content Section */
        .content { margin: 40px 0; }
        .presented-text { 
            font-size: 14px; 
            color: #4b5563; 
            margin-bottom: 5px; 
            font-style: italic; 
        }
        .student-name { 
            font-family: 'Times New Roman', serif;
            font-size: 42px; 
            font-weight: bold; 
            color: #111827;
            margin: 15px 0 25px 0;
            border-bottom: 1px solid #e5e7eb;
            display: inline-block;
            padding-bottom: 10px;
            min-width: 50%;
        }

        .achievement-text { 
            font-size: 16px; 
            line-height: 1.6; 
            color: #374151; 
            margin-bottom: 20px;
        }
        .course-title { 
            font-size: 28px; 
            font-weight: 800; 
            color: {{ $merchant->branding?->theme_color ?? '#111827' }};
            margin: 0 0 15px 0;
            line-height: 1.2;
        }
        
        /* Stats Box */
        .course-stats {
            display: inline-block;
            background: #f9fafb;
            padding: 10px 20px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            font-size: 14px;
            color: #4b5563;
        }
        .stat-highlight { font-weight: bold; color: #111827; }

        /* Footer Section */
        .footer { 
            margin-top: 70px; 
            width: 100%;
        }
        .signature-table { width: 100%; }
        .sign-col { width: 50%; vertical-align: bottom; text-align: center; }
        .sign-image { max-height: 80px; display: block; margin: 0 auto; }
        .sign-line { 
            border-top: 1px solid #9ca3af; 
            width: 220px; 
            margin: 10px auto 0 auto; 
            padding-top: 8px; 
            font-weight: bold; 
            font-size: 15px;
            color: #111827;
        }
        .sign-label { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 1px; margin-top: 4px; }
        .date-text { font-weight: bold; font-size: 16px; color: #111827; }

        /* Verification Badge (Bottom Right Edge) */
        .verification-badge {
            position: fixed;
            bottom: 45px;
            right: 45px;
            text-align: right;
            border-left: 5px solid {{ $merchant->branding?->theme_color ?? '#111827' }};
            padding-left: 15px;
            background: #fff;
        }
        .verification-label { font-size: 10px; text-transform: uppercase; color: #9ca3af; letter-spacing: 2px; }
        .verification-code { 
            font-family: 'Courier New', monospace; 
            font-size: 20px; 
            font-weight: bold; 
            color: #111827; 
            margin: 4px 0; 
            letter-spacing: 1px;
        }
        .verification-url { font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="border-outer"></div>
    <div class="border-inner"></div>

    <div class="container">
        <!-- HEADER -->
        <div class="header">
            @php
                $logoPath = null;
                // Cek Branding Logo
                if ($merchant->branding?->logo_path) {
                    $path = public_path('storage/' . $merchant->branding->logo_path);
                    if (file_exists($path)) $logoPath = $path;
                }
                // Fallback Merchant Logo
                if (!$logoPath && $merchant->logo_path) {
                    $path = public_path('storage/' . $merchant->logo_path);
                    if (file_exists($path)) $logoPath = $path;
                }
            @endphp

            @if($logoPath)
                <img src="{{ $logoPath }}" class="logo" alt="Logo">
            @else
                <h2 style="margin:0; margin-bottom:15px; color: {{ $merchant->branding?->theme_color ?? '#111827' }}; text-transform: uppercase;">
                    {{ $merchant->name }}
                </h2>
            @endif

            <div class="title">Sertifikat Kelulusan</div>
            <div class="subtitle">Certificate of Completion</div>
        </div>

        <!-- CONTENT -->
        <div class="content">
            <div class="presented-text">Diberikan kepada / This is to certify that</div>
            
            <div class="student-name">{{ $user->name }}</div>

            @php
                // Hitung Modul & Lesson
                $moduleCount = $course->modules->count();
                // Hitung lesson via modules agar tidak perlu query ulang jika relation sudah di-load
                $lessonCount = $course->modules->sum(function($module) {
                    return $module->lessons()->where('is_published', true)->count();
                });
            @endphp

            <div class="achievement-text">
                Telah menyelesaikan dengan baik seluruh program pembelajaran pada:
                <br>
                <span style="font-size: 14px; color: #6b7280;"><em>Has successfully completed all learning requirements for:</em></span>
            </div>

            <div class="course-title">{{ $course->title }}</div>

            <div class="course-stats">
                Menyelesaikan <span class="stat-highlight">{{ $moduleCount }} Modul</span> 
                dan <span class="stat-highlight">{{ $lessonCount }} Materi Pelajaran</span>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <table class="signature-table">
                <tr>
                    <td class="sign-col">
                        <div style="margin-bottom: 50px;">
                            <div class="date-text">{{ $certificate->issued_at->translatedFormat('d F Y') }}</div>
                        </div>
                        <div class="sign-line">Tanggal Terbit</div>
                        <div class="sign-label">Date of Issue</div>
                    </td>
                    <td class="sign-col">
                        <div style="height: 80px; display: flex; align-items: flex-end; justify-content: center;">
                             @php
                                $sigPath = $merchant->branding?->signature_path 
                                    ? public_path('storage/' . $merchant->branding->signature_path) 
                                    : null;
                                $hasSig = $sigPath && file_exists($sigPath);
                            @endphp

                            @if($hasSig)
                                <img src="{{ $sigPath }}" class="sign-image" alt="Signature">
                            @else
                                <div style="font-family: serif; font-size: 24px; font-style: italic; color: #111827; margin-bottom: 10px;">
                                    Approved
                                </div>
                            @endif
                        </div>
                        <div class="sign-line">{{ $merchant->name }}</div>
                        <div class="sign-label">Authorized Signature</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- VERIFICATION BADGE (Pojok Kanan Bawah) -->
    <div class="verification-badge">
        <div class="verification-label">Certificate ID</div>
        <div class="verification-code">{{ $certificate->certificate_code }}</div>
        <div class="verification-url">Verify at: {{ config('app.url') }}</div>
    </div>
</body>
</html>