<?php

namespace App\Services;

use App\Models\Activo;

class CalculadoraCapsulasService
{
    private const DIAS = 30;
    private const CAP_VOL_00 = 0.95;
    private const CAP_VOL_0 = 0.68;
    private const D_EST = 0.3228;

    public function convertirMg(
        float $cantidad,
        string $unidad,
        int $codigo
    ): float {

        return match (strtolower(trim($unidad))) {
            'g' => $cantidad * 1000,
            'mg' => $cantidad,
            'mcg' => $cantidad / 1000,
            'ui' => $codigo === 2730
                ? $cantidad * 0.000025
                : $cantidad * 0.67,
            default => 0.0,
        };
    }

    private function minMasaMes(float $value): float
    {
        if ($value > 0 && $value < 0.001) {
            return 0.001;
        }

        return $value;
    }

    private function calcularPresentacion(
        string $tipo,
        float $capacidad,
        float $volumenDia
    ): array {

        $capsulasDiarias = (int) ceil(
            $volumenDia / $capacidad
        );

        $totalCapsulas =
            $capsulasDiarias * self::DIAS;

        $capacidadTotal =
            $capsulasDiarias
            * $capacidad
            * self::DIAS;

        $volumenNecesario =
            $volumenDia * self::DIAS;

        $volumenFaltante = max(
            0.0,
            $capacidadTotal - $volumenNecesario
        );

        // Estearato únicamente para completar volumen.

        $estearatoTotal =
            $volumenFaltante * self::D_EST;

        $volumenFinal = $volumenNecesario
            + ($estearatoTotal / self::D_EST);

        return [
            'tipo' => $tipo,
            'capsulas_diarias' => $capsulasDiarias,
            'total_capsulas' => $totalCapsulas,
            'capacidad_total_ml' => $capacidadTotal,
            'estearato_total_g' => $estearatoTotal,
            'volumen_final_ml' => $volumenFinal,

            'excede_capacidad' =>
                $volumenFinal > ($capacidadTotal + 0.000001),

            'codigo_capsula' =>
                $tipo === '00' ? 1078 : 1077,
        ];
    }

    public function calcular(array $items): array
    {
        $codigos = collect($items)
            ->pluck('cod_odoo')
            ->map(fn ($codigo) => (int) $codigo)
            ->all();

        $codigos = array_unique(
            array_merge(
                $codigos,
                [1101, 1077, 1078, 1219, 1220]
            )
        );

        $catalogo = Activo::query()
            ->whereIn('cod_odoo', $codigos)
            ->get([
                'cod_odoo',
                'nombre',
                'unidad',
                'valor_costo',
                'factor',
                'factor_venta',
                'densidad',
            ])
            ->keyBy('cod_odoo');

        $totalMgDia = 0.0;
        $totalVolMlDia = 0.0;
        $totalMasaMes = 0.0;
        $totalGeneral = 0.0;
        $masaDia = 0.0;

        $activos = [];
        $filas = [];

        foreach ($items as $item) {

            $codigo = (int) $item['cod_odoo'];

            $cantidad = (float) $item['cantidad'];

            $unidad = (string) $item['unidad'];

            $activo = $catalogo->get($codigo);

            $nombre = (string) (
                $activo->nombre
                ?? $item['nombre']
                ?? $item['activo']
                ?? ''
            );

            $mgDia = $this->convertirMg(
                $cantidad,
                $unidad,
                $codigo
            );

            /*
             * Mismos valores predeterminados
             * del controlador comercial.
             */

            $valorCosto = (float) (
                $activo->valor_costo ?? 0.0
            );

            $factor = (float) (
                $activo->factor ?? 1.0
            );

            $factorVenta = (float) (
                $activo->factor_venta ?? 1.0
            );

            $densidad = (float) (
                $activo->densidad ?? 0.0
            );

            // Pesaje CON factor.

            $mgTotalDia = $mgDia * $factor;

            $gramosDia = $mgTotalDia / 1000.0;

            $gramosMes = $this->minMasaMes(
                $gramosDia * self::DIAS
            );

            // Volumen según densidad.

            $volumenDia = $densidad > 0

                ? $gramosDia / $densidad

                : 0.0;

            // Costo SIN factor de pesaje.

            $subtotal = round(
                $mgDia * $valorCosto * $factorVenta,
                6
            );

            $totalMgDia += $mgDia;

            $totalVolMlDia += $volumenDia;

            $totalMasaMes += $gramosMes;

            $totalGeneral += $subtotal;

            $masaDia += $gramosDia;

            $activos[] = [
                'cod_odoo' => $codigo,
                'activo' => $nombre,
                'cantidad' => $cantidad,
                'unidad' => $unidad,
                'masa_dia_g' => $gramosDia,
                'masa_tratamiento_g' => $gramosMes,
                'volumen_dia_ml' => $volumenDia,
            ];

            $filas[] = [
                'cod_odoo' => $codigo,
                'activo' => $nombre,
                'unidad' => $unidad,
                'cantidad' => $cantidad,
                'masa_mes' => $gramosMes,
                'cant_total_pesaje' => $gramosDia,
                'vol_ml' => $volumenDia,
                'subtotal' => $subtotal,
            ];
        }

        /*
         * Cálculo de las dos presentaciones.
         */

        $resultado00 = $this->calcularPresentacion(
            '00',
            self::CAP_VOL_00,
            $totalVolMlDia
        );

        $resultado0 = $this->calcularPresentacion(
            '0',
            self::CAP_VOL_0,
            $totalVolMlDia
        );

        /*
         * Selección automática.
         */

        $seleccionada =
            $resultado00['estearato_total_g']
            <= $resultado0['estearato_total_g']
                ? '00'
                : '0';

        $resultado = $seleccionada === '00'
            ? $resultado00
            : $resultado0;

        $totalCapsulas = $resultado['total_capsulas'];

        $estearato = $resultado['estearato_total_g'];

        $codigoCapsula = $resultado['codigo_capsula'];

        /*
         * Pastilleros: misma regla comercial.
         */

        if ($seleccionada === '00') {
            $capSmall = 30;
            $capLarge = 90;
        } else {
            $capSmall = 60;
            $capLarge = 150;
        }

        if ($totalCapsulas <= $capSmall) {

            $pastCount = 1;

        } elseif ($totalCapsulas <= $capLarge) {

            $pastCount = 1;

        } else {

            $pastCount = (int) ceil(
                $totalCapsulas / $capLarge
            );
        }

        $pastCod = 1219;

        /*
         * ESTEARATO.
         *
         * cantidad: mg/mes
         * masa_mes: gramos/mes
         *
         * Igual que calcularFilasParaGuardar().
         */

        $filas[] = [
            'cod_odoo' => 1101,

            'activo' =>
                $catalogo->get(1101)->nombre
                ?? 'ESTEARATO DE MAGNESIO',

            'unidad' => 'mg',

            'cantidad' => $estearato * 1000.0,

            'masa_mes' => $estearato,

            'cant_total_pesaje' =>
                $estearato / self::DIAS,

            'vol_ml' =>
                $estearato / self::D_EST / self::DIAS,

            'subtotal' => 0.0,
        ];

        /*
         * CÁPSULAS.
         */

        $filas[] = [
            'cod_odoo' => $codigoCapsula,

            'activo' =>
                $catalogo->get($codigoCapsula)->nombre
                ?? ('CAPSULA ' . $seleccionada),

            'unidad' => 'und',

            'cantidad' => $totalCapsulas,

            'masa_mes' => $totalCapsulas,

            'cant_total_pesaje' => $totalCapsulas,

            'vol_ml' => null,

            'subtotal' => 0.0,
        ];

        /*
         * PASTILLERO.
         */

        $filas[] = [
            'cod_odoo' => $pastCod,

            'activo' =>
                $catalogo->get($pastCod)->nombre
                ?? 'PASTILLERO',

            'unidad' => 'und',

            'cantidad' => $pastCount,

            'masa_mes' => $pastCount,

            'cant_total_pesaje' => $pastCount,

            'vol_ml' => null,

            'subtotal' => 0.0,
        ];

        return [
            'modo' => 'formula_nueva',

            'dias_tratamiento' => self::DIAS,

            'capsula_solicitada' => 'auto',

            'capsula_elegida' => $seleccionada,

            'capsulas_diarias' =>
                $resultado['capsulas_diarias'],

            'total_capsulas' => $totalCapsulas,

            'codigo_capsula' => $codigoCapsula,

            'codigo_estearato' => 1101,

            'codigo_pastillero' => $pastCod,

            'total_pastilleros' => $pastCount,

            'total_mg_dia' => $totalMgDia,

            'masa_activos_dia_g' => $masaDia,

            'masa_activos_mes_g' => $totalMasaMes,

            'volumen_activos_dia_ml' =>
                $totalVolMlDia,

            'estearato_total_g' => $estearato,

            'total_general_dia' => $totalGeneral,

            'activos' => $activos,

            'filas_guardado' => $filas,

            'alternativas' => [
                '00' => $resultado00,
                '0' => $resultado0,
            ],

            'advertencias' => [],

            'calculo_preliminar' => true,
        ];
    }
}