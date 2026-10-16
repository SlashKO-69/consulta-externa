<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ficha extends Model
{
    public const ESTADOS = [
        'reservada'  => 'Reservada',
        'admitida'   => 'Admitida',
        'en_espera'  => 'En espera de consulta',
        'atendida'   => 'Atendida',
        'cancelada'  => 'Cancelada',
        'no_asistio' => 'No asistió',
    ];

    public const COLORES = [
        'reservada'  => 'info',
        'admitida'   => 'primary',
        'en_espera'  => 'warning',
        'atendida'   => 'success',
        'cancelada'  => 'secondary',
        'no_asistio' => 'danger',
    ];

    protected $table = 'ficha_admision';
    protected $primaryKey = 'id_ficha';
    public $timestamps = false;

    protected $fillable = [
        'fecha', 'hora', 'estado', 'canal', 'ci_paciente', 'id_agenda', 'numero',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function paciente()
    {
        return $this->belongsTo(Paciente::class, 'ci_paciente', 'ci');
    }

    public function agenda()
    {
        return $this->belongsTo(Agenda::class, 'id_agenda', 'id_agenda');
    }

    public function triaje()
    {
        return $this->hasOne(Triaje::class, 'id_ficha', 'id_ficha');
    }
}