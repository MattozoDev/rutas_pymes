<?php

use App\Http\Middleware\AsegurarRol;
use App\Http\Middleware\AsegurarUsuarioActivo;
use App\Http\Middleware\EstablecerContextoDb;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'rol' => AsegurarRol::class,
            'activo' => AsegurarUsuarioActivo::class,
        ]);

        $middleware->web(append: [
            EstablecerContextoDb::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        $middleware->redirectUsersTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (InvalidSignatureException $excepcion, Request $request) => $request->routeIs('comprobantes.*')
            ? response()->view('comprobantes.enlace-vencido', status: 403)
            : null);
    })->create();
