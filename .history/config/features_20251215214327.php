<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Dictionary
    |--------------------------------------------------------------------------
    | Daftar fitur yang bisa di-gate (dibatasi) oleh Super Admin.
    | Key ini akan muncul di dropdown Super Admin dan Filament Merchant.
    */

    'keys' => [
        // --- 1. Monetization Features (Add-ons / Bundling) ---
        'chatbot' => [
            'label' => 'Chatbot (Student)',
            'default_status' => 'active',
            'description' => 'Akses fitur tanya jawab AI untuk siswa.',
        ],
        'quiz' => [
            'label' => 'Quiz / Assessment',
            'default_status' => 'active',
            'description' => 'Akses membuat dan mengerjakan kuis.',
        ],
        'landing_builder' => [
            'label' => 'Custom Landing Pages',
            'default_status' => 'active',
            'description' => 'Akses penuh kustomisasi Halaman Utama toko & halaman marketing tambahan.',
        ],
        'pwa_branding' => [
            'label' => 'PWA Branding (Icon/Name)',
            'default_status' => 'active',
            'description' => 'Izin kustomisasi icon dan nama aplikasi di HP siswa.',
        ],
        'download_assets' => [
            'label' => 'Download Materi (Files)',
            'default_status' => 'active',
            'description' => 'Izin siswa mengunduh file lampiran lesson.',
        ],

        // --- 2. System/Core Features (Wajib ada agar Student App jalan) ---
        'course.access' => [
            'label' => 'Akses Course (Core)',
            'default_status' => 'active',
            'description' => 'Izin dasar membuka materi. Jangan dimatikan kecuali suspend.',
        ],
        'video.streaming' => [
            'label' => 'Video Streaming (Core)',
            'default_status' => 'active',
            'description' => 'Izin memutar video materi.',
        ],
    ],
];