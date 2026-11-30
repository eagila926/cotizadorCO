<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_user';

    /*
    |--------------------------------------------------------------------------
    | Roles del sistema
    |--------------------------------------------------------------------------
    */

    public const ROLE_ADMIN = 'Admin';
    public const ROLE_VISITADOR = 'Visitador';
    public const ROLE_DISTRIBUIDOR = 'Distribuidor';
    public const ROLE_CALL = 'Call';
    public const ROLE_LABORATORIO = 'Laboratorio';
    public const ROLE_MEDICO = 'Medico';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_VISITADOR,
        self::ROLE_DISTRIBUIDOR,
        self::ROLE_CALL,
        self::ROLE_LABORATORIO,
        self::ROLE_MEDICO,
    ];

    /*
    |--------------------------------------------------------------------------
    | Campos del modelo
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'nombre',
        'apellido',
        'correo',
        'email',
        'password',
        'rol',
        'estado',
        'pais',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'estado' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Recuperación de contraseña
    |--------------------------------------------------------------------------
    */

    public function getEmailForPasswordReset()
    {
        return $this->correo;
    }

    /*
    |--------------------------------------------------------------------------
    | Validación de roles y estado
    |--------------------------------------------------------------------------
    */

    public function hasRole($roles): bool
    {
        $roles = (array) $roles;

        // Mantener los permisos existentes del administrador.
        if ($this->rol === self::ROLE_ADMIN) {
            return true;
        }

        return in_array($this->rol, $roles, true);
    }

    public function isMedico(): bool
    {
        return $this->rol === self::ROLE_MEDICO;
    }

    public function isAdmin(): bool
    {
        return $this->rol === self::ROLE_ADMIN;
    }

    public function isActivo(): bool
    {
        return (int) $this->estado === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones con médicos
    |--------------------------------------------------------------------------
    */

    /**
     * Médicos asignados al usuario visitador.
     *
     * usuarios.id_user = medicos.user_id
     */
    public function medicosAsignados(): HasMany
    {
        return $this->hasMany(
            Medico::class,
            'user_id',
            'id_user'
        );
    }

    /**
     * Perfil profesional del usuario médico.
     *
     * usuarios.correo = medicos.correo
     */
    public function perfilMedico(): HasOne
    {
        return $this->hasOne(
            Medico::class,
            'correo',
            'correo'
        );
    }
}