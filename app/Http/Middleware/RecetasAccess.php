<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class RecetasAccess
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        $rolesPermitidos = [
            User::ROLE_ADMIN,
            User::ROLE_VISITADOR,
            User::ROLE_DISTRIBUIDOR,
            User::ROLE_CALL,
            User::ROLE_LABORATORIO,
        ];

        abort_unless(
            $user
            && $user->isActivo()
            && in_array($user->rol, $rolesPermitidos, true),
            403,
            'No tienes permisos para acceder a Recetas.'
        );

        return $next($request);
    }
}