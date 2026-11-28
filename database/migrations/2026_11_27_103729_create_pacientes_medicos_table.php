<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pacientes_medicos', function (Blueprint $table) {

            $table->id();

            $table->integer('user_id');

            $table->string('tipo_identificacion', 10);

            $table->string('identificacion', 30);

            $table->string('nombres', 100);

            $table->string('apellidos', 100);

            $table->string('telefono', 30);

            $table->timestamps();

            $table->unique(
                [
                    'user_id',
                    'tipo_identificacion',
                    'identificacion',
                ],
                'uq_paciente_medico_identificacion'
            );

            $table->foreign('user_id')
                ->references('id_user')
                ->on('usuarios')
                ->restrictOnDelete();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pacientes_medicos');
    }
};