<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'prescripciones_medicas',
            function (Blueprint $table) {

                $table->id();

                $table->uuid('uuid')->unique();

                $table->integer('user_id');

                $table->foreignId('paciente_id')
                    ->constrained('pacientes_medicos')
                    ->restrictOnDelete();

                $table->string('cedula_medico', 20);

                $table->string('nombre_medico', 255);

                $table->unsignedBigInteger(
                    'formula_origen_id'
                )->nullable();

                $table->unsignedBigInteger(
                    'formula_id'
                )->nullable()->unique();

                $table->string(
                    'codigo_formula',
                    30
                )->nullable()->unique();

                $table->string('nombre_formula', 150);

                /*
                 * Copias históricas de la información.
                 */

                $table->json('datos_paciente');

                $table->json('composicion');

                $table->json('calculo_interno');

                /*
                 * Configuración del tratamiento.
                 */

                $table->unsignedSmallInteger(
                    'dias_tratamiento'
                )->default(30);

                $table->unsignedInteger('capsulas_diarias');

                $table->unsignedInteger('total_capsulas');

                $table->text('posologia');

                $table->text('indicaciones')->nullable();

                /*
                 * Registro de consentimiento.
                 */

                $table->boolean(
                    'consentimiento_registrado'
                )->default(false);

                $table->string(
                    'consentimiento_version',
                    50
                )->nullable();

                $table->string(
                    'consentimiento_referencia',
                    255
                )->nullable();

                $table->timestamp(
                    'consentimiento_fecha'
                )->nullable();

                /*
                 * Estado de la prescripción.
                 */

                $table->enum('estado', [
                    'borrador',
                    'emitida',
                    'anulada',
                ])->default('borrador');

                $table->timestamp(
                    'emitida_at'
                )->nullable();

                $table->string(
                    'archivo_pdf',
                    255
                )->nullable();

                $table->timestamps();

                /*
                 * Relaciones.
                 */

                $table->foreign('user_id')
                    ->references('id_user')
                    ->on('usuarios')
                    ->restrictOnDelete();

                $table->foreign('formula_origen_id')
                    ->references('id')
                    ->on('formulas')
                    ->restrictOnDelete();

                $table->foreign('formula_id')
                    ->references('id')
                    ->on('formulas')
                    ->restrictOnDelete();

                $table->index([
                    'user_id',
                    'estado',
                ]);

                $table->index('cedula_medico');

            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'prescripciones_medicas'
        );
    }
};