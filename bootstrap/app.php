<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\PrivatePublicWhatsApp;
use App\Http\Middleware\ValidateGoogleTwoFactorChallenge;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureAccountIsActive::class, ValidateGoogleTwoFactorChallenge::class, PrivatePublicWhatsApp::class]);
        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([PostTooLargeException::class]);
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

            return $request->expectsJson()
                ? response()->json(['message' => 'Ukuran permintaan melebihi batas unggahan server. Gunakan berkas sesuai batas formulir atau hubungi LPKA.'], 413, $headers)
                : response()->view('errors.413', [], 413, $headers);
        });
        $exceptions->dontFlash(['receipt_secret', 'api_key']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
