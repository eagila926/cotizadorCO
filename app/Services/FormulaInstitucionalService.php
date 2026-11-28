<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\FormulaItem;

class FormulaInstitucionalService
{
    private const COMPONENTES_EXCLUIDOS = [
        70274,
        70272,
        70275,
        70273,
        1101,
        1078,
        1077,
        1219,
        70276,
        70271,
        71497,
    ];

    public function obtener(int $id): Formula
    {
        return Formula::query()
            ->where('id', $id)
            ->where('codigo', 'like', 'FOTHESCO.%')
            ->firstOrFail();
    }

    public function obtenerComposicion(
        Formula $formula
    ): array {

        return FormulaItem::query()

            ->where('codigo', $formula->codigo)

            ->whereNotIn(
                'cod_odoo',
                self::COMPONENTES_EXCLUIDOS
            )

            ->orderBy('id')

            ->get([
                'cod_odoo',
                'activo',
                'cantidad',
                'unidad',
            ])

            ->map(fn ($item) => [
                'cod_odoo' =>
                    (int) $item->cod_odoo,

                'nombre' =>
                    $item->activo,

                'cantidad' =>
                    (string) $item->cantidad,

                'unidad' =>
                    $item->unidad,
            ])

            ->all();
    }

    private function normalizar(array $items): array
    {
        $resultado = [];

        foreach ($items as $item) {

            $resultado[] = [
                'cod_odoo' =>
                    (int) ($item['cod_odoo'] ?? 0),

                'cantidad' => number_format(
                    (float) ($item['cantidad'] ?? 0),
                    6,
                    '.',
                    ''
                ),

                'unidad' => strtolower(
                    trim((string) ($item['unidad'] ?? ''))
                ),
            ];
        }

        usort(
            $resultado,
            function ($a, $b) {

                return [
                    $a['cod_odoo'],
                    $a['unidad'],
                    $a['cantidad'],
                ] <=> [
                    $b['cod_odoo'],
                    $b['unidad'],
                    $b['cantidad'],
                ];
            }
        );

        return $resultado;
    }

    public function sinCambios(
        Formula $formula,
        array $items
    ): bool {

        return $this->normalizar(
            $this->obtenerComposicion($formula)
        ) === $this->normalizar($items);
    }

    public function resolverOriginal(
        ?int $formulaId,
        array $items
    ): ?Formula {

        if (!$formulaId) {
            return null;
        }

        $formula = $this->obtener(
            $formulaId
        );

        return $this->sinCambios($formula, $items)
            ? $formula
            : null;
    }

    public function obtenerTratamiento(
        Formula $formula
    ): array {

        /*
         * Recuperar las cantidades almacenadas.
         *
         * No recalcular densidad, factores,
         * estearato, precios ni UI.
         */

        $capsulasDiarias = (int) (
            $formula->tomas_diarias ?? 0
        );

        $componentes = FormulaItem::query()
            ->where('codigo', $formula->codigo)
            ->whereIn('cod_odoo', [1077, 1078, 1219])
            ->get([
                'cod_odoo',
                'cantidad',
            ]);

        $capsulas = $componentes
            ->whereIn('cod_odoo', [1077, 1078]);

        $totalCapsulas = (int) $capsulas->sum(
            'cantidad'
        );

        /*
         * Si la fórmula antigua no tiene una fila
         * de cápsulas, utilizar su posología
         * para expresar el tratamiento de 30 días.
         */

        if ($totalCapsulas <= 0) {
            $totalCapsulas = $capsulasDiarias * 30;
        }

        $codigoCapsula = $capsulas
            ->first()?->cod_odoo;

        $tipo = match ((int) $codigoCapsula) {
            1078 => '00',
            1077 => '0',
            default => null,
        };

        return [
            'modo' => 'institucional_reutilizada',

            'formula_id' => $formula->id,

            'codigo_formula_existente' =>
                $formula->codigo,

            'nombre_formula' =>
                $formula->nombre_etiqueta,

            'dias_tratamiento' => 30,

            'capsulas_diarias' => $capsulasDiarias,

            'total_capsulas' => $totalCapsulas,

            'capsula_solicitada' => 'auto',

            'capsula_elegida' => $tipo,

            'codigo_capsula' => $codigoCapsula,

            'codigo_pastillero' => 1219,

            'total_pastilleros' => (int) $componentes
                ->where('cod_odoo', 1219)
                ->sum('cantidad'),

            'no_generar_componentes' => true,

            'advertencias' => [],

            'calculo_preliminar' => false,
        ];
    }

    public function resolverTratamiento(
        ?int $formulaId,
        array $items,
        CalculadoraCapsulasService $calculadora
    ): array {

        $original = $this->resolverOriginal(
            $formulaId,
            $items
        );

        if ($original) {

            return $this->obtenerTratamiento(
                $original
            );
        }

        return $calculadora->calcular($items);
    }
}