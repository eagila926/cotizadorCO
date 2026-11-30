<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescripcionMedica extends Model
{
    protected $table = 'prescripciones_medicas';

    protected $fillable = [

        'uuid',
        'user_id',
        'paciente_id',
        'cedula_medico',
        'nombre_medico',
        'ciudad_prescripcion',

        'formula_origen_id',
        'formula_id',
        'codigo_formula',
        'nombre_formula',

        'datos_paciente',
        'composicion',
        'calculo_interno',

        'dias_tratamiento',
        'capsulas_diarias',
        'total_capsulas',

        'posologia',
        'indicaciones',

        'consentimiento_registrado',
        'consentimiento_version',
        'consentimiento_referencia',
        'consentimiento_fecha',

        'estado',
        'emitida_at',
        'archivo_pdf',

    ];

    protected $casts = [

        'datos_paciente' => 'array',

        'composicion' => 'array',

        'calculo_interno' => 'array',

        'consentimiento_registrado' => 'boolean',

        'consentimiento_fecha' => 'datetime',

        'emitida_at' => 'datetime',

        'dias_tratamiento' => 'integer',

        'capsulas_diarias' => 'integer',

        'total_capsulas' => 'integer',

    ];

    protected $hidden = [

        'calculo_interno',

        'archivo_pdf',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id_user'
        );
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(
            PacienteMedico::class,
            'paciente_id'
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

    public function formulaOrigen(): BelongsTo
    {
        return $this->belongsTo(
            Formula::class,
            'formula_origen_id'
        );
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(
            Formula::class,
            'formula_id'
        );
    }
}