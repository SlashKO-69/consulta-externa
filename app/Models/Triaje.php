<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Triaje extends Model
{
    protected $table = 'triaje';
    protected $primaryKey = 'id_triaje';
    public $timestamps = false;

    protected $fillable = [
        'fecha', 'hora', 'peso', 'altura', 'temperatura', 'presion_arterial',
        'frecuencia_cardiaca', 'imc', 'motivo_evaluacion', 'id_ficha', 'ci_empleado',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function ficha()
    {
        return $this->belongsTo(Ficha::class, 'id_ficha', 'id_ficha');
    }

    public function enfermero()
    {
        return $this->belongsTo(Empleado::class, 'ci_empleado', 'ci');
    }
}