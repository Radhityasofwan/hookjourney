<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Dictionary
    |--------------------------------------------------------------------------
    | Daftar semua fitur yang bisa di-gate (dibatasi) dalam aplikasi.
    |
    | Structure:
    | 'feature_key' => [
    |    'label' => 'Nama Fitur di UI',
    |    'default_status' => 'active' | 'inactive', (Status default jika tidak diatur merchant)
    |    'description' => 'Penjelasan singkat',
    | ]
    */

    'keys' => [
        'course.access' => [
            'label' => 'Akses Course',
            'default_status' => 'active',
            'description' => 'Izin dasar untuk membuka materi course.',
        ],
        'video.streaming' => [
            'label' => 'Video Streaming',
            'default_status' => 'active',
            'description' => 'Izin memutar video materi.',
        ],
        'quiz.attempt' => [
            'label' => 'Akses Kuis',
            'default_status' => 'inactive',
            'description' => 'Izin untuk mengerjakan kuis.',
        ],
        'certificate.download' => [
            'label' => 'Download Sertifikat',
            'default_status' => 'inactive',
            'description' => 'Izin mengunduh sertifikat kelulusan.',
        ],
        'community.access' => [
            'label' => 'Komunitas/Forum',
            'default_status' => 'inactive',
            'description' => 'Akses ke grup diskusi atau forum.',
        ],
    ],
];