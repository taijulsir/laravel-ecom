<?php

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'permission' => PermissionMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            [$status, $code, $message] = match (true) {
                $e instanceof ValidationException => [422, 'validation_failed', $e->getMessage()],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Authentication is required.'],
                $e instanceof AuthorizationException => [403, 'forbidden', 'This action is unauthorized.'],
                $e instanceof ModelNotFoundException => [404, 'not_found', 'Resource not found.'],
                $e instanceof TokenMismatchException => [419, 'csrf_mismatch', 'CSRF token mismatch.'],
                $e instanceof HttpExceptionInterface => [
                    $e->getStatusCode(),
                    match ($e->getStatusCode()) {
                        403 => 'forbidden',
                        404 => 'not_found',
                        405 => 'method_not_allowed',
                        409 => 'conflict',
                        419 => 'csrf_mismatch',
                        429 => 'too_many_requests',
                        default => 'http_error',
                    },
                    $e->getStatusCode() === 404 ? 'Resource not found.' : ($e->getMessage() ?: 'Request failed.'),
                ],
                default => [500, 'server_error', 'Something went wrong.'],
            };

            return response()->json(
                ['message' => $message, 'code' => $code] + ($e instanceof ValidationException ? ['errors' => $e->errors()] : []),
                $status,
                $e instanceof HttpExceptionInterface ? $e->getHeaders() : [],
            );
        });
    })->create();
