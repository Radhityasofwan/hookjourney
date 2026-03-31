<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Dictionary
    |--------------------------------------------------------------------------
    | Daftar fitur SaaS.
    | 'target':
    |   - 'student'  : Fitur yang dinikmati oleh End-User (Siswa). Muncul di setting Paket Merchant.
    |   - 'merchant' : Fitur yang dinikmati oleh Merchant. Muncul di setting Super Admin.
    */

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
        // [NEW] Menambahkan fitur Diskusi ke Dictionary agar muncul di Menu Paket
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
    ],
];