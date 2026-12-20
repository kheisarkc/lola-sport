<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * UC-05: login pegawai dan pemilik.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], attributes: ['password' => 'kata sandi']);

        $credentials['email'] = strtolower($credentials['email']);
        if (! Auth::attempt($credentials)) {
            return back()->onlyInput('email')->withErrors(['email' => 'Email atau kata sandi salah.']);
        }
        /** @var User $user */
        $user = $request->user();
        if (! $user->active) {
            Auth::logout();

            return back()->onlyInput('email')->withErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi pemilik Lola Sport.']);
        }
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');

        if ($user->must_change_password) {
            return redirect()->route('account.edit')
                ->with('warning', 'Kamu masuk dengan kata sandi sementara. Buat kata sandi baru dulu.');
        }

        // Tombol Kembali setelah keluar bisa menyimpan halaman milik peran sebelumnya.
        // Pertahankan tautan dan filter hanya untuk panel sendiri atau Akun saya.
        $home = $user->homeUrl();
        if (is_string($intended)) {
            $page = Str::before($intended, '?');
            if ($page === route('account.edit') || $page === $home || str_starts_with($page, $home.'/')) {
                return redirect()->to($intended);
            }
        }

        return redirect()->to($user->isStaff() && Payment::waitingCount() > 0
            ? route('staff.payments.index')
            : $home);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
