<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureOtpIsVerified;
use App\Http\Middleware\TrackVisitor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Ngrok/tunnel: percayai semua proxy agar scheme HTTPS terdeteksi
        // dan route()/asset() tidak menghasilkan URL http (mixed content).
        $middleware->trustProxies(at: '*');

        // Monitoring pengunjung unik (IP + tanggal) untuk semua halaman web.
        $middleware->web(append: [
            TrackVisitor::class,
        ]);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'otp.verified' => EnsureOtpIsVerified::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/payments/midtrans-notification',
            'api/payments/midtrans/callback',
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
