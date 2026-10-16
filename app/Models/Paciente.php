<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Paciente extends Authenticatable
{
    public const SEXOS = [
        'M' => 'Masculino',
        'F' => 'Femenino',
    ];

    protected $table = 'paciente';
    protected $primaryKey = 'ci';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'ci', 'nombre', 'paterno', 'materno', 'celular',
        'fecha_nacimiento', 'sexo', 'direccion', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'password'         => 'hashed',
        ];
    }

    public function getEdadTextoAttribute(): string
    {
        if (!$this->fecha_nacimiento) {
            return '—';
        }

        $nac = $this->fecha_nacimiento;
        $anios = $nac->age;

        if ($anios >= 1) {
            return $anios . ($anios === 1 ? ' año' : ' años');
        }

        $meses = (int) $nac->diffInMonths(now());
        if ($meses >= 1) {
            return $meses . ($meses === 1 ? ' mes' : ' meses');
        }

        $dias = (int) $nac->diffInDays(now());
        return $dias . ($dias === 1 ? ' día' : ' días');
    }

    public function getSinCedulaAttribute(): bool
    {
        return str_starts_with($this->ci, 'SIN-');
    }
}