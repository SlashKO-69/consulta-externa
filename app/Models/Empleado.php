<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Empleado extends Authenticatable
{
    use Notifiable;

    public const ROLES = [
        'administrador' => 'Administrador',
        'admision'      => 'Admisión',
        'enfermero'     => 'Enfermero/a',
        'medico'        => 'Médico',
        'cajero'        => 'Cajero',
    ];

    protected $table = 'empleado';
    protected $primaryKey = 'ci';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'ci', 'nombre', 'paterno', 'materno', 'rol',
        'especialidad', 'correo', 'telefono', 'password', 'estado',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}