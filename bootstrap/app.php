<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware()
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || $request->expectsJson()
                || ! str_contains((string) $request->header('Accept', ''), 'text/html'),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! str_starts_with((string) $request->route()?->getName(), 'api.')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            if ($exception instanceof HttpExceptionInterface) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getStatusCode() === 404 ? 'Record not found.' : $exception->getMessage(),
                ], $exception->getStatusCode());
            }

            report($exception);

            return response()->json(['success' => false, 'message' => 'An unexpected error occurred.'], 500);
        });
    })->create();

if ($envFile = getenv('LARAVEL_ENV_FILE')) {
    $app->loadEnvironmentFrom($envFile);
}

return $app;
