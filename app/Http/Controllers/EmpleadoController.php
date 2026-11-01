<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpleadoController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));
        $estado = $request->input('estado', '');

        // Tipo de empleado (rol): solo se acepta uno de los roles válidos
        $rol = $request->input('rol', '');
        $rol = is_string($rol) && array_key_exists($rol, Empleado::ROLES) ? $rol : '';

        $empleados = Empleado::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . $q . '%';
                $query->where(fn ($w) => $w
                    ->where('ci', 'ilike', $like)
                    ->orWhere('nombre', 'ilike', $like)
                    ->orWhere('paterno', 'ilike', $like)
                    ->orWhere('materno', 'ilike', $like));
            })
            ->when($rol !== '', fn ($query) => $query->where('rol', $rol))
            ->when(in_array($estado, ['activo', 'baja']), fn ($query) => $query->where('estado', $estado))
            ->orderBy('paterno')->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $roles = Empleado::ROLES;

        return view('empleados.index', compact('empleados', 'q', 'estado', 'rol', 'roles'));
    }

    public function create()
    {
        return view('empleados.form', ['empleado' => new Empleado()]);
    }

    public function store(Request $request)
    {
        $reglas = $this->reglas() + [
            'ci' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z\-]+$/', Rule::unique('empleado', 'ci')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());
        $datos['estado'] = 'activo';

        Empleado::create($datos);

        return redirect()->route('empleados.index')->with('ok', 'Empleado registrado correctamente.');
    }

    public function edit(Empleado $empleado)
    {
        return view('empleados.form', compact('empleado'));
    }

    public function update(Request $request, Empleado $empleado)
    {
        $reglas = $this->reglas($empleado) + [
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());

        // Contraseña vacía = se mantiene la actual
        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        // No quitar el rol al último administrador activo
        if ($datos['rol'] !== 'administrador' && $this->esUltimoAdmin($empleado)) {
            return back()->withInput()
                ->withErrors(['rol' => 'Debe existir al menos un administrador activo.']);
        }

        $empleado->update($datos);

        return redirect()->route('empleados.index')->with('ok', 'Datos actualizados correctamente.');
    }

    public function baja(Request $request, Empleado $empleado)
    {
        if ($empleado->ci === $request->user()->ci) {
            return back()->with('error', 'No puedes darte de baja a ti mismo.');
        }
        if ($this->esUltimoAdmin($empleado)) {
            return back()->with('error', 'No puedes dar de baja al último administrador activo.');
        }

        $empleado->update(['estado' => 'baja']);

        return back()->with('ok', 'Empleado dado de baja.');
    }

    public function alta(Empleado $empleado)
    {
        $empleado->update(['estado' => 'activo']);

        return back()->with('ok', 'Empleado reactivado.');
    }

    // ---------- auxiliares ----------

    private function esUltimoAdmin(Empleado $e): bool
    {
        return $e->rol === 'administrador'
            && $e->estado === 'activo'
            && Empleado::where('rol', 'administrador')->where('estado', 'activo')->count() <= 1;
    }

    private function reglas(?Empleado $empleado = null): array
    {
        return [
            'nombre'       => ['required', 'string', 'max:100'],
            'paterno'      => ['required', 'string', 'max:100'],
            'materno'      => ['nullable', 'string', 'max:100'],
            'rol'          => ['required', Rule::in(array_keys(Empleado::ROLES))],
            'especialidad' => ['nullable', 'string', 'max:100', 'required_if:rol,medico'],
            'correo'       => ['nullable', 'email', 'max:150', Rule::unique('empleado', 'correo')->ignore($empleado?->ci, 'ci')],
            'telefono'     => ['nullable', 'string', 'max:15'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'required'    => 'El campo :attribute es obligatorio.',
            'required_if' => 'La :attribute es obligatoria cuando el rol es Médico.',
            'unique'      => 'Ese valor de :attribute ya está registrado.',
            'email'       => 'Ingresa un correo válido.',
            'max'         => 'El campo :attribute no puede superar :max caracteres.',
            'min'         => 'El campo :attribute debe tener al menos :min caracteres.',
            'regex'       => 'El formato de :attribute no es válido.',
            'in'          => 'El valor de :attribute no es válido.',
            'confirmed'   => 'La confirmación de la :attribute no coincide.',
        ];
    }

    private function atributos(): array
    {
        return [
            'ci' => 'cédula',
            'nombre' => 'nombre',
            'paterno' => 'apellido paterno',
            'materno' => 'apellido materno',
            'rol' => 'rol',
            'especialidad' => 'especialidad',
            'correo' => 'correo',
            'telefono' => 'teléfono',
            'password' => 'contraseña',
        ];
    }
}