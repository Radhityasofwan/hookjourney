@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    
    // Fallback logo jika ada
    $logoUrl = $branding->logo_url ? \Illuminate\Support\Facades\Storage::url($branding->logo_url) : null;
@endphp

<div class="min-h-[70vh] flex flex-col items-center justify-center p-6 text-center">
    
    {{-- Icon Gembok / Restricted --}}
    <div class="w-20 h-20 bg-gray-100 rounded-3xl flex items-center justify-center mb-6 shadow-sm ring-1 ring-gray-200">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-10 h-10 text-gray-400">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
        </svg>          
    </div>

    {{-- Judul --}}
    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-3">
        Akses Dibatasi
    </h1>
    
    {{-- Pesan Error dari Controller --}}
    <p class="text-gray-600 max-w-lg mb-8 text-base md:text-lg leading-relaxed">
        {{ $message ?? 'Maaf, paket membership Anda saat ini tidak mencakup akses ke fitur atau halaman ini.' }}
    </p>

    {{-- Actions --}}
    <div class="flex flex-col sm:flex-row gap-3 w-full max-w-xs sm:max-w-md justify-center">
        
        {{-- Tombol Kembali Dashboard (Primary Color) --}}
        <a href="{{ route('student.app.home', $merchant->slug) }}" 
           class="inline-flex items-center justify-center px-6 py-3 rounded-xl text-white font-bold shadow-lg transition transform hover:-translate-y-0.5 hover:shadow-xl w-full sm:w-auto"
           style="background-color: {{ $theme }}; box-shadow: 0 4px 14px {{ $theme }}40;">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
            </svg>
            Kembali ke Dashboard
        </a>

        {{-- Tombol Logout (Optional, Secondary) --}}
        <form action="{{ route('student.logout', $merchant->slug) }}" method="POST" class="w-full sm:w-auto">
            @csrf
            <button type="submit" class="inline-flex items-center justify-center px-6 py-3 rounded-xl border border-gray-200 text-gray-600 font-semibold bg-white hover:bg-gray-50 transition w-full">
                Ganti Akun
            </button>
        </form>
    </div>

    {{-- Footer Note --}}
    <p class="mt-12 text-xs text-gray-400">
        &copy; {{ date('Y') }} {{ $merchant->branding->app_name ?? $merchant->name }}
    </p>
</div>
@endsection