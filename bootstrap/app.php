<?php

use App\Http\Middleware\EnsureAccountUsable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai reverse proxy lokal (Caddy di VPS maupun Cloudflare Tunnel) agar URL aset & redirect tetap HTTPS.
        // Di Vercel request datang dari edge-nya, jadi Dockerfile root mengisi TRUSTED_PROXIES=*.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') === '*' ? '*' : ['127.0.0.1', '::1']);
        // Halaman pegawai/pemilik yang dibuka tanpa login diarahkan ke form masuk.
        $middleware->redirectGuestsTo('/masuk');
        // Pegawai/pemilik yang sudah login tidak perlu membuka form masuk lagi.
        $middleware->redirectUsersTo(fn ($request) => $request->user()->homeUrl());
        // Akun nonaktif langsung keluar; kata sandi sementara wajib diganti dulu.
        $middleware->web(append: [EnsureAccountUsable::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
