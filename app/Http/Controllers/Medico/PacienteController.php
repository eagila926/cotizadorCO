<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\PacienteMedico;
use Illuminate\Http\Request;

class PacienteController extends Controller
{
    public function buscar(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->isMedico()
            && $user->isActivo(),
            403
        );

        abort_unless(
            $user->perfilMedico()
                ->limit(2)
                ->get()
                ->count() === 1,
            403
        );

        /*
         * Validar datos de búsqueda.
         */

        $data = $request->validate([

            'tipo_identificacion' => [
                'required',
                'in:CC,CE,TI,RC,PA',
            ],

            'identificacion' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9-]+$/',
            ],

        ]);

        $identificacion = mb_strtoupper(
            trim($data['identificacion'])
        );

        /*
         * Buscar únicamente pacientes registrados
         * por el médico autenticado.
         */

        $paciente = PacienteMedico::query()

            ->where('user_id', $user->id_user)

            ->where(
                'tipo_identificacion',
                $data['tipo_identificacion']
            )

            ->where(
                'identificacion',
                $identificacion
            )

            ->first([

                'tipo_identificacion',
                'identificacion',
                'nombres',
                'apellidos',
                'fecha_nacimiento',
                'direccion',
                'telefono',

            ]);

        return response()->json([

            'encontrado' => $paciente !== null,

            'paciente' => $paciente
                ? [

                    'tipo_identificacion' =>
                        $paciente->tipo_identificacion,

                    'identificacion' =>
                        $paciente->identificacion,

                    'nombres' =>
                        $paciente->nombres,

                    'apellidos' =>
                        $paciente->apellidos,

                    'fecha_nacimiento' =>
                        $paciente->fecha_nacimiento?->format('Y-m-d'),

                    'edad' =>
                        $paciente->edad,

                    'direccion' =>
                        $paciente->direccion,

                    'telefono' =>
                        $paciente->telefono,

                ]
                : null,

        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}