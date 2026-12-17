<?php

use App\Http\Middleware\NormalizeVietnameseDates;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: ['127.0.0.1', '::1'], headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(append: [NormalizeVietnameseDates::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response): Response {
            if ($response instanceof JsonResponse && $response->getStatusCode() >= 400) {
                $data = $response->getData(true);
                if (is_array($data) && is_string($data['message'] ?? null)) {
                    $message = $data['message'];
                    $data['message'] = __(
                        $response->getStatusCode() === 404 && str_starts_with($message, 'The route ')
                            ? 'Not Found'
                            : $message
                    );
                    $response->setData($data);
                }
            }

            return $response;
        });
        $exceptions->report(function (QueryException $exception): void {
            Log::error('A database operation failed.', ['sqlstate' => $exception->getCode()]);
        })->stop();
    })->create();
