@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
    
    // Konversi Hex ke RGB untuk opasitas bayangan
    $hex = ltrim($theme, '#');
    if(strlen($hex) == 3) {
        $r = hexdec(substr($hex,0,1).substr($hex,0,1));
        $g = hexdec(substr($hex,1,1).substr($hex,1,1));
        $b = hexdec(substr($hex,2,1).substr($hex,2,1));
    } else {
        $r = hexdec(substr($hex,0,2));
        $g = hexdec(substr($hex,2,2));
        $b = hexdec(substr($hex,4,2));
    }
    $shadowColor = "rgba($r, $g, $b, 0.25)";
@endphp

{{-- Style Internal untuk Jaminan Tampilan Konsisten --}}
<style>
    .na-container {
        min-height: 70vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        text-align: center;
        font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
    }
    .na-icon-box {
        width: 5rem;
        height: 5rem;
        background-color: #f3f4f6;
        border-radius: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.5rem;
        border: 1px solid #e5e7eb;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .na-title {
        font-size: 1.875rem;
        line-height: 2.25rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 0.75rem;
    }
    .na-message {
        color: #4b5563;
        font-size: 1rem;
        line-height: 1.6;
        max-width: 32rem;
        margin-bottom: 2.5rem;
    }
    .na-btn-primary {
        background-color: {{ $theme }};
        color: #ffffff;
        padding: 0.75rem 1.5rem;
        border-radius: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        transition: transform 0.2s, box-shadow 0.2s;
        box-shadow: 0 4px 14px {{ $shadowColor }};
        border: none;
        cursor: pointer;
        width: 100%;
    }
    .na-btn-primary:hover {
        transform: translateY(-2px);
        filter: brightness(110%);
    }
    .na-btn-secondary {
        background-color: #ffffff;
        color: #374151;
        padding: 0.75rem 1.5rem;
        border-radius: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e5e7eb;
        transition: background-color 0.2s;
        cursor: pointer;
        width: 100%;
    }
    .na-btn-secondary:hover {
        background-color: #f9fafb;
    }
    .na-actions {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        width: 100%;
        max-width: 24rem;
    }
    @media (min-width: 640px) {
        .na-actions {
            flex-direction: row;
            max-width: none;
            justify-content: center;
        }
        .na-btn-primary, .na-btn-secondary {
            width: auto;
        }
    }
</style>

<div class="na-container">
    
    {{-- Icon Gembok --}}
    <div class="na-icon-box">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 2.5rem; height: 2.5rem; color: #9ca3af;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
        </svg>          
    </div>

    {{-- Judul --}}
    <h1 class="na-title">
        Akses Dibatasi
    </h1>
    
    {{-- Pesan Error --}}
    <p class="na-message">
        {{ $message ?? 'Maaf, paket membership Anda saat ini tidak mencakup akses ke fitur atau halaman ini.' }}
    </p>

    {{-- Actions --}}
    <div class="na-actions">
        
        {{-- Tombol Kembali --}}
        <a href="{{ route('student.app.home', $merchant->slug) }}" class="na-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" style="width: 1.25rem; height: 1.25rem;" viewBox="0 0 20 20" fill="currentColor">
                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
            </svg>
            Kembali ke Dashboard
        </a>

        {{-- Tombol Logout --}}
        <form action="{{ route('student.logout', $merchant->slug) }}" method="POST">
            @csrf
            <button type="submit" class="na-btn-secondary">
                Ganti Akun
            </button>
        </form>
    </div>

    {{-- Footer --}}
    <p style="margin-top: 3rem; font-size: 0.75rem; color: #9ca3af;">
        &copy; {{ date('Y') }} {{ $merchant->branding->app_name ?? $merchant->name }}
    </p>
</div>
@endsection