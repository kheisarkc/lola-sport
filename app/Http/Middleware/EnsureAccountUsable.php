<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dijalankan di setiap permintaan web yang sudah login:
 * - akun yang dinonaktifkan pemilik langsung keluar, walau masih login di HP lain;
 * - akun dengan kata sandi sementara diarahkan ke Akun saya sampai kata sandinya diganti.
 */
class EnsureAccountUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        if (! $user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi pemilik Lola Sport.']);
        }

        if ($user->must_change_password && ! $request->routeIs('account.*', 'logout')) {
            return redirect()->route('account.edit')
                ->with('warning', 'Ganti kata sandi sementara dulu sebelum mulai bekerja.');
        }

        return $next($request);
    }
}
