<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agenda extends Model
{
    protected $table = 'agenda';
    protected $primaryKey = 'id_agenda';
    public $timestamps = false;

    protected $fillable = [
        'fecha', 'hora_inicio', 'hora_fin', 'cupos', 'estado', 'ci_empleado',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    // Una agenda finaliza cuando su fecha ya pasó, o cuando hoy ya pasó su hora de fin
    public function getFinalizadaAttribute(): bool
    {
        if ($this->fecha->lt(today())) {
            return true;
        }

        return $this->fecha->isToday()
            && substr($this->hora_fin, 0, 5) <= now()->format('H:i');
    }

    public function medico()
    {
        return $this->belongsTo(Empleado::class, 'ci_empleado', 'ci');
    }

    public function fichas()
    {
        return $this->hasMany(Ficha::class, 'id_agenda', 'id_agenda');
    }
}