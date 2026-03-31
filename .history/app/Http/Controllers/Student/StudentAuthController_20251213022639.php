<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\MerchantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAuthController extends Controller
{
    public function showLogin(Request $request, Merchant $merchant)
    {
        return view('student.login', compact('merchant'));
    }

    public function login(Request $request, Merchant $merchant)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('student')->attempt($data, true)) {
            return back()->withErrors(['email' => 'Email / password salah.'])->withInput();
        }

        $request->session()->regenerate();

        $user = Auth::guard('student')->user();

        $ok = MerchantUser::query()
            ->where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->where('role', 'student')
            ->where('status', 'active')
            ->exists();

        if (! $ok) {
            Auth::guard('student')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun ini tidak terdaftar di kelas ini.'])->withInput();
        }

        return redirect("/{$merchant->slug}/app");
    }

    public function logout(Request $request, Merchant $merchant)
    {
        Auth::guard('student')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect("/{$merchant->slug}/login");
    }
}
