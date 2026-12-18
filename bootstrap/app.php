<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // AuthenticateSession: signs out other sessions of an account after its password changes (see ProfileController).
        // EnsureUserIsActive: signs out a deactivated account on its next request.
        $middleware->appendToGroup('web', [
            AuthenticateSession::class,
            EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every /api error uses the same envelope with a machine-readable code.
        // Internal details (stack traces, SQL) are never sent to the client.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return match (true) {
                // 401 follows the spec from AFO-216: a bare { "message": "Unauthenticated." }.
                $e instanceof AuthenticationException => response()->json(['message' => 'Unauthenticated.'], 401),
                $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => ApiResponse::error('FORBIDDEN', 'Anda tidak memiliki akses untuk aksi ini.', 403),
                $e instanceof ValidationException => ApiResponse::error('VALIDATION_FAILED', 'Data tidak valid.', 422, $e->errors()),
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => ApiResponse::error('NOT_FOUND', 'Data tidak ditemukan.', 404),
                $e instanceof HttpExceptionInterface => ApiResponse::error('HTTP_ERROR', 'Permintaan tidak dapat diproses.', $e->getStatusCode()),
                default => ApiResponse::error('INTERNAL_ERROR', 'Terjadi kesalahan pada server.', 500),
            };
        });
    })->create();
