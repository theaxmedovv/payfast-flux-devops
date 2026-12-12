<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\ApiTokenAuth;
use App\Support\ApiError;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'api/v1',
        then: function (): void {
            // /health va boshqa tokensiz sahifalar: sessiya va cookie'siz.
            Route::group([], base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.token' => ApiTokenAuth::class,
        ]);

        // Token route-model binding'dan oldin tekshiriladi: tokensiz so'rov mavjud bo'lmagan ID uchun ham 401 oladi.
        $middleware->prependToGroup('api', ApiTokenAuth::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Xizmat faqat JSON qaytaradi; HTML xato sahifasi va stack trace yo'q (NFR-8, D-09).
        $exceptions->shouldRenderJsonWhen(fn () => true);
        $exceptions->dontReport([BusinessRuleException::class]);
        $exceptions->render(fn (Throwable $e) => ApiError::fromThrowable($e));
    })->create();
