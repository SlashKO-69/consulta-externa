<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receta extends Model
{
    protected $table = 'receta';
    protected $primaryKey = 'id_receta';
    public $timestamps = false;

    protected $fillable = ['fecha', 'detalles', 'id_consulta'];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(ConsultaMedica::class, 'id_consulta', 'id_consulta');
    }
}