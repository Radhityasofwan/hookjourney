<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Dictionary
    |--------------------------------------------------------------------------
    | Daftar fitur yang bisa di-gate (dibatasi) oleh Super Admin.
    | Key ini akan muncul di dropdown Super Admin.
    */

    'keys' => [
        // --- Core Modules ---
        'course' => [
            'label' => 'Modul Course & Learning',
            'default_status' => 'active', // Default aktif agar LMS jalan
            'description' => 'Akses membuat Course, Module, dan Lesson.',
        ],
        
        // --- Add-on Features (Sesuai Gambar 2) ---
        'quiz' => [
            'label' => 'Modul Kuis & Ujian',
            'default_status' => 'inactive',
            'description' => 'Akses menu Quizzes, Questions, dan Attempts.',
        ],
        'chatbot' => [
            'label' => 'AI Chatbot',
            'default_status' => 'inactive',
            'description' => 'Akses menu Chatbot KB dan Logs.',
        ],
        'landing_page' => [
            'label' => 'Landing Page Builder',
            'default_status' => 'inactive',
            'description' => 'Akses menu Landing Pages dan Blocks.',
        ],
        'analytics' => [
            'label' => 'Advanced Analytics',
            'default_status' => 'inactive',
            'description' => 'Akses dashboard analitik mendalam.',
        ],
        'payment_link' => [
            'label' => 'Payment Links',
            'default_status' => 'inactive',
            'description' => 'Fitur checkout sederhana.',
        ],
        
        // --- Student Features ---
        'video.streaming' => [
            'label' => 'Student: Video Streaming',
            'default_status' => 'active',
            'description' => 'Izin student memutar video.',
        ],
        'certificate.download' => [
            'label' => 'Student: Download Sertifikat',
            'default_status' => 'inactive',
            'description' => 'Izin student unduh sertifikat.',
        ],
    ],
];