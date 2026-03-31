<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Certificate of Completion</title>
    <style>
        /* Reset & Page Setup */
        @page { margin: 0px; }
        body { 
            font-family: 'Helvetica', 'Arial', sans-serif; 
            text-align: center; 
            color: #1e293b; /* Slate-800 */
            margin: 0; 
            padding: 0; 
            background: #ffffff;
        }

        /* --- MODERN BORDER FRAME --- */
        .frame-outer {
            position: fixed; 
            top: 0; left: 0; right: 0; bottom: 0;
            border: 10px solid {{ $merchant->branding?->theme_color ?? '#4f46e5' }};
            z-index: -3;
        }
        
        .frame-decor {
            position: fixed;
            top: 10px; left: 10px; right: 10px; bottom: 10px;
            border: 2px solid #e2e8f0; /* Slate-200 */
            background-color: #ffffff;
            z-index: -2;
        }

        /* Background Pattern (Simulasi Clean Look) */
        .bg-watermark {
            position: fixed;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 100%;
            text-align: center;
            opacity: 0.03;
            z-index: -1;
        }
        .bg-watermark img { width: 400px; filter: grayscale(100%); }

        /* --- CONTAINER --- */
        .container {
            padding: 60px 80px;
            position: relative;
            z-index: 10;
        }

        /* --- HEADER --- */
        .header { margin-bottom: 30px; }
        
        .logo-wrapper { height: 60px; margin-bottom: 20px; }
        .logo { height: 100%; object-fit: contain; }
        .logo-text { 
            font-size: 24px; font-weight: bold; 
            color: {{ $merchant->branding?->theme_color ?? '#4f46e5' }}; 
            text-transform: uppercase; 
            letter-spacing: 2px;
        }

        .cert-title {
            font-family: 'Times New Roman', serif;
            font-size: 42px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 4px;
            color: #0f172a; /* Slate-900 */
            margin: 0;
            line-height: 1;
        }
        
        .cert-subtitle {
            font-size: 14px;
            color: #64748b; /* Slate-500 */
            margin-top: 5px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        /* --- CONTENT --- */
        .content { margin: 30px 0; }
        
        .presented-to {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 10px;
            font-style: italic;
        }

        .student-name {
            font-family: 'Times New Roman', serif;
            font-size: 48px;
            font-weight: bold;
            color: {{ $merchant->branding?->theme_color ?? '#4f46e5' }};
            margin: 10px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid #cbd5e1; /* Slate-300 */
            display: inline-block;
            min-width: 70%;
        }

        .completion-text {
            font-size: 16px;
            line-height: 1.6;
            color: #334155; /* Slate-700 */
            max-width: 80%;
            margin: 0 auto 20px auto;
        }

        .course-name {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 25px;
        }

        /* Stats Badge (Simulasi Rounded via Border Radius) */
        .stats-badge {
            display: inline-block;
            background-color: #f1f5f9; /* Slate-100 */
            border: 1px solid #e2e8f0;
            padding: 10px 25px;
            border-radius: 50px; /* High radius for pill shape */
            font-size: 12px;
            font-weight: bold;
            color: #475569;
        }

        /* --- FOOTER --- */
        .footer { margin-top: 60px; width: 100%; }
        
        table { width: 100%; border-collapse: collapse; }
        td { width: 50%; vertical-align: bottom; text-align: center; }

        .sign-area { height: 70px; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 5px;}
        .sign-img { max-height: 60px; max-width: 180px; }
        
        .sign-line {
            width: 220px;
            margin: 0 auto;
            border-top: 1px solid #94a3b8; /* Slate-400 */
            padding-top: 8px;
            font-weight: bold;
            font-size: 14px;
            color: #0f172a;
        }
        
        .sign-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        /* --- BOTTOM META --- */
        .meta-footer {
            position: absolute;
            bottom: 30px;
            left: 0; right: 0;
            text-align: center;
        }
        .cert-id {
            font-family: 'Courier New', monospace;
            font-size: 10px;
            color: #94a3b8;
            letter-spacing: 1px;
            background: #fff;
            padding: 0 10px;
        }
    </style>
</head>
<body>
    <!-- Decorative Frame -->
    <div class="frame-outer"></div>
    <div class="frame-decor"></div>

    <!-- Watermark (Optional: Logo di tengah samar-samar) -->
    @php
        $watermarkPath = null;
        if ($merchant->branding?->logo_path) {
            $watermarkPath = public_path('storage/' . $merchant->branding->logo_path);
        } elseif ($merchant->logo_path) {
            $watermarkPath = public_path('storage/' . $merchant->logo_path);
        }
    @endphp
    @if($watermarkPath && file_exists($watermarkPath))
        <div class="bg-watermark">
            <img src="{{ $watermarkPath }}" alt="Watermark">
        </div>
    @endif

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="logo-wrapper">
                @if($watermarkPath && file_exists($watermarkPath))
                    <img src="{{ $watermarkPath }}" class="logo" alt="Logo">
                @else
                    <div class="logo-text">{{ $merchant->name }}</div>
                @endif
            </div>
            
            <h1 class="cert-title">Certificate</h1>
            <div class="cert-subtitle">of Completion</div>
        </div>

        <!-- Body -->
        <div class="content">
            <div class="presented-to">This certificate is presented to</div>
            
            <div class="student-name">{{ $user->name }}</div>

            <div class="completion-text">
                For successfully completing the course including all required modules, quizzes, and assessments.
            </div>

            <div class="course-name">{{ $course->title }}</div>

            @php
                $moduleCount = $course->modules->count();
                $lessonCount = $course->modules->sum(fn($m) => $m->lessons()->where('is_published', true)->count());
            @endphp

            <div class="stats-badge">
                PASSED &bull; {{ $moduleCount }} MODULES &bull; {{ $lessonCount }} LESSONS
            </div>
        </div>

        <!-- Footer / Signature -->
        <div class="footer">
            <table>
                <tr>
                    <!-- Date Column -->
                    <td>
                        <div class="sign-area">
                            <!-- Date placeholder styled as text -->
                            <span style="font-size: 16px; font-weight: bold; color: #1e293b;">
                                {{ $certificate->issued_at->translatedFormat('F d, Y') }}
                            </span>
                        </div>
                        <div class="sign-line">Date Issued</div>
                        <div class="sign-label">Valid Date</div>
                    </td>

                    <!-- Signature Column -->
                    <td>
                        <div class="sign-area">
                            @php
                                $sigPath = $merchant->branding?->signature_path 
                                    ? public_path('storage/' . $merchant->branding->signature_path) 
                                    : null;
                            @endphp

                            @if($sigPath && file_exists($sigPath))
                                <img src="{{ $sigPath }}" class="sign-img" alt="Signature">
                            @else
                                <div style="font-family: 'Times New Roman', serif; font-size: 24px; font-style: italic; color: #1e293b;">
                                    {{ $merchant->name }}
                                </div>
                            @endif
                        </div>
                        <div class="sign-line">
                            {{ $merchant->name }}
                        </div>
                        <div class="sign-label">Authorized Signature</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Verification ID -->
        <div class="meta-footer">
            <span class="cert-id">Serial No: {{ $certificate->certificate_code }}</span>
            <br>
            <span style="font-size: 9px; color: #cbd5e1; margin-top: 5px; display: block;">
                Verify at {{ config('app.url') }}
            </span>
        </div>
    </div>
</body>
</html>