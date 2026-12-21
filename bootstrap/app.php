<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $sesiBerakhir = fn () => response()->json(['code' => 405, 'message' => 'Sesi telah berakhir'], 405);

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($sesiBerakhir) {
            return $request->expectsJson() ? $sesiBerakhir() : null;
        });
        $exceptions->render(function (HttpException $e, Request $request) use ($sesiBerakhir) {
            return $e->getStatusCode() === 419 && $request->expectsJson() ? $sesiBerakhir() : null;
        });
    })->create();
