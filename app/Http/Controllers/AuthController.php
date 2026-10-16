<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'ci'       => 'required|string',
            'password' => 'required|string',
        ]);

        // Solo deja entrar a empleados activos
        $datos['estado'] = 'activo';

        if (Auth::attempt($datos, $request->boolean('recordar'))) {
            $request->session()->regenerate();
            return redirect()->route('dashboard');
        }

        return back()
            ->withErrors(['ci' => 'Cédula o contraseña incorrecta, o el usuario está dado de baja.'])
            ->onlyInput('ci');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}