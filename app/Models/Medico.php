<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medico extends Model
{
    use HasFactory;

    protected $table = 'medicos';

    protected $primaryKey = 'cedula';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = true;

    protected $fillable = [
        'cedula',
        'full_name',
        'centro_medico',
        'correo',
        'direccion',
        'telefono',
        'user_id',
        'firma',
    ];

    protected $hidden = [
        'firma_path',
    ];

    protected $casts = [
        'firma' => 'boolean',
        'firma_autorizada_at' => 'datetime',
        'firma_actualizada_at' => 'datetime',
    ];

    /**
     * Usuario visitador asignado al médico.
     */
    public function usuario()
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id_user'
        );
    }

    /**
     * Cuenta de acceso individual del médico.
     */
    public function cuentaMedico()
    {
        return $this->hasOne(
            User::class,
            'correo',
            'correo'
        )->where('rol', User::ROLE_MEDICO);
    }

    /**
     * Usuario que registró la firma digitalizada.
     */
    public function usuarioFirma()
    {
        return $this->belongsTo(
            User::class,
            'firma_registrada_por',
            'id_user'
        );
    }

    /**
     * Indica si existe una firma digitalizada
     * con autorización registrada.
     */
    public function tieneFirmaDigitalizada(): bool
    {
        return !empty($this->firma_path)
            && $this->firma_autorizada_at !== null
            && !empty($this->firma_autorizacion_referencia);
    }
}