<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PacienteMedico extends Model
{
    protected $table = 'pacientes_medicos';

    protected $fillable = [
        'user_id',
        'tipo_identificacion',
        'identificacion',
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'direccion',
        'telefono',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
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

    public function prescripciones(): HasMany
    {
        return $this->hasMany(
            PrescripcionMedica::class,
            'paciente_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Nombre completo
    |--------------------------------------------------------------------------
    */

    public function getNombreCompletoAttribute(): string
    {
        return trim(
            $this->nombres . ' ' . $this->apellidos
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Calcular edad automáticamente
    |--------------------------------------------------------------------------
    */

    public function getEdadAttribute(): ?int
    {
        if (!$this->fecha_nacimiento) {
            return null;
        }

        $hoy = Carbon::today('America/Bogota');

        if ($this->fecha_nacimiento->greaterThan($hoy)) {
            return null;
        }

        return (int) $this->fecha_nacimiento->diffInYears($hoy);
    }
}