<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\FormulaItem;
use App\Models\PrescripcionMedica;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardarFormulaMedicaService
{
    public function __construct(
        private CalculadoraCapsulasService $calculadora,
        private PrecioFormulaService $precios,
        private FormulaInstitucionalService $institucional
    ) {
    }

    private function generarCodigo(int $id): string
    {
        return 'FOMEDCO.' . str_pad(
            (string) $id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }

    private function generarPosologia(
        int $capsulas
    ): string {

        $unidad = $capsulas === 1
            ? 'cápsula'
            : 'cápsulas';

        return "{$capsulas} {$unidad} al día "
            . "durante 30 días.";
    }

    public function guardar(
        int $prescripcionId,
        int $userId,
        string $cedulaMedico
    ): Formula {

        return DB::transaction(function () use (
            $prescripcionId,
            $userId,
            $cedulaMedico
        ) {

            $prescripcion = PrescripcionMedica::query()

                ->where('id', $prescripcionId)

                ->where('user_id', $userId)

                ->where(
                    'cedula_medico',
                    $cedulaMedico
                )

                ->lockForUpdate()

                ->firstOrFail();

            abort_if(
                $prescripcion->estado === 'anulada',
                409,
                'La prescripción está anulada.'
            );

            /*
             * Evitar registros duplicados.
             */

            if ($prescripcion->formula_id) {

                return Formula::findOrFail(
                    $prescripcion->formula_id
                );
            }

            abort_unless(
                $prescripcion->estado === 'borrador',
                409
            );

            abort_unless(
                $prescripcion->consentimiento_registrado
                && $prescripcion->consentimiento_referencia,
                422,
                'La autorización del paciente está incompleta.'
            );

            $composicion = $prescripcion->composicion;

            /*
            |--------------------------------------------------------------------------
            | CASO 1: FÓRMULA INSTITUCIONAL SIN CAMBIOS
            |--------------------------------------------------------------------------
            */

            $formulaOriginal =
                $this->institucional->resolverOriginal(
                    $prescripcion->formula_origen_id
                        ? (int) $prescripcion->formula_origen_id
                        : null,
                    $composicion
                );

            if ($formulaOriginal) {

                $tratamiento =
                    $this->institucional
                        ->obtenerTratamiento(
                            $formulaOriginal
                        );

                /*
                 * No recalcular la fórmula.
                 * No calcular precios.
                 * No insertar nuevos componentes.
                 */

                $prescripcion->update([

                    'formula_id' =>
                        $formulaOriginal->id,

                    'codigo_formula' =>
                        $formulaOriginal->codigo,

                    'nombre_formula' =>
                        $formulaOriginal->nombre_etiqueta,

                    'calculo_interno' =>
                        $tratamiento,
                ]);

                return $formulaOriginal;
            }

            /*
            |--------------------------------------------------------------------------
            | CASO 2: FÓRMULA NUEVA O MODIFICADA
            |--------------------------------------------------------------------------
            */

            $resultado = $this->calculadora->calcular(
                $composicion
            );

            /*
             * Precios internos utilizando
             * la misma metodología comercial.
             */

            $precios =
                $this->precios
                    ->calcularDesdeResultado(
                        $resultado
                    );

            $codigo = $this->generarCodigo(
                $prescripcion->id
            );

            /*
             * Control de integridad del código.
             */

            if (
                Formula::where('codigo', $codigo)->exists()
            ) {

                throw ValidationException::withMessages([
                    'formula' =>
                        'El código de fórmula ya está registrado.',
                ]);
            }

            /*
             * Crear cabecera de la fórmula.
             */

            $formula = Formula::create([

                'codigo' => $codigo,

                'nombre_etiqueta' =>
                    $prescripcion->nombre_formula,

                'user_id' =>
                    $prescripcion->user_id,

                'precio_medico' =>
                    $precios['precio_medico'],

                'precio_publico' =>
                    $precios['precio_publico'],

                'precio_distribuidor' =>
                    $precios['precio_distribuidor'],

                'medico' => mb_substr(
                    $prescripcion->nombre_medico,
                    0,
                    120
                ),

                'paciente' => null,

                'tomas_diarias' =>
                    $resultado['capsulas_diarias'],
            ]);

            /*
             * Guardar exactamente las filas
             * generadas por la calculadora.
             */

            $now = now();

            $filas = collect(
                $resultado['filas_guardado']
            )

                ->map(function ($item) use (
                    $codigo,
                    $now
                ) {

                    return [
                        'codigo' => $codigo,

                        'cod_odoo' =>
                            (int) $item['cod_odoo'],

                        'activo' =>
                            (string) $item['activo'],

                        'unidad' =>
                            $item['unidad'] ?? null,

                        'cantidad' =>
                            isset($item['cantidad'])
                                ? (float) $item['cantidad']
                                : null,

                        'masa_mes' =>
                            isset($item['masa_mes'])
                                ? (float) $item['masa_mes']
                                : null,

                        'created_at' => $now,

                        'updated_at' => $now,
                    ];

                })

                ->all();

            if (!empty($filas)) {

                FormulaItem::insert($filas);
            }

            /*
             * Vincular prescripción con fórmula nueva.
             */

            $prescripcion->update([

                'formula_id' =>
                    $formula->id,

                'codigo_formula' =>
                    $formula->codigo,

                'calculo_interno' =>
                    $resultado,
            ]);

            return $formula;

        }, 3);
    }
}