<?php

namespace App\Http\Controllers;

use App\Models\Paciente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PacienteController extends Controller
{
    private const REGEX_CI = '/^[0-9A-Za-z\-]+$/';

    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));

        $pacientes = Paciente::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . $q . '%';
                $query->where(fn ($w) => $w
                    ->where('ci', 'ilike', $like)
                    ->orWhere('nombre', 'ilike', $like)
                    ->orWhere('paterno', 'ilike', $like)
                    ->orWhere('materno', 'ilike', $like));
            })
            ->orderBy('paterno')->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('pacientes.index', compact('pacientes', 'q'));
    }

    // Paso 1: buscar por cédula antes de registrar
    public function verificar()
    {
        return view('pacientes.verificar');
    }

    public function comprobar(Request $request)
    {
        if ($request->boolean('sin_cedula')) {
            return redirect()->route('pacientes.create', ['sin_cedula' => 1]);
        }

        $request->merge(['ci' => strtoupper(trim((string) $request->input('ci')))]);

        $datos = $request->validate([
            'ci' => ['required', 'string', 'max:20', 'regex:' . self::REGEX_CI],
        ], $this->mensajes(), $this->atributos());

        // Si ya existe, no se crea otro: se abre el existente
        if (Paciente::whereKey($datos['ci'])->exists()) {
            return redirect()->route('pacientes.edit', $datos['ci'])
                ->with('ok', 'Este paciente ya está registrado. Confirma o actualiza sus datos.');
        }

        return redirect()->route('pacientes.create', ['ci' => $datos['ci']]);
    }

    public function create(Request $request)
    {
        return view('pacientes.form', [
            'paciente' => new Paciente(['ci' => $request->query('ci')]),
        ]);
    }

    public function store(Request $request)
    {
        $sin = $request->boolean('sin_cedula');
        $reglas = $this->reglas();

        if (!$sin) {
            $request->merge(['ci' => strtoupper(trim((string) $request->input('ci')))]);
            $reglas['ci'] = ['required', 'string', 'max:20', 'regex:' . self::REGEX_CI,
                Rule::unique('paciente', 'ci')];
        }

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());

        if ($sin) {
            $n = DB::selectOne("select nextval('sin_cedula_seq') as n")->n;
            $datos['ci'] = 'SIN-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
        }

        Paciente::create($datos);

        return redirect()->route('pacientes.index')
            ->with('ok', 'Paciente registrado correctamente (' . $datos['ci'] . ').');
    }

    public function edit(Paciente $paciente)
    {
        return view('pacientes.form', compact('paciente'));
    }

    public function update(Request $request, Paciente $paciente)
    {
        $datos = $request->validate($this->reglas(), $this->mensajes(), $this->atributos());

        $paciente->update($datos);

        return redirect()->route('pacientes.index')->with('ok', 'Datos del paciente actualizados.');
    }

    // ---------- auxiliares ----------

    private function reglas(): array
    {
        return [
            'nombre'           => ['required', 'string', 'max:100'],
            'paterno'          => ['required', 'string', 'max:100'],
            'materno'          => ['nullable', 'string', 'max:100'],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'sexo'             => ['nullable', Rule::in(array_keys(Paciente::SEXOS))],
            'celular'          => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\s\-]+$/'],
            'direccion'        => ['nullable', 'string', 'max:200'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'required'        => 'El campo :attribute es obligatorio.',
            'unique'          => 'Ya existe un paciente con esa :attribute.',
            'max'             => 'El campo :attribute no puede superar :max caracteres.',
            'regex'           => 'El formato de :attribute no es válido.',
            'in'              => 'El valor de :attribute no es válido.',
            'date'            => 'Ingresa una fecha válida.',
            'before_or_equal' => 'La :attribute no puede ser futura.',
            'after'           => 'La :attribute no es válida.',
        ];
    }

    private function atributos(): array
    {
        return [
            'ci' => 'cédula', 'nombre' => 'nombre', 'paterno' => 'apellido paterno',
            'materno' => 'apellido materno', 'fecha_nacimiento' => 'fecha de nacimiento',
            'sexo' => 'sexo', 'celular' => 'celular', 'direccion' => 'dirección',
        ];
    }
}