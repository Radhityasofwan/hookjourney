<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StudentProfileController extends Controller
{
    public function edit(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        return view('student.profile.edit', compact('merchant', 'user'));
    }

    public function update(Request $request, Merchant $merchant)
    {
        $user = Auth::guard('student')->user();
        abort_unless($user, 401);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'], // Format: 628...
            'show_whatsapp' => ['nullable', 'string'], // Checkbox value
            'avatar' => ['nullable', 'image', 'max:2048'], // Max 2MB
        ]);

        $user->name = $request->name;
        
        // Simpan nomor WA (Sanitize basic)
        $wa = $request->whatsapp_number;
        if ($wa) {
            $wa = preg_replace('/[^0-9]/', '', $wa); // Hapus karakter non-angka
            // Pastikan format 62 (opsional, tergantung preferensi)
            if (str_starts_with($wa, '08')) {
                $wa = '62' . substr($wa, 1);
            }
        }
        $user->whatsapp_number = $wa;

        // Checkbox: jika dicentang nilainya "on" atau "1", jika tidak dikirim null
        $user->show_whatsapp = $request->has('show_whatsapp');

        // Handle Avatar Upload
        if ($request->hasFile('avatar')) {
            // Hapus avatar lama jika ada (dan bukan default ui-avatars)
            if ($user->avatar_url && Storage::disk('public')->exists($user->avatar_url)) {
                Storage::disk('public')->delete($user->avatar_url);
            }

            // Simpan yang baru
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar_url = $path;
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}