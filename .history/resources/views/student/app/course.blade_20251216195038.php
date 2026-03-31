@extends('student.app.layout')

@section('content')
@php
    // Variabel Progress diakses dari Controller (StudentAppController::course)
    // Jika tidak ada, fallback ke 0 (Hanya untuk safety)
    $totalLessons = $totalLessons ?? 0;
    $completedCount = $completedCount ?? 0;

    $percent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;
    
    // Status Kelulusan Course: Course selesai jika semua lesson selesai (100%)
    $isCourseCompleted = $totalLessons > 0 && ($completedCount === $totalLessons);
    
    // Hak Akses Fitur
    $canDownloadCertificate = $membership->hasFeature('certificate');

    // Cek apakah sudah review (Database check)
    $hasReviewed = \App\Models\CourseReview::where('user_id', auth()->guard('student')->id())
        ->where('course_id', $course->id)
        ->exists();
@endphp

<div style="max-width: 900px; margin: 0 auto;">
    
    {{-- Course Header Card --}}
    <div style="background: #fff; border-radius: 1rem; padding: 2rem; border: 1px solid #e5e7eb; display: flex; gap: 2rem; align-items: flex-start; margin-bottom: 2rem;">
        <img src="{{ $course->cover_image_path ? \Illuminate\Support\Facades\Storage::url($course->cover_image_path) : 'https://ui-avatars.com/api/?name='.urlencode($course->title).'&background=random' }}" 
             style="width: 120px; height: 120px; object-fit: cover; border-radius: 0.75rem;">
        
        <div style="flex: 1;">
            <h1 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem; color: #111827;">{{ $course->title }}</h1>
            <p style="color: #6b7280; margin-bottom: 1.5rem;">{{ $course->modules->count() }} Modul • {{ $totalLessons }} Materi</p>
            
            <div style="margin-bottom: 0.5rem; font-size: 0.875rem; font-weight: 600; display: flex; justify-content: space-between;">
                <span>Progress Belajar</span>
                <span>{{ $percent }}%</span>
            </div>
            <div style="height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden;">
                <div style="width: {{ $percent }}%; height: 100%; background: {{ $merchant->branding->theme_color ?? '#4f46e5' }};"></div>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                {{-- TOMBOL SERTIFIKAT --}}
                @if($isCourseCompleted && $canDownloadCertificate)
                    <a href="{{ route('student.app.certificate', ['merchant' => $merchant->slug, 'course' => $course->id]) }}" 
                       style="background: #166534; color: white; padding: 0.6rem 1rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9rem; flex: 1; text-align: center;">
                       Download Sertifikat
                    </a>
                @endif

                {{-- TOMBOL REVIEW --}}
                @if($isCourseCompleted && !$hasReviewed)
                    <button onclick="document.getElementById('reviewModal').style.display='flex'"
                       style="background: #eab308; color: white; padding: 0.6rem 1rem; border-radius: 0.5rem; border:none; cursor:pointer; font-weight: 600; font-size: 0.9rem; flex: 1;">
                       Beri Ulasan
                    </button>
                @elseif($hasReviewed)
                    <div style="background: #fefce8; color: #854d0e; padding: 0.6rem 1rem; border-radius: 0.5rem; font-size: 0.9rem; border: 1px solid #fde047; flex: 1; text-align: center;">
                        Terima kasih atas ulasan Anda!
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Review Modal (Pop Up) --}}
    @if(!$hasReviewed)
    <div id="reviewModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:100; align-items:center; justify-content:center;">
        <div style="background:white; width:90%; max-width:400px; padding:2rem; border-radius:1rem; text-align:center; position:relative; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
            <button onclick="document.getElementById('reviewModal').style.display='none'" style="position:absolute; top:1rem; right:1rem; border:none; background:none; font-size:1.5rem; cursor:pointer;">&times;</button>
            
            <h3 style="margin-top:0; color:#111827; font-size: 1.5rem; font-weight: 800;">Selamat! 🎉</h3>
            <p style="color:#6b7280; font-size:0.95rem; margin-bottom:1.5rem; line-height: 1.5;">Anda telah menyelesaikan kelas ini.<br>Bagaimana pengalaman belajar Anda?</p>
            
            <form action="{{ route('student.app.course.review', ['merchant' => $merchant->slug, 'course' => $course->id]) }}" method="POST">
                @csrf
                <div style="margin-bottom: 1.5rem;">
                    <div style="display: flex; justify-content: center; gap: 0.5rem; flex-direction: row-reverse;">
                        <input type="radio" name="rating" id="star5" value="5" class="hidden peer" required><label for="star5" style="font-size: 2.5rem; color: #d1d5db; cursor: pointer; transition: color 0.2s;">★</label>
                        <input type="radio" name="rating" id="star4" value="4" class="hidden peer"><label for="star4" style="font-size: 2.5rem; color: #d1d5db; cursor: pointer; transition: color 0.2s;">★</label>
                        <input type="radio" name="rating" id="star3" value="3" class="hidden peer"><label for="star3" style="font-size: 2.5rem; color: #d1d5db; cursor: pointer; transition: color 0.2s;">★</label>
                        <input type="radio" name="rating" id="star2" value="2" class="hidden peer"><label for="star2" style="font-size: 2.5rem; color: #d1d5db; cursor: pointer; transition: color 0.2s;">★</label>
                        <input type="radio" name="rating" id="star1" value="1" class="hidden peer"><label for="star1" style="font-size: 2.5rem; color: #d1d5db; cursor: pointer; transition: color 0.2s;">★</label>
                    </div>
                    <style>
                        input[type="radio"]:checked ~ label { color: #fbbf24 !important; }
                        input[type="radio"]:hover ~ label { color: #fbbf24 !important; }
                        input[type="radio"]:checked + label { color: #fbbf24 !important; }
                        label:hover { color: #fbbf24 !important; }
                        input[type="radio"] { display: none; }
                    </style>
                </div>
                
                <textarea name="review" rows="3" required placeholder="Tulis pendapat jujur Anda..." style="width:100%; border:1px solid #d1d5db; padding:0.75rem; border-radius:0.5rem; font-family:inherit; margin-bottom:1.5rem; font-size: 0.95rem;"></textarea>
                
                <button type="submit" class="btn btn-primary" style="width:100%; padding:0.75rem; background:{{ $merchant->branding->theme_color ?? '#111827' }}; color:white; border:none; border-radius:0.5rem; font-weight:600; cursor:pointer;">Kirim Ulasan</button>
            </form>
        </div>
    </div>
    @endif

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
                                @else
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                @endif
                            </div>

                            <div style="flex: 1;">
                                <div style="font-weight: 500; font-size: 0.95rem;">{{ $lesson->title }}</div>
                                <div style="font-size: 0.8rem; color: #6b7280;">{{ ucfirst($lesson->type) }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
    // [AUTO-TRIGGER] Pop up muncul jika sudah lulus & belum review
    const isCompleted = @json($isCourseCompleted);
    const hasReviewed = @json($hasReviewed);

    if (isCompleted && !hasReviewed) {
        // Beri jeda 1.5 detik agar user 'menikmati' momen selesai sebelum pop up muncul
        setTimeout(() => {
            const modal = document.getElementById('reviewModal');
            if(modal) modal.style.display = 'flex';
        }, 1500);
    }
</script>
@endsection