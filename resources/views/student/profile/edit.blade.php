@extends('student.app.layout')

@section('title', 'Edit Profil')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#4f46e5';
    // Fallback avatar
    $avatarUrl = $user->avatar_url 
        ? \Illuminate\Support\Facades\Storage::url($user->avatar_url) 
        : 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=random&color=fff';
@endphp

{{-- Page Container --}}
<div class="pb-32 relative min-h-screen bg-slate-50" style="--theme: {{ $theme }};">

    {{-- 1. STICKY HEADER (Glassmorphism) --}}
    <div class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-slate-200/60 shadow-sm transition-all duration-300">
        <div class="px-6 py-4 flex items-center justify-between">
            <a href="{{ route('student.app.home', $merchant->slug) }}" wire:navigate class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-slate-100 active:scale-90 transition-all text-slate-600 -ml-2">
                <x-heroicon-s-arrow-left class="w-6 h-6" />
            </a>
            <h1 class="text-[16px] font-black text-slate-900 leading-tight">Edit Profil</h1>
            <div class="w-8"></div> {{-- Spacer --}}
        </div>
    </div>

    {{-- 2. MAIN FORM --}}
    <div class="px-6 mt-6 animate-[fadeIn_0.3s_ease-out]">
        
        <form action="{{ route('student.profile.update', $merchant->slug) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Avatar Upload (Center) --}}
            <div class="flex flex-col items-center">
                <div class="relative group">
                    <div class="w-28 h-28 rounded-full p-1 border-2 border-dashed border-slate-300 group-hover:border-[var(--theme)] transition-colors">
                        <img src="{{ $avatarUrl }}" id="avatarPreview" class="w-full h-full rounded-full object-cover shadow-sm bg-slate-100">
                    </div>
                    
                    {{-- Camera Icon Overlay --}}
                    <label for="avatar" class="absolute bottom-0 right-0 bg-[var(--theme)] text-white p-2.5 rounded-full shadow-lg cursor-pointer active:scale-90 transition-transform hover:shadow-xl hover:bg-indigo-600">
                        <x-heroicon-s-camera class="w-5 h-5" />
                        <input type="file" name="avatar" id="avatar" class="hidden" accept="image/*" onchange="previewImage(this)">
                    </label>
                </div>
                <p class="mt-3 text-[12px] font-medium text-slate-400">Ketuk ikon kamera untuk ubah foto</p>
            </div>

            {{-- Input Fields --}}
            <div class="bg-white p-6 rounded-[32px] shadow-sm border border-slate-100 space-y-5">
                
                {{-- Nama --}}
                <div class="space-y-1.5">
                    <label class="text-[12px] font-bold text-slate-500 uppercase tracking-wider ml-1">Nama Lengkap</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <x-heroicon-s-user class="w-5 h-5 text-slate-300" />
                        </div>
                        {{-- FIX: Hapus focus:ring-2, ganti dengan focus:ring-0 --}}
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-[20px] text-slate-800 text-sm font-bold focus:outline-none focus:ring-0 focus:border-[var(--theme)] focus:bg-white transition-all placeholder:text-slate-300">
                    </div>
                </div>

                {{-- Email (Readonly) --}}
                <div class="space-y-1.5 opacity-60">
                    <label class="text-[12px] font-bold text-slate-500 uppercase tracking-wider ml-1">Email (Terkunci)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <x-heroicon-s-envelope class="w-5 h-5 text-slate-400" />
                        </div>
                        <input type="email" value="{{ $user->email }}" readonly
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-100 border border-slate-200 rounded-[20px] text-slate-500 text-sm font-medium cursor-not-allowed select-none focus:ring-0">
                        <x-heroicon-s-lock-closed class="w-4 h-4 text-slate-400 absolute right-4 top-1/2 -translate-y-1/2" />
                    </div>
                </div>

                {{-- WhatsApp --}}
                <div class="space-y-1.5">
                    <label class="text-[12px] font-bold text-slate-500 uppercase tracking-wider ml-1">WhatsApp</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <x-heroicon-s-phone class="w-5 h-5 text-slate-300" />
                        </div>
                        {{-- FIX: Hapus focus:ring-2, ganti dengan focus:ring-0 --}}
                        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $user->whatsapp_number) }}" placeholder="Contoh: 0812..."
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-[20px] text-slate-800 text-sm font-bold focus:outline-none focus:ring-0 focus:border-[var(--theme)] focus:bg-white transition-all placeholder:text-slate-300">
                    </div>
                    
                    {{-- Toggle Visibility --}}
                    <label class="flex items-center gap-3 mt-3 p-3 bg-indigo-50/50 rounded-[16px] cursor-pointer active:bg-indigo-50 transition-colors border border-transparent hover:border-indigo-100">
                        <div class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="show_whatsapp" class="sr-only peer" {{ $user->show_whatsapp ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[var(--theme)]"></div>
                        </div>
                        <span class="text-[11px] font-medium text-slate-600 leading-snug select-none">
                            Tampilkan WA di profil agar siswa lain bisa menghubungi saya.
                        </span>
                    </label>
                </div>

            </div>

            {{-- Submit Button --}}
            <button type="submit" class="w-full py-4 rounded-[24px] bg-[var(--theme)] text-white font-bold text-[14px] shadow-xl shadow-indigo-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2 hover:shadow-indigo-500/40">
                <x-heroicon-s-check-circle class="w-5 h-5" />
                Simpan Perubahan
            </button>

        </form>
    </div>

    {{-- TOAST NOTIFICATION --}}
    <div id="toast" class="fixed top-24 left-1/2 -translate-x-1/2 z-[100] transition-all duration-300 opacity-0 translate-y-[-20px] pointer-events-none w-auto max-w-[300px]">
        <div id="toastInner" class="bg-slate-900/90 backdrop-blur-md text-white px-5 py-3 rounded-2xl shadow-2xl text-xs font-bold flex items-center justify-center gap-2 text-center">
            <span id="toastMsg">Notification</span>
        </div>
    </div>

</div>

<script>
    // 1. IMAGE PREVIEW
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // 2. TOAST SYSTEM (Auto show if session exists)
    document.addEventListener('DOMContentLoaded', () => {
        const successMsg = "{{ session('success') }}";
        if(successMsg) {
            showToast(successMsg, 'ok');
        }
    });

    function showToast(msg, type = 'info') {
        const toast = document.getElementById('toast');
        const inner = document.getElementById('toastInner');
        const msgEl = document.getElementById('toastMsg');
        
        if (!toast) return;

        msgEl.innerText = msg;
        
        // Colors
        inner.className = `backdrop-blur-md px-5 py-3 rounded-2xl shadow-2xl text-xs font-bold flex items-center justify-center gap-2 text-center transition-colors ${
            type === 'ok' ? 'bg-emerald-600/95 text-white' : 'bg-slate-900/90 text-white'
        }`;

        toast.classList.remove('opacity-0', 'translate-y-[-20px]');
        toast.classList.add('opacity-100', 'translate-y-0');

        setTimeout(() => {
            toast.classList.remove('opacity-100', 'translate-y-0');
            toast.classList.add('opacity-0', 'translate-y-[-20px]');
        }, 3000);
    }
</script>
@endsection