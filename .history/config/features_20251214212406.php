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
        // --- 1. Monetization Features (Sesuai Request Anda) ---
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
        'landing_builder' => [ // Key baru (sebelumnya landing_page)
            'label' => 'Landing Page Builder',
            'default_status' => 'active',
            'description' => 'Fitur pembuatan halaman landing promosi.',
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