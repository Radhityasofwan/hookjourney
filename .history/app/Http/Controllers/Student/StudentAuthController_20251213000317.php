<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MerchantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAuthController extends Controller
{
    public function showLogin(Request $request, $merchant)
    {
        return view('student.login', ['merchant' => $request->route('merchant')]);
    }

    public function login(Request $request, $merchant)
    {
        $merchant = $request->route('merchant');

        $data = $request->validate([
            'email' => ['required','email'],
            'password' => ['required','string'],
        ]);

        if (! Auth::attempt($data, true)) {
            return back()->withErrors(['email' => 'Email / password salah.']);
        }

        $request->session()->regenerate();

        // ✅ Pastikan user adalah student pada merchant ini
        $user = $request->user();
        $ok = MerchantUser::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->where('role', 'student')
            ->where('status', 'active')
            ->exists();

        if (! $ok) {
            Auth::logout();
            return back()->withErrors(['email' => 'Akun ini tidak terdaftar di kelas ini.']);
        }

        return redirect("/{$merchant->slug}/app");
    }

    public function logout(Request $request, $merchant)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $slug = $request->route('merchant')->slug;
        return redirect("/{$slug}/login");
    }
}
