<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\UseCases\Auth\Exceptions\TooManyLoginAttemptsException;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias(['active' => EnsureUserIsActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API のエラーは { "message": "..." } の形式にそろえる（422 は Laravel 標準の message + errors）
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (AuthenticationException $e) => response()->json(
            ['message' => 'ログインしてください'],
            401,
        ));

        $exceptions->render(fn (TooManyLoginAttemptsException $e) => response()->json(
            ['message' => $e->getMessage()],
            429,
        ));

        $exceptions->render(fn (ConflictException $e) => response()->json(
            ['message' => $e->getMessage()],
            409,
        ));

        // 項目に結び付かない業務エラーは `errors` を省く（docs/api/crm.md）
        $exceptions->render(fn (BusinessRuleException $e) => response()->json(
            $e->errors() === []
                ? ['message' => $e->getMessage()]
                : ['message' => $e->getMessage(), 'errors' => $e->errors()],
            422,
        ));

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $message = match ($e->getStatusCode()) {
                403 => 'この操作を行う権限がありません',
                404 => '対象が見つかりません',
                409 => $e->getMessage() !== '' ? $e->getMessage() : 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください',
                default => null,
            };

            if ($message === null || ! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => $message], $e->getStatusCode());
        });
    })->create();
