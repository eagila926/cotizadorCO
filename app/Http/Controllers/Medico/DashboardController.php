<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isMedico() && $user->isActivo(),
            403
        );

        // Buscar el perfil profesional por correo.
        // No seleccionar arbitrariamente un médico
        // cuando existen coincidencias duplicadas.
        $perfiles = $user->perfilMedico()
            ->limit(2)
            ->get();

        $medico = $perfiles->count() === 1
            ? $perfiles->first()
            : null;

        $perfilDuplicado = $perfiles->count() > 1;

        return view(
            'medico.dashboard',
            compact('user', 'medico', 'perfilDuplicado')
        );
    }
}