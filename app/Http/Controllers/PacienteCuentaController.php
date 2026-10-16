<?php

namespace App\Http\Controllers;

use App\Models\Paciente;

class PacienteCuentaController extends Controller
{
    public function reiniciar(Paciente $paciente)
    {
        $paciente->forceFill(['password' => null, 'remember_token' => null])->save();

        return back()->with('ok', 'Cuenta web reiniciada. El paciente puede crear una nueva contraseña desde el portal.');
    }
}