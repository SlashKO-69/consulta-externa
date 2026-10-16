<?php

namespace App\Http\Controllers;

use App\Models\Ficha;
use App\Models\Triaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TriajeController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        $esMedico = $usuario->rol === 'medico';
        $hoy = today()->toDateString();

        // El médico no toma signos: solo consulta los triajes de sus pacientes
        $pendientes = $esMedico
            ? collect()
            : Ficha::with(['paciente', 'agenda.medico'])
                ->where('fecha', $hoy)
                ->where('estado', 'admitida')
                ->orderBy('hora')->orderBy('id_agenda')->orderBy('numero')
                ->get();

        $realizados = Triaje::with(['ficha.paciente', 'enfermero'])
            ->where('fecha', $hoy)
            ->when($esMedico, fn ($q) => $q->whereHas(
                'ficha.agenda',
                fn ($a) => $a->where('ci_empleado', $usuario->ci)
            ))
            ->orderByDesc('hora')
            ->get();

        return view('triaje.index', compact('pendientes', 'realizados', 'esMedico'));
    }

    public function show(Request $request, Triaje $triaje)
    {
        $triaje->load('ficha.paciente', 'ficha.agenda.medico', 'enfermero');

        // El médico solo ve el triaje de sus propios pacientes
        $usuario = $request->user();
        if ($usuario->rol === 'medico' && $triaje->ficha->agenda?->ci_empleado !== $usuario->ci) {
            abort(403, 'Este triaje corresponde a otro médico.');
        }

        return view('triaje.show', compact('triaje'));
    }

    public function create(Request $request)
    {
        $id = (string) $request->query('ficha', '');
        $ficha = ctype_digit($id)
            ? Ficha::with(['paciente', 'agenda.medico'])->find($id)
            : null;

        if (!$ficha || $ficha->estado !== 'admitida') {
            return redirect()->route('triaje.index')
                ->with('error', 'Esa ficha no está lista para triaje.');
        }

        return view('triaje.form', ['triaje' => new Triaje(), 'ficha' => $ficha]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate(
            ['id_ficha' => ['required', 'integer', Rule::exists('ficha_admision', 'id_ficha')]] + $this->reglas(),
            $this->mensajes(),
            $this->atributos()
        );

        $imc = $this->calcularImc($datos['peso'], $datos['altura']);

        DB::transaction(function () use ($datos, $imc, $request) {
            // Se bloquea la ficha para que no se registre dos veces el mismo triaje
            $ficha = Ficha::whereKey($datos['id_ficha'])->lockForUpdate()->first();

            if (!$ficha || $ficha->estado !== 'admitida') {
                throw ValidationException::withMessages([
                    'id_ficha' => 'Esa ficha ya no está pendiente de triaje.',
                ]);
            }

            Triaje::create($this->valores($datos, $imc) + [
                'fecha'       => today()->toDateString(),
                'hora'        => now()->format('H:i:s'),
                'id_ficha'    => $ficha->id_ficha,
                'ci_empleado' => $request->user()->ci,
            ]);

            $ficha->update(['estado' => 'en_espera']);
        });

        return redirect()->route('triaje.index')
            ->with('ok', 'Triaje registrado. El paciente pasa a espera de consulta médica.');
    }

    public function edit(Triaje $triaje)
    {
        if ($aviso = $this->noEditable($triaje)) {
            return redirect()->route('triaje.index')->with('error', $aviso);
        }

        $triaje->load('ficha.paciente', 'ficha.agenda.medico');

        return view('triaje.form', ['triaje' => $triaje, 'ficha' => $triaje->ficha]);
    }

    public function update(Request $request, Triaje $triaje)
    {
        if ($aviso = $this->noEditable($triaje)) {
            return redirect()->route('triaje.index')->with('error', $aviso);
        }

        $datos = $request->validate($this->reglas(), $this->mensajes(), $this->atributos());
        $imc = $this->calcularImc($datos['peso'], $datos['altura']);

        $triaje->update($this->valores($datos, $imc));

        return redirect()->route('triaje.index')->with('ok', 'Triaje actualizado correctamente.');
    }

    // ---------- auxiliares ----------

    private function noEditable(Triaje $triaje): ?string
    {
        $triaje->loadMissing('ficha');

        if (!$triaje->fecha->isToday() || $triaje->ficha->estado !== 'en_espera') {
            return 'Este triaje ya no se puede modificar: el médico inició la consulta o es de otro día.';
        }

        return null;
    }

    private function calcularImc($peso, $altura): float
    {
        $imc = round($peso / (($altura / 100) ** 2), 2);

        if ($imc < 5 || $imc > 100) {
            throw ValidationException::withMessages([
                'peso' => 'Revisa el peso y la talla: el IMC calculado (' . $imc . ') no es posible.',
            ]);
        }

        return $imc;
    }

    private function valores(array $datos, float $imc): array
    {
        return [
            'peso'                => $datos['peso'],
            'altura'              => $datos['altura'],
            'temperatura'         => $datos['temperatura'],
            'presion_arterial'    => $datos['presion_arterial'] ?? null,
            'frecuencia_cardiaca' => $datos['frecuencia_cardiaca'] ?? null,
            'imc'                 => $imc,
            'motivo_evaluacion'   => $datos['motivo_evaluacion'],
        ];
    }

    private function reglas(): array
    {
        return [
            'peso'                => ['required', 'numeric', 'between:0.3,400'],
            'altura'              => ['required', 'numeric', 'between:30,250'],
            'temperatura'         => ['required', 'numeric', 'between:30,45'],
            'presion_arterial'    => ['nullable', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'frecuencia_cardiaca' => ['nullable', 'integer', 'between:20,250'],
            'motivo_evaluacion'   => ['required', 'string', 'max:1000'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'numeric'  => 'El campo :attribute debe ser un número.',
            'integer'  => 'El campo :attribute debe ser un número entero.',
            'between'  => 'El valor de :attribute debe estar entre :min y :max.',
            'regex'    => 'Usa el formato 120/80.',
            'max'      => 'El campo :attribute no puede superar :max caracteres.',
            'id_ficha.exists' => 'La ficha no existe.',
        ];
    }

    private function atributos(): array
    {
        return [
            'peso'                => 'peso (kg)',
            'altura'              => 'talla (cm)',
            'temperatura'         => 'temperatura (°C)',
            'presion_arterial'    => 'presión arterial',
            'frecuencia_cardiaca' => 'frecuencia cardíaca',
            'motivo_evaluacion'   => 'motivo de evaluación',
            'id_ficha'            => 'ficha',
        ];
    }
}