<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CuentaController extends Controller
{
    public function edit()
    {
        return view('cuenta.edit');
    }

    public function update(Request $request)
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password'        => ['required', 'string', 'min:8', 'confirmed', 'different:password_actual'],
        ], [
            'required'         => 'El campo :attribute es obligatorio.',
            'current_password' => 'La contraseña actual no es correcta.',
            'min'              => 'La nueva contraseña debe tener al menos :min caracteres.',
            'confirmed'        => 'La confirmación de la nueva contraseña no coincide.',
            'different'        => 'La nueva contraseña debe ser distinta a la actual.',
        ], [
            'password_actual' => 'contraseña actual',
            'password'        => 'nueva contraseña',
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('ok', 'Contraseña actualizada correctamente.');
    }
}