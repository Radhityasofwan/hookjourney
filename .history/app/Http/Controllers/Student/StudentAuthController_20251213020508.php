<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\MerchantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAuthController extends Controller
{
    public function showLogin(Request $request, $merchant)
    {
        /** @var Merchant|null $m */
        $m = $request->route('merchant');

        return view('student.login', [
            'merchant' => $m,
        ]);
    }

    public function login(Request $request, $merchant)
    {
        /** @var Merchant $m */
        $m = $request->route('merchant');

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // ✅ LOGIN pakai guard student
        if (! Auth::guard('student')->attempt($data, true)) {
            return back()->withErrors(['email' => 'Email / password salah.']);
        }

        $request->session()->regenerate();

        $user = Auth::guard('student')->user();

        // ✅ Pastikan user adalah student pada merchant ini
        $ok = MerchantUser::query()
            ->where('merchant_id', $m->id)
            ->where('user_id', $user->id)
            ->where('role', 'student')
            ->where('status', 'active')
            ->exists();

        if (! $ok) {
            Auth::guard('student')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun ini tidak terdaftar di kelas ini.']);
        }

        return redirect("/{$m->slug}/app");
    }

    public function logout(Request $request, $merchant)
    {
        /** @var Merchant $m */
        $m = $request->route('merchant');

        Auth::guard('student')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect("/{$m->slug}/login");
    }
}
