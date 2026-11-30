<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\PrescripcionMedica;
use Illuminate\Http\Request;

class HistorialController extends Controller
{
    private function obtenerMedico(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->isMedico()
            && $user->isActivo(),
            403
        );

        $perfiles = $user->perfilMedico()
            ->limit(2)
            ->get();

        abort_unless(
            $perfiles->count() === 1,
            403
        );

        return $perfiles->first();
    }

    private function consulta(Request $request)
    {
        $medico = $this->obtenerMedico($request);

        return PrescripcionMedica::query()

            ->where(
                'user_id',
                $request->user()->id_user
            )

            ->where(
                'cedula_medico',
                $medico->cedula
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Historial de prescripciones
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $data = $request->validate([

            'q' => [
                'nullable',
                'string',
                'max:100',
            ],

            'estado' => [
                'nullable',
                'in:borrador,emitida,anulada',
            ],

        ]);

        $q = trim($data['q'] ?? '');

        $estado = $data['estado'] ?? '';

        $prescripciones = $this->consulta($request)

            ->when($q !== '', function ($query) use ($q) {

                $query->where(function ($sub) use ($q) {

                    $sub->where(
                        'nombre_formula',
                        'like',
                        "%{$q}%"
                    )

                    ->orWhere(
                        'codigo_formula',
                        'like',
                        "%{$q}%"
                    )

                    ->orWhere(
                        'datos_paciente->nombres',
                        'like',
                        "%{$q}%"
                    )

                    ->orWhere(
                        'datos_paciente->apellidos',
                        'like',
                        "%{$q}%"
                    )

                    ->orWhere(
                        'datos_paciente->identificacion',
                        'like',
                        "%{$q}%"
                    );

                });
            })

            ->when(
                $estado !== '',
                fn ($query) =>
                    $query->where('estado', $estado)
            )

            ->select([
                'id',
                'uuid',
                'formula_id',
                'nombre_formula',
                'codigo_formula',
                'datos_paciente',
                'capsulas_diarias',
                'total_capsulas',
                'estado',
                'created_at',
            ])

            ->orderByDesc('id')

            ->paginate(15)

            ->withQueryString();

        return response()

            ->view('medico.prescripciones.historial', [

                'prescripciones' => $prescripciones,

                'q' => $q,

                'estado' => $estado,

            ])

            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Detalle de una prescripción
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        string $uuid
    ) {

        $prescripcion = $this->consulta($request)

            ->where('uuid', $uuid)

            ->select([
                'uuid',
                'formula_id',
                'formula_origen_id',
                'nombre_formula',
                'codigo_formula',
                'nombre_medico',
                'ciudad_prescripcion',
                'datos_paciente',
                'composicion',
                'dias_tratamiento',
                'capsulas_diarias',
                'total_capsulas',
                'posologia',
                'indicaciones',
                'estado',
                'created_at',
                'emitida_at',
            ])

            ->firstOrFail();

        return response()

            ->view('medico.prescripciones.detalle', [

                'prescripcion' => $prescripcion,

            ])

            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }
}