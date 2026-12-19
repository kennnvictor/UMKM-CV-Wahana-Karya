<?php

use App\Http\Middleware\EnsureStaff;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel's global HandleCors middleware reads config/cors.php.
        $middleware->alias(['staff' => EnsureStaff::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/v1/*')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                $response = response()->json([
                    'status' => 'error',
                    'code' => 'validation_error',
                    'message' => 'Validation failed.',
                    'errors' => $exception->errors(),
                ], 422);

                if ($request->is('api/v1/auth/*')) {
                    $response->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
                    $response->header('Pragma', 'no-cache');
                }

                return $response;
            }

            $status = match (true) {
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            $code = match ($status) {
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                429 => 'rate_limit_exceeded',
                default => 'internal_server_error',
            };
            $message = match ($status) {
                401 => 'Autentikasi diperlukan atau kredensial tidak valid.',
                403 => 'Anda tidak memiliki akses.',
                404 => 'Resource not found.',
                429 => $request->is('api/v1/auth/login')
                    ? 'Terlalu banyak percobaan. Silakan coba kembali.'
                    : 'Too many requests. Please try again later.',
                default => 'An unexpected error occurred.',
            };
            if ($request->is('api/v1/auth/login') && $status === 429) {
                $code = 'too_many_requests';
            }

            if ($status >= 500) {
                report($exception);
                $status = 500;
            }

            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

            $response = response()->json([
                'status' => 'error',
                'code' => $code,
                'message' => $message,
            ], $status, $headers);

            if ($request->is('api/v1/auth/*')) {
                $response->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
                $response->header('Pragma', 'no-cache');
            }

            return $response;
        });
    })->create();
