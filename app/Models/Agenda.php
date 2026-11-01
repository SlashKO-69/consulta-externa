<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

// Horario de un empleado en una fecha. Solo los médicos llevan cupos (para las fichas).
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

    public function getInicioCompletoAttribute(): Carbon
    {
        return $this->fecha->copy()->setTimeFromTimeString($this->hora_inicio);
    }

    // Si la hora de fin es menor o igual a la de inicio, el horario termina al día siguiente
    public function getFinCompletoAttribute(): Carbon
    {
        $fin = $this->fecha->copy()->setTimeFromTimeString($this->hora_fin);

        return $fin->lte($this->inicio_completo) ? $fin->addDay() : $fin;
    }

    public function getCruzaMedianocheAttribute(): bool
    {
        return substr($this->hora_fin, 0, 5) <= substr($this->hora_inicio, 0, 5);
    }

    // Una agenda finaliza cuando ya pasó su hora de fin
    public function getFinalizadaAttribute(): bool
    {
        return $this->fin_completo->lte(now());
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'ci_empleado', 'ci');
    }

    // Se mantiene por compatibilidad con Fichas y el portal del paciente
    public function medico()
    {
        return $this->belongsTo(Empleado::class, 'ci_empleado', 'ci');
    }

    public function fichas()
    {
        return $this->hasMany(Ficha::class, 'id_agenda', 'id_agenda');
    }
}