<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Crear primero índices normales.
         * formula_id tiene una clave foránea que
         * necesita conservar un índice.
         */

        Schema::table('prescripciones_medicas', function (Blueprint $table) {

            $table->index(
                'formula_id',
                'idx_pm_formula_id'
            );

            $table->index(
                'codigo_formula',
                'idx_pm_codigo_formula'
            );

        });

        /*
         * Eliminar las restricciones de unicidad.
         */

        Schema::table('prescripciones_medicas', function (Blueprint $table) {

            $table->dropUnique(
                'prescripciones_medicas_formula_id_unique'
            );

            $table->dropUnique(
                'prescripciones_medicas_codigo_formula_unique'
            );

        });
    }

    public function down(): void
    {
        /*
         * No restaurar restricciones únicas si ya existen
         * varias prescripciones para una misma fórmula.
         */

        $duplicadosId = DB::table('prescripciones_medicas')
            ->select('formula_id')
            ->whereNotNull('formula_id')
            ->groupBy('formula_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        $duplicadosCodigo = DB::table('prescripciones_medicas')
            ->select('codigo_formula')
            ->whereNotNull('codigo_formula')
            ->groupBy('codigo_formula')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicadosId || $duplicadosCodigo) {

            throw new RuntimeException(
                'No se puede revertir la migración porque '
                . 'existen fórmulas compartidas entre prescripciones.'
            );

        }

        Schema::table('prescripciones_medicas', function (Blueprint $table) {

            $table->unique(
                'formula_id',
                'prescripciones_medicas_formula_id_unique'
            );

            $table->unique(
                'codigo_formula',
                'prescripciones_medicas_codigo_formula_unique'
            );

        });

        Schema::table('prescripciones_medicas', function (Blueprint $table) {

            $table->dropIndex('idx_pm_formula_id');

            $table->dropIndex('idx_pm_codigo_formula');

        });
    }
};