<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescripciones_visitadores', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            // Visitador responsable.
            $table->integer('user_id')->index();

            // Médico seleccionado.
            $table->string('cedula_medico', 50)->index();
            $table->string('nombre_medico', 255);
            $table->json('datos_medico');

            // Orden comercial.
            $table->string('so', 50)->index();
            $table->unsignedInteger('num_frascos')->default(1);

            // Fórmula existente.
            $table->unsignedBigInteger('formula_id')->index();
            $table->string('codigo_formula', 50)->index();
            $table->string('nombre_formula', 255);

            // Información clínica almacenada.
            $table->json('datos_paciente');
            $table->json('composicion');

            // Tratamiento.
            $table->unsignedSmallInteger('dias_tratamiento')
                ->default(30);

            $table->string('presentacion', 20);

            $table->unsignedInteger('unidades_diarias');
            $table->unsignedInteger('total_unidades');

            $table->text('posologia');
            $table->text('indicaciones')->nullable();

            // Datos de emisión.
            $table->string('ciudad_prescripcion', 100);

            $table->dateTime('emitida_at');

            // Autorizaciones.
            $table->boolean('consentimiento_registrado')
                ->default(false);

            $table->string('consentimiento_referencia', 255);

            $table->dateTime('consentimiento_fecha');

            $table->boolean('firma_autorizada')
                ->default(false);

            // Documento privado.
            $table->string('archivo_pdf', 255);

            $table->enum('estado', [
                'emitida',
                'anulada',
            ])->default('emitida');

            $table->timestamps();

            $table->index([
                'user_id',
                'cedula_medico',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescripciones_visitadores');
    }
};