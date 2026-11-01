<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Diagnostico extends Model
{
    protected $table = 'diagnostico';
    protected $primaryKey = 'id_diagnostico';
    public $timestamps = false;

    protected $fillable = ['cie10', 'cie11', 'nombre', 'grupo', 'palabras_clave', 'estado'];

    /** Solo los diagnósticos disponibles para elegir. */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', 'activo');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(RegistroSoap::class, 'id_diagnostico', 'id_diagnostico');
    }
}