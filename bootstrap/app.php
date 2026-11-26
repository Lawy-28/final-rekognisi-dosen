<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);

        $middleware->web(append: [
            \App\Http\Middleware\SingleSessionMiddleware::class,
            \App\Http\Middleware\EnforceSuperAdminIsolationMiddleware::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'mode' => \App\Http\Middleware\EnsureActiveModeMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            // Jangan cegat validasi form, autentikasi, maupun status error 4xx (403, 404, 419, 422, 429)
            if ($e instanceof ValidationException ||
                $e instanceof AuthenticationException ||
                ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500)) {
                return null;
            }

            // Hasilkan ID Kejadian (Incident ID) unik untuk pelacakan internal di log
            $incidentId = 'INC-' . date('Ymd') . '-' . strtoupper(Str::random(6));

            Log::error("Internal Server Error [{$incidentId}]: " . $e->getMessage(), [
                'incident_id' => $incidentId,
                'url'         => $request->fullUrl(),
                'method'      => $request->method(),
                'ip'          => $request->ip(),
                'exception'   => get_class($e),
                'file'        => $e->getFile(),
                'line'        => $e->getLine(),
            ]);

            // Tampilkan pesan error umum dengan ID kejadian jika APP_DEBUG=false (produksi) atau rute pengujian error
            if (!config('app.debug') || $request->is('test-500-error') || $request->has('preview_error')) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'message'     => 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi.',
                        'incident_id' => $incidentId,
                    ], 500);
                }

                return response()->view('errors.500', [
                    'incidentId' => $incidentId,
                    'message'    => 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi.',
                ], 500);
            }

            return null;
        });
    })->create();
