<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ConsultaMedica extends Model
{
    protected $table = 'consulta_medica';
    protected $primaryKey = 'id_consulta';
    public $timestamps = false;

    protected $fillable = ['fecha', 'motivo', 'tipo', 'id_ficha', 'ci_empleado'];

    /** El SOAP de la consulta (uno por consulta). */
    public function registroSoap(): HasOne
    {
        return $this->hasOne(RegistroSoap::class, 'id_consulta', 'id_consulta');
    }

    /** Recetas emitidas en la consulta. */
    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class, 'id_consulta', 'id_consulta');
    }
}