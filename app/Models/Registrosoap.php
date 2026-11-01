<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroSoap extends Model
{
    protected $table = 'registro_soap';
    protected $primaryKey = 'id_soap';
    public $timestamps = false;

    protected $fillable = ['subjetivo', 'objetivo', 'plan', 'id_diagnostico', 'id_consulta'];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(ConsultaMedica::class, 'id_consulta', 'id_consulta');
    }

    /** El diagnóstico (A del SOAP) elegido del catálogo CIE. */
    public function diagnostico(): BelongsTo
    {
        return $this->belongsTo(Diagnostico::class, 'id_diagnostico', 'id_diagnostico');
    }
}