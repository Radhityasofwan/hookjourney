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
            'target' => 'student', // <--- Penanda Baru
            'default_status' => 'active',
            'description' => 'Akses fitur tanya jawab AI untuk siswa.',
        ],
        'quiz' => [
            'label' => 'Quiz / Assessment',
            'target' => 'student',
            'default_status' => 'active',
            'description' => 'Akses membuat dan mengerjakan kuis.',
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
            'target' => 'merchant', // <--- Merchant Only
            'default_status' => 'active',
            'description' => 'Akses penuh kustomisasi Halaman Utama toko.',
        ],
        'pwa_branding' => [
            'label' => 'PWA Branding (Icon/Name)',
            'target' => 'merchant', // <--- Merchant Only
            'default_status' => 'active',
            'description' => 'Izin kustomisasi icon dan nama aplikasi.',
        ],
    ],
];