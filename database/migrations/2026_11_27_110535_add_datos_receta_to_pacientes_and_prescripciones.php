<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacientes_medicos', function (Blueprint $table) {

            $table->date('fecha_nacimiento')
                ->nullable()
                ->after('apellidos');

            $table->string('direccion', 255)
                ->nullable()
                ->after('fecha_nacimiento');

        });

        Schema::table('prescripciones_medicas', function (Blueprint $table) {

            $table->string('ciudad_prescripcion', 100)
                ->nullable()
                ->after('nombre_medico');

        });
    }

    public function down(): void
    {
        Schema::table('prescripciones_medicas', function (Blueprint $table) {

            $table->dropColumn('ciudad_prescripcion');

        });

        Schema::table('pacientes_medicos', function (Blueprint $table) {

            $table->dropColumn([
                'fecha_nacimiento',
                'direccion',
            ]);

        });
    }
};