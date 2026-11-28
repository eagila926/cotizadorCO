<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\PrescripcionMedica;
use App\Services\GuardarFormulaMedicaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FinalizarPrescripcionController extends Controller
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

    public function guardarFormula(
        Request $request,
        string $uuid,
        GuardarFormulaMedicaService $servicio
    ) {

        $medico = $this->obtenerMedico($request);

        $userId = (int) $request->user()->id_user;

        $prescripcion = PrescripcionMedica::query()

            ->where('uuid', $uuid)

            ->where('user_id', $userId)

            ->where(
                'cedula_medico',
                $medico->cedula
            )

            ->firstOrFail();

        abort_if(
            $prescripcion->estado === 'anulada',
            409,
            'La prescripción está anulada.'
        );

        if ($prescripcion->formula_id) {

            return redirect()

                ->route(
                    'medico.prescripciones.detalle',
                    $uuid
                )

                ->with(
                    'success',
                    'La prescripción ya se encuentra confirmada.'
                );
        }

        try {

            $formula = $servicio->guardar(
                $prescripcion->id,
                $userId,
                (string) $medico->cedula
            );

            $esInstitucional = str_starts_with(
                strtoupper((string) $formula->codigo),
                'FOTHESCO.'
            );

            $mensaje = $esInstitucional

                ? 'Se ha prescrito correctamente la fórmula '
                    . $formula->codigo
                    . ' sin modificar su composición.'

                : 'Se ha registrado correctamente la nueva fórmula '
                    . $formula->codigo
                    . '.';

            return redirect()

                ->route(
                    'medico.prescripciones.detalle',
                    $uuid
                )

                ->with('success', $mensaje);

        } catch (ValidationException $e) {

            Log::warning(
                'Error al confirmar prescripción médica.',
                [
                    'prescripcion_id' =>
                        $prescripcion->id,

                    'user_id' => $userId,

                    'errores' => $e->errors(),
                ]
            );

            return redirect()

                ->route(
                    'medico.prescripciones.detalle',
                    $uuid
                )

                ->withErrors(
                    app()->environment('local')

                        ? $e->errors()

                        : [
                            'formula' =>
                                'No fue posible registrar la prescripción.',
                        ]
                );
        }
    }
}