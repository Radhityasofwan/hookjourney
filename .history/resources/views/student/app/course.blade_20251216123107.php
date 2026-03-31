@extends('student.app.layout')

@section('content')
@php
    // Hitung Progress Kursus secara Global
    $totalLessons = $course->modules->sum(fn($m) => $m->lessons->where('is_published', true)->count());
    
    // Hitung yang completed_at tidak null
    $completedCount = $progress->whereNotNull('completed_at')->count();
    
    $percent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;
    $isCourseCompleted = $percent == 100;

    // [FIX] Cek Hak Akses Sertifikat di View agar tombol tidak muncul jika fitur off
    $canDownloadCertificate = $membership->hasFeature('certificate');
@endphp

<div style="max-width: 900px; margin: 0 auto;">
    
    {{-- Course Header Card --}}
    <div style="background: #fff; border-radius: 1rem; padding: 2rem; border: 1px solid #e5e7eb; display: flex; gap: 2rem; align-items: flex-start; margin-bottom: 2rem;">
        <img src="{{ $course->cover_image_path ? \Illuminate\Support\Facades\Storage::url($course->cover_image_path) : 'https://ui-avatars.com/api/?name='.urlencode($course->title).'&background=random' }}" 
             style="width: 120px; height: 120px; object-fit: cover; border-radius: 0.75rem;">
        
        <div style="flex: 1;">
            <h1 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #111827;">{{ $course->title }}</h1>
            <p style="color: #6b7280; margin-bottom: 1.5rem;">{{ $course->modules_count }} Modul • {{ $totalLessons }} Materi</p>
            
            <div style="margin-bottom: 0.5rem; font-size: 0.875rem; font-weight: 600; display: flex; justify-content: space-between;">
                <span>Progress Belajar</span>
                <span>{{ $percent }}%</span>
            </div>
            <div style="height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden;">
                <div style="width: {{ $percent }}%; height: 100%; background: {{ $merchant->branding->theme_color ?? '#4f46e5' }};"></div>
            </div>

            {{-- TOMBOL SERTIFIKAT (FIXED) --}}
            {{-- Tombol hanya muncul jika Lulus DAN Punya Hak Akses --}}
            @if($isCourseCompleted && $canDownloadCertificate)
                <div style="margin-top: 1.5rem; padding: 1rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <div style="font-weight: 700; color: #166534;">Selamat! Anda Lulus.</div>
                        <div style="font-size: 0.8rem; color: #15803d;">Sertifikat kelulusan Anda sudah siap.</div>
                    </div>
                    <a href="{{ route('student.app.certificate', ['merchant' => $merchant->slug, 'course' => $course->id]) }}" 
                       style="background: #166534; color: white; padding: 0.5rem 1rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9rem;">
                       Download Sertifikat
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- Module List --}}
    <div style="display: flex; flex-direction: column; gap: 1rem;">
        @foreach($course->modules as $module)
            <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; overflow: hidden;">
                <div style="padding: 1rem 1.5rem; background: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: 600; color: #374151;">
                    {{ $module->title }}
                </div>
                <div>
                    @foreach($module->lessons as $lesson)
                        @php
                            $p = $progress[$lesson->id] ?? null;
                            $isDone = (bool)($p?->completed_at ?? false);
                        @endphp
                        <a href="{{ route('student.app.lesson', ['merchant' => $merchant->slug, 'lesson' => $lesson->id]) }}" 
                           style="display: flex; align-items: center; padding: 1rem 1.5rem; border-bottom: 1px solid #f3f4f6; text-decoration: none; color: inherit; transition: background 0.2s; background: {{ $isDone ? '#f0fdf4' : 'white' }}">
                            
                            <div style="width: 24px; margin-right: 1rem; color: {{ $isDone ? '#166534' : '#9ca3af' }}">
                                @if($isDone) 
                                    <svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                @elseif($lesson->type == 'video')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                @elseif($lesson->type == 'quiz')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                @else
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                @endif
                            </div>

                            <div style="flex: 1;">
                                <div style="font-weight: 500; font-size: 0.95rem;">{{ $lesson->title }}</div>
                                <div style="font-size: 0.8rem; color: #6b7280;">{{ ucfirst($lesson->type) }} @if($lesson->duration_seconds > 0) • {{ gmdate("i:s", $lesson->duration_seconds) }} @endif</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection