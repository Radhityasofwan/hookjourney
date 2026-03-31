@extends('student.app.layout')

@section('content')
@php
    $branding = $merchant->branding ?? null;
    $theme = $branding?->theme_color ?: '#111827';
@endphp

<style>
    :root { --primary: {{ $theme }}; }
    .profile-container { max-width: 600px; margin: 0 auto; padding-bottom: 4rem; }
    .card { background: #fff; border-radius: 1rem; border: 1px solid #e5e7eb; overflow: hidden; }
    .card-header { padding: 1.5rem; border-bottom: 1px solid #f3f4f6; background: #f9fafb; display: flex; align-items: center; justify-content: space-between; }
    .card-body { padding: 2rem; }
    
    .form-group { margin-bottom: 1.5rem; }
    .form-label { display: block; font-weight: 600; font-size: 0.9rem; color: #374151; margin-bottom: 0.5rem; }
    .form-input { width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 0.95rem; }
    .form-input:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 2px rgba(0,0,0,0.05); }
    
    .avatar-preview { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #e5e7eb; margin-bottom: 1rem; }
    
    .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer; border: none; font-size: 0.9rem; text-decoration: none; }
    .btn-primary { background-color: var(--primary); color: #fff; width: 100%; }
    .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #374151; font-size: 0.85rem; padding: 0.5rem 1rem; }

    .toggle-wrapper { display: flex; align-items: center; gap: 0.75rem; margin-top: 0.5rem; }
    .toggle-checkbox { width: 1.25rem; height: 1.25rem; accent-color: var(--primary); cursor: pointer; }
    .toggle-label { font-size: 0.9rem; color: #4b5563; cursor: pointer; }
</style>

<div class="profile-container">
    {{-- Back Button --}}
    <div style="margin-bottom: 1.5rem;">
        <a href="{{ route('student.app.home', $merchant->slug) }}" class="btn-outline">&larr; Kembali ke Home</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h1 style="margin:0; font-size:1.25rem; font-weight:700;">Edit Profil</h1>
        </div>

        <div class="card-body">
            @if(session('success'))
                <div style="background: #ecfdf5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; border: 1px solid #a7f3d0;">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('student.profile.update', $merchant->slug) }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- Avatar --}}
                <div class="form-group" style="text-align: center;">
                    @php
                        $avatar = $user->avatar_url 
                            ? \Illuminate\Support\Facades\Storage::url($user->avatar_url) 
                            : 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=random';
                    @endphp
                    <img src="{{ $avatar }}" class="avatar-preview" id="avatarPreview">
                    <br>
                    <label for="avatar" style="cursor: pointer; color: var(--primary); font-weight: 600; font-size: 0.9rem;">
                        Ubah Foto
                        <input type="file" name="avatar" id="avatar" style="display: none;" accept="image/*" onchange="previewImage(this)">
                    </label>
                </div>

                {{-- Nama --}}
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-input" value="{{ old('name', $user->name) }}" required>
                </div>

                {{-- Email (Readonly) --}}
                <div class="form-group">
                    <label class="form-label">Email (Tidak dapat diubah)</label>
                    <input type="email" class="form-input" value="{{ $user->email }}" readonly style="background: #f9fafb; color: #6b7280;">
                </div>

                {{-- WhatsApp --}}
                <div class="form-group">
                    <label class="form-label">Nomor WhatsApp</label>
                    <input type="text" name="whatsapp_number" class="form-input" value="{{ old('whatsapp_number', $user->whatsapp_number) }}" placeholder="Contoh: 08123456789">
                    
                    <div class="toggle-wrapper">
                        <input type="checkbox" name="show_whatsapp" id="show_whatsapp" class="toggle-checkbox" {{ $user->show_whatsapp ? 'checked' : '' }}>
                        <label for="show_whatsapp" class="toggle-label">
                            Tampilkan nomor WA di diskusi agar siswa lain bisa menghubungi saya.
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>

<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endsection