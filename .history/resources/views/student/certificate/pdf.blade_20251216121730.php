<!DOCTYPE html>
<html>
<head>
    <title>Certificate of Completion</title>
    <style>
        @page { margin: 0px; }
        body { 
            font-family: 'Helvetica', sans-serif; 
            text-align: center; 
            color: #1f2937; 
            margin: 0; 
            padding: 0; 
        }
        
        /* Decorative Borders (Double Border - Compact) */
        .border-outer {
            position: fixed; top: 10px; left: 10px; right: 10px; bottom: 10px;
            border: 3px solid {{ $merchant->branding?->theme_color ?? '#111827' }};
            z-index: -2;
        }
        .border-inner {
            position: fixed; top: 16px; left: 16px; right: 16px; bottom: 16px;
            border: 1px solid #d1d5db;
            z-index: -1;
        }

        .container {
            padding: 40px 50px; /* Padding lebih kecil agar muat 1 halaman */
            position: relative;
        }

        /* Header Section */
        .header { margin-bottom: 20px; }
        .logo { height: 60px; object-fit: contain; margin-bottom: 10px; }
        
        .title { 
            font-family: 'Times New Roman', serif;
            font-size: 34px; 
            text-transform: uppercase; 
            letter-spacing: 3px; 
            color: {{ $merchant->branding?->theme_color ?? '#111827' }};
            margin: 0;
            font-weight: 900;
            line-height: 1.2;
        }
        
        /* Certificate ID (Moved Here) */
        .cert-id {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
            letter-spacing: 1px;
            font-weight: bold;
        }

        /* Content Section */
        .content { margin: 25px 0; }
        .presented-text { 
            font-size: 14px; 
            color: #4b5563; 
            margin-bottom: 5px; 
            font-style: italic; 
        }
        .student-name { 
            font-family: 'Times New Roman', serif;
            font-size: 36px; 
            font-weight: bold; 
            color: #111827;
            margin: 10px 0 20px 0;
            border-bottom: 1px solid #e5e7eb;
            display: inline-block;
            padding-bottom: 5px;
            min-width: 60%;
        }

        .achievement-text { 
            font-size: 15px; 
            line-height: 1.5; 
            color: #374151; 
            margin-bottom: 15px;
        }
        .course-title { 
            font-size: 24px; 
            font-weight: 800; 
            color: {{ $merchant->branding?->theme_color ?? '#111827' }};
            margin: 0 0 15px 0;
            line-height: 1.2;
        }
        
        /* Stats Box */
        .course-stats {
            display: inline-block;
            background: #f9fafb;
            padding: 8px 20px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            font-size: 13px;
            color: #4b5563;
        }
        .stat-highlight { font-weight: bold; color: #111827; }

        /* Footer Section */
        .footer { 
            margin-top: 40px; 
            width: 100%;
        }
        .signature-table { width: 100%; }
        .sign-col { width: 50%; vertical-align: bottom; text-align: center; }
        
        /* Tanda Tangan dipadatkan */
        .sign-image { max-height: 60px; display: block; margin: 0 auto; }
        
        .sign-line { 
            border-top: 1px solid #9ca3af; 
            width: 200px; 
            margin: 5px auto 0 auto; 
            padding-top: 5px; 
            font-weight: bold; 
            font-size: 14px; 
            color: #111827;
        }
        .sign-label { font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px; }
        .date-text { font-weight: bold; font-size: 15px; color: #111827; }

        /* Bottom Verification Text */
        .bottom-verification {
            position: absolute;
            bottom: 25px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
        }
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
                if ($merchant->branding?->logo_path) {
                    $path = public_path('storage/' . $merchant->branding->logo_path);
                    if (file_exists($path)) $logoPath = $path;
                }
                if (!$logoPath && $merchant->logo_path) {
                    $path = public_path('storage/' . $merchant->logo_path);
                    if (file_exists($path)) $logoPath = $path;
                }
            @endphp

            @if($logoPath)
                <img src="{{ $logoPath }}" class="logo" alt="Logo">
            @else
                <h2 style="margin:0; margin-bottom:10px; color: {{ $merchant->branding?->theme_color ?? '#111827' }}; text-transform: uppercase;">
                    {{ $merchant->name }}
                </h2>
            @endif

            <div class="title">Certificate of Completion</div>
            <div class="cert-id">ID: {{ $certificate->certificate_code }}</div>
        </div>

        <!-- CONTENT -->
        <div class="content">
            <div class="presented-text">This certificate is proudly presented to</div>
            
            <div class="student-name">{{ $user->name }}</div>

            @php
                $moduleCount = $course->modules->count();
                $lessonCount = $course->modules->sum(function($module) {
                    return $module->lessons()->where('is_published', true)->count();
                });
            @endphp

            <div class="achievement-text">
                For successfully completing all learning requirements for the course:
            </div>

            <div class="course-title">{{ $course->title }}</div>

            <div class="course-stats">
                Completed <span class="stat-highlight">{{ $moduleCount }} Modules</span> 
                and <span class="stat-highlight">{{ $lessonCount }} Lessons</span>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <table class="signature-table">
                <tr>
                    <td class="sign-col">
                        <div style="margin-bottom: 30px;">
                            <div class="date-text">{{ $certificate->issued_at->translatedFormat('F d, Y') }}</div>
                        </div>
                        <div class="sign-line">Date of Issue</div>
                    </td>
                    <td class="sign-col">
                        <div style="height: 60px; display: flex; align-items: flex-end; justify-content: center;">
                             @php
                                $sigPath = $merchant->branding?->signature_path 
                                    ? public_path('storage/' . $merchant->branding->signature_path) 
                                    : null;
                                $hasSig = $sigPath && file_exists($sigPath);
                            @endphp

                            @if($hasSig)
                                <img src="{{ $sigPath }}" class="sign-image" alt="Signature">
                            @else
                                <div style="font-family: serif; font-size: 20px; font-style: italic; color: #111827; margin-bottom: 5px;">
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

        <!-- BOTTOM VERIFICATION -->
        <div class="bottom-verification">
            Verify authenticity at: {{ config('app.url') }}
        </div>
    </div>
</body>
</html>