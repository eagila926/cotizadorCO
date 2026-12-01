<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicos', function (Blueprint $table) {

            $table->string('firma_path', 255)
                ->nullable()
                ->after('firma');

            $table->dateTime('firma_autorizada_at')
                ->nullable()
                ->after('firma_path');

            $table->string('firma_autorizacion_referencia', 255)
                ->nullable()
                ->after('firma_autorizada_at');

            $table->integer('firma_registrada_por')
                ->nullable()
                ->after('firma_autorizacion_referencia');

            $table->dateTime('firma_actualizada_at')
                ->nullable()
                ->after('firma_registrada_por');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('medicos', function (Blueprint $table) {

            $table->dropColumn([
                'firma_path',
                'firma_autorizada_at',
                'firma_autorizacion_referencia',
                'firma_registrada_por',
                'firma_actualizada_at',
                'created_at',
                'updated_at',
            ]);
        });
    }
};