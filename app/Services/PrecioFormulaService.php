<?php

namespace App\Services;

class PrecioFormulaService
{
    private const DIAS_TRATAMIENTO = 30;

    private const CARGO_FIJO = 35000;

    private const PVM_MINIMO = 67500;

    public function __construct(
        private CalculadoraCapsulasService $calculadora
    ) {
    }

    private function roundUpToStep(
        float $value,
        float $step = 0.10
    ): float {

        if ($step <= 0) {
            return $value;
        }

        $inv = 1 / $step;

        return ceil(
            ($value * $inv) - 1e-9
        ) / $inv;
    }

    public function calcularDesdeResultado(
        array $resultado
    ): array {

        $totalGeneralDia = (float) (
            $resultado['total_general_dia'] ?? 0
        );

        /*
         * Exactamente la regla del resumen
         * del controlador comercial.
         */

        $precioMedico = max(
            self::PVM_MINIMO,
            ($totalGeneralDia * self::DIAS_TRATAMIENTO)
            + self::CARGO_FIJO
        );

        $precioMedico = $this->roundUpToStep(
            $precioMedico,
            0.10
        );

        $precioDistribuidor =
            $precioMedico * 0.65;

        $precioPublico = round(
            $precioMedico * (4 / 3),
            2
        );

        return [
            'precio_medico' =>
                round($precioMedico, 2),

            'precio_publico' =>
                round($precioPublico, 2),

            'precio_distribuidor' =>
                round($precioDistribuidor, 2),
        ];
    }

    public function calcular(array $items): array
    {
        $resultado = $this->calculadora->calcular(
            $items
        );

        return $this->calcularDesdeResultado(
            $resultado
        );
    }
}