<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MedicoRestriction
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        // Las rutas públicas mantienen su comportamiento.
        if (!$user) {
            return $next($request);
        }

        // Impedir el acceso a usuarios desactivados.
        if (!$user->isActivo()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(401, 'Usuario inactivo.');
            }

            return redirect()->route('login');
        }

        // Los demás roles conservan sus permisos actuales.
        if (!$user->isMedico()) {
            return $next($request);
        }

        // Permitir el acceso únicamente al módulo médico.
        if ($request->routeIs('medico.*', 'logout')) {
            return $next($request);
        }

        // Redireccionar el inicio al dashboard médico.
        if ($request->routeIs('home')) {
            return redirect()->route('medico.dashboard');
        }

        // Bloquear cualquier otra ruta.
        abort(
            403,
            'No tienes permisos para acceder a esta sección.'
        );
    }
}