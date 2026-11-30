<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Services\CalculadoraCapsulasService;
use App\Services\FormulaInstitucionalService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FormulaCalculoController extends Controller
{
    private const SESSION_KEY =
        'medico.formula_borrador';

    private const SESSION_TRATAMIENTO =
        'medico.tratamiento';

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
            403,
            'Perfil médico no disponible.'
        );

        return $perfiles->first();
    }

    private function obtenerBorrador(
        Request $request,
        $medico
    ): ?array {

        $borrador = $request->session()->get(
            self::SESSION_KEY
        );

        if (
            !is_array($borrador)
            || empty($borrador['items'])
        ) {
            return null;
        }

        abort_unless(

            (string) ($borrador['user_id'] ?? '')
                === (string) $request->user()->id_user

            &&

            (string) ($borrador['cedula_medico'] ?? '')
                === (string) $medico->cedula,

            403
        );

        return $borrador;
    }

    private function resolverResultado(
        array $borrador,
        CalculadoraCapsulasService $calculadora,
        FormulaInstitucionalService $institucional
    ): array {

        return $institucional->resolverTratamiento(

            !empty($borrador['formula_original_id'])

                ? (int) $borrador['formula_original_id']

                : null,

            $borrador['items'],

            $calculadora
        );
    }

    public function index(
        Request $request,
        CalculadoraCapsulasService $calculadora,
        FormulaInstitucionalService $institucional
    ) {

        $medico = $this->obtenerMedico($request);

        $borrador = $this->obtenerBorrador(
            $request,
            $medico
        );

        if (!$borrador) {

            return redirect()
                ->route('medico.formulas.crear')
                ->with(
                    'error',
                    'Primero debe configurar una fórmula.'
                );
        }

        $tratamiento = $request->session()->get(
            self::SESSION_TRATAMIENTO,
            []
        );

        $hash = hash(
            'sha256',
            serialize($borrador)
        );

        if (
            ($tratamiento['borrador_hash'] ?? null)
                !== $hash
        ) {
            $tratamiento = [];
        }

        $resultado = $this->resolverResultado(
            $borrador,
            $calculadora,
            $institucional
        );

        return response()
            ->view('medico.formulas.posologia', [

                'medico' => $medico,

                'nombreFormula' =>
                    $borrador['nombre'],

                'codigoOriginal' =>
                    $borrador['codigo_original'] ?? null,

                'formulaOriginalId' =>
                    $borrador['formula_original_id'] ?? null,

                'items' => collect($borrador['items'])

                    ->map(fn ($item) => [
                        'nombre' =>
                            $item['nombre']
                            ?? $item['activo']
                            ?? '',

                        'cantidad' =>
                            $item['cantidad'],

                        'unidad' =>
                            $item['unidad'],
                    ])

                    ->all(),

                'resumen' =>
                    $this->resumenMedico($resultado),

                'dias' => 30,

                'errorCalculo' => null,

                'posologia' =>
                    $this->generarPosologia($resultado),

                'indicaciones' =>
                    $tratamiento['indicaciones'] ?? '',

            ])
            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }

    public function guardar(
        Request $request,
        CalculadoraCapsulasService $calculadora,
        FormulaInstitucionalService $institucional
    ) {

        $medico = $this->obtenerMedico($request);

        $borrador = $this->obtenerBorrador(
            $request,
            $medico
        );

        abort_unless(
            $borrador,
            409,
            'No existe una composición guardada.'
        );

        $data = $request->validate([
            'indicaciones' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        /*
         * Si es institucional sin modificaciones,
         * obtiene el tratamiento existente.
         */

        $resultado = $this->resolverResultado(
            $borrador,
            $calculadora,
            $institucional
        );

        $request->session()->put(
            self::SESSION_TRATAMIENTO,
            [

                'user_id' =>
                    $request->user()->id_user,

                'cedula_medico' =>
                    $medico->cedula,

                'borrador_hash' => hash(
                    'sha256',
                    serialize($borrador)
                ),

                'dias_tratamiento' => 30,

                'capsula_solicitada' => 'auto',

                'capsula_elegida' =>
                    $resultado['capsula_elegida'] ?? null,

                'capsulas_diarias' =>
                    $resultado['capsulas_diarias'],

                'total_capsulas' =>
                    $resultado['total_capsulas'],

                'posologia' =>
                    $this->generarPosologia($resultado),

                'indicaciones' =>
                    trim($data['indicaciones'] ?? ''),

                'calculo_interno' => $resultado,

                'estado' => 'preliminar',

                'actualizado_at' =>
                    now()->toDateTimeString(),
            ]
        );

        return response()->json([

            'success' => true,

            'message' =>
                'Tratamiento guardado correctamente.',

            'resultado' =>
                $this->resumenMedico($resultado),

            'redirect' =>
                route('medico.prescripciones.crear'),

        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }

    private function generarPosologia(
        array $resultado
    ): string {

        $capsulas = (int) $resultado['capsulas_diarias'];

        $unidad = $capsulas === 1
            ? 'cápsula'
            : 'cápsulas';

        return "{$capsulas} {$unidad} al día durante 30 días.";
    }

    private function resumenMedico(
        array $resultado
    ): array {

        return [
            'dias_tratamiento' => 30,

            'capsulas_diarias' =>
                $resultado['capsulas_diarias'],

            'total_capsulas' =>
                $resultado['total_capsulas'],

            'posologia' =>
                $this->generarPosologia($resultado),

            'calculo_preliminar' =>
                $resultado['calculo_preliminar'] ?? false,
        ];
    }
}