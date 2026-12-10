<?php

use App\Http\Middleware\EnsureAccountNotFrozen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo('/account');
        $middleware->alias(['not-frozen' => EnsureAccountNotFrozen::class]);
        // Alguns clients chamam /login.php (sem token CSRF); mesma rota do web service.
        $middleware->validateCsrfTokens(except: ['login.php', 'stripe/webhook']);
        // Avisos do topo que o jogador fechou: gravado pelo app.js (sem criptografia), só chaves "id-versão".
        $middleware->encryptCookies(except: ['dismissed_notices']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
