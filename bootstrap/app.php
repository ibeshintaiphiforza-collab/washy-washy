<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias role dipakai di route: ->middleware('role:admin')
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Di produksi aplikasi berjalan di belakang load balancer platform
        // (Railway/Render). Tanpa ini Laravel mengira koneksinya HTTP biasa,
        // sehingga URL yang di-generate memakai http:// dan cookie aman
        // tidak ikut terkirim.
        //
        // Catatan: jangan pakai app()->environment() di sini — container
        // belum siap saat closure ini dijalankan.
        if (($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') === 'production') {
            $middleware->trustProxies(at: '*');
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pengguna yang belum login diarahkan ke halaman login.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson(),
        );
    })->create();
