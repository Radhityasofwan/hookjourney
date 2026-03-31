@extends('student.app.layout')

@section('title', 'Akses Dibatasi')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#4f46e5';
@endphp

<div class="flex flex-col items-center justify-center min-h-[75vh] px-6 text-center" style="--theme: {{ $theme }};">
    
    {{-- 1. Icon Illustration (Modern Box) --}}
    <div class="w-24 h-24 bg-slate-50 rounded-[32px] flex items-center justify-center mb-6 shadow-[0_8px_30px_rgba(0,0,0,0.04)] border border-slate-100">
        <x-heroicon-s-lock-closed class="w-10 h-10 text-slate-300" />
    </div>

    {{-- 2. Typography --}}
    <h1 class="text-[22px] font-black text-slate-900 mb-2 leading-tight tracking-tight">
        Akses Dibatasi
    </h1>
    
    <p class="text-[13px] text-slate-500 font-medium leading-relaxed max-w-[280px] mb-10">
        {{ $message ?? 'Maaf, paket membership Anda saat ini tidak mencakup akses ke fitur atau halaman ini.' }}
    </p>

    {{-- 3. Actions --}}
    <div class="w-full max-w-[320px] space-y-3">
        
        {{-- Tombol Kembali --}}
        <a href="{{ route('student.app.home', $merchant->slug) }}" wire:navigate
           class="flex items-center justify-center gap-2 w-full py-3.5 rounded-[22px] bg-[var(--theme)] text-white text-[13px] font-bold shadow-lg shadow-indigo-500/20 active:scale-[0.96] transition-transform">
            <x-heroicon-s-arrow-left class="w-4 h-4" />
            Kembali ke Dashboard
        </a>

        {{-- Tombol Logout --}}
        <form action="{{ route('student.logout', $merchant->slug) }}" method="POST">
            @csrf
            <button type="submit" 
                class="w-full py-3.5 rounded-[22px] bg-white border border-slate-200 text-slate-600 text-[13px] font-bold active:scale-[0.96] transition-transform hover:bg-slate-50">
                Ganti Akun
            </button>
        </form>
    </div>

    {{-- 4. Footer Brand --}}
    <div class="mt-12 text-[10px] font-bold text-slate-300 uppercase tracking-widest">
        &copy; {{ date('Y') }} {{ $branding->app_name ?? $merchant->name }}
    </div>

</div>
@endsection