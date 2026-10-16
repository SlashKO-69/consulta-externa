<?php

namespace App\Http\Controllers;

use App\Models\Paciente;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PacienteAuthController extends Controller
{
    private const REGEX_CI = '/^[0-9A-Za-z\-]+$/';

    public function login(Request $request)
    {
        $datos = $request->validate([
            'pac_ci'       => ['required', 'string'],
            'pac_password' => ['required', 'string'],
        ], [
            'required' => 'Este campo es obligatorio.',
        ]);

        $ci = strtoupper(trim($datos['pac_ci']));

        if (Auth::guard('paciente')->attempt(
            ['ci' => $ci, 'password' => $datos['pac_password']],
            $request->boolean('recordar')
        )) {
            $request->session()->regenerate();
            return redirect()->route('paciente.inicio');
        }

        return back()
            ->withErrors(['pac_ci' => 'Cédula o contraseña incorrecta. Si aún no tienes cuenta, créala.'])
            ->withInput(['pac_ci' => $ci, 'tab' => 'paciente']);
    }

    public function mostrarRegistro()
    {
        return view('paciente.registro');
    }

    public function registrar(Request $request)
    {
        $request->merge(['ci' => strtoupper(trim((string) $request->input('ci')))]);

        $datos = $request->validate([
            'ci'               => ['required', 'string', 'max:20', 'regex:' . self::REGEX_CI, 'not_regex:/^SIN-/i'],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'nombre'           => ['required', 'string', 'max:100'],
            'paterno'          => ['required', 'string', 'max:100'],
            'materno'          => ['nullable', 'string', 'max:100'],
            'celular'          => ['required', 'string', 'max:15', 'regex:/^[0-9+\s\-]+$/'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->mensajes(), $this->atributos());

        $paciente = Paciente::find($datos['ci']);

        if ($paciente) {
            // Ya lo registró admisión: se enlaza la cuenta si la fecha de nacimiento coincide
            $coincide = $paciente->fecha_nacimiento
                && $paciente->fecha_nacimiento->toDateString() === Carbon::parse($datos['fecha_nacimiento'])->toDateString();

            if (!$coincide || $paciente->password) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['ci' => 'No pudimos crear tu cuenta con esos datos. Si ya tienes una cuenta, ingresa con tu contraseña; si no, verifica tu cédula y tu fecha de nacimiento, o consulta en admisión.']);
            }

            $paciente->password = $datos['password'];
            if (!$paciente->celular) {
                $paciente->celular = $datos['celular'];
            }
            $paciente->save();
        } else {
            $paciente = Paciente::create([
                'ci'               => $datos['ci'],
                'nombre'           => $datos['nombre'],
                'paterno'          => $datos['paterno'],
                'materno'          => $datos['materno'] ?? null,
                'celular'          => $datos['celular'],
                'fecha_nacimiento' => $datos['fecha_nacimiento'],
                'password'         => $datos['password'],
            ]);
        }

        Auth::guard('paciente')->login($paciente);
        $request->session()->regenerate();

        return redirect()->route('paciente.inicio')
            ->with('ok', '¡Cuenta creada! Ya puedes reservar tu ficha.');
    }

    public function logout(Request $request)
    {
        Auth::guard('paciente')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login', ['tab' => 'paciente']);
    }

    private function mensajes(): array
    {
        return [
            'required'        => 'El campo :attribute es obligatorio.',
            'max'             => 'El campo :attribute no puede superar :max caracteres.',
            'regex'           => 'El formato de :attribute no es válido.',
            'not_regex'       => 'La cédula no es válida.',
            'date'            => 'Ingresa una fecha válida.',
            'before_or_equal' => 'La :attribute no puede ser futura.',
            'after'           => 'La :attribute no es válida.',
            'min'             => 'La :attribute debe tener al menos :min caracteres.',
            'confirmed'       => 'La confirmación de la :attribute no coincide.',
        ];
    }

    private function atributos(): array
    {
        return [
            'ci' => 'cédula', 'fecha_nacimiento' => 'fecha de nacimiento', 'nombre' => 'nombre',
            'paterno' => 'apellido paterno', 'materno' => 'apellido materno',
            'celular' => 'celular', 'password' => 'contraseña',
        ];
    }
}