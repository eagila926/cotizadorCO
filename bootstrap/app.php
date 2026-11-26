<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->alias([
            'activos' => \App\Http\Middleware\ActivosAccess::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'usuarios' => \App\Http\Middleware\UsuariosAccess::class,
            'medico.restriction' =>
                \App\Http\Middleware\MedicoRestriction::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\MedicoRestriction::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();

// Mantener configuración existente para DomPDF.
$app->usePublicPath($app->basePath('public'));

return $app;