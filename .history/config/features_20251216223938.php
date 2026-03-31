<?php

return [
    'keys' => [
        // --- 1. STUDENT FEATURES (Dijual Merchant ke Siswa) ---
        'chatbot' => [
            'label' => 'Chatbot (Student)',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Akses fitur tanya jawab AI untuk siswa.',
        ],
        'quiz' => [
            'label' => 'Quiz / Assessment',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Akses membuat dan mengerjakan kuis.',
        ],
        'certificate' => [
            'label' => 'Sertifikat Digital',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Izin siswa mengunduh sertifikat setelah lulus.',
        ],
        'lesson_comments' => [
            'label' => 'Diskusi / Tanya Jawab',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Akses kolom komentar dan diskusi materi untuk siswa.',
        ],
        'download_assets' => [
            'label' => 'Download Materi (Files)',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Izin siswa mengunduh file lampiran lesson.',
        ],
        'course.access' => [
            'label' => 'Akses Course (Core)',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Izin dasar membuka materi.',
        ],
        'video.streaming' => [
            'label' => 'Video Streaming (Core)',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Izin memutar video materi.',
        ],

        // --- 2. MERCHANT FEATURES (Dijual Super Admin ke Merchant) ---
        'landing_builder' => [
            'label' => 'Custom Landing Pages',
            'target' => 'merchant',
            'default_status' => 'active',
            'description' => 'Akses penuh kustomisasi Halaman Utama toko.',
        ],
        'pwa_branding' => [
            'label' => 'PWA Branding (Icon/Name)',
            'target' => 'merchant',
            'default_status' => 'active',
            'description' => 'Izin kustomisasi icon dan nama aplikasi.',
        ],

        // ✅ [NEW] Merchant feature: Admin panel AI Assistant (KB + Log)
        'ai_assistant_admin' => [
            'label' => 'AI Assistant Admin (KB + Logs)',
            'target' => 'merchant',
            'default_status' => 'inactive', // biar Super Admin yang aktifkan per package
            'description' => 'Akses menu Knowledge Base dan Chatbot Logs di panel merchant.',
        ],
    ],
];
