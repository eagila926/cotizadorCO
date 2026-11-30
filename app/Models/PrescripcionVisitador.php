<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescripcionVisitador extends Model
{
    protected $table = 'prescripciones_visitadores';

    protected $fillable = [
        'uuid',
        'user_id',

        'cedula_medico',
        'nombre_medico',
        'datos_medico',

        'so',
        'num_frascos',

        'formula_id',
        'codigo_formula',
        'nombre_formula',

        'datos_paciente',
        'composicion',

        'dias_tratamiento',
        'presentacion',
        'unidades_diarias',
        'total_unidades',

        'posologia',
        'indicaciones',

        'ciudad_prescripcion',
        'emitida_at',

        'consentimiento_registrado',
        'consentimiento_referencia',
        'consentimiento_fecha',

        'firma_autorizada',
        'archivo_pdf',
        'estado',
    ];

    protected $casts = [
        'datos_medico' => 'array',
        'datos_paciente' => 'array',
        'composicion' => 'array',

        'num_frascos' => 'integer',
        'dias_tratamiento' => 'integer',
        'unidades_diarias' => 'integer',
        'total_unidades' => 'integer',

        'consentimiento_registrado' => 'boolean',
        'firma_autorizada' => 'boolean',

        'consentimiento_fecha' => 'datetime',
        'emitida_at' => 'datetime',
    ];

    protected $hidden = [
        'archivo_pdf',
    ];

    public function visitador(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id_user'
        );
    }

    public function medico(): BelongsTo
    {
        return $this->belongsTo(
            Medico::class,
            'cedula_medico',
            'cedula'
        );
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(
            Formula::class,
            'formula_id',
            'id'
        );
    }
}