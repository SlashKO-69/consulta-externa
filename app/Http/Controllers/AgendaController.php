<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        $desde = $request->has('desde') ? (string) $request->input('desde') : today()->toDateString();
        if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $desde = today()->toDateString();
        }
        $medico = (string) $request->input('medico', '');

        $agendas = Agenda::with('medico')
            ->withCount(['fichas as ocupados' => fn ($q) => $q->where('estado', '<>', 'cancelada')])
            ->when($desde !== '', fn ($q) => $q->where('fecha', '>=', $desde))
            ->when($medico !== '', fn ($q) => $q->where('ci_empleado', $medico))
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->paginate(10)
            ->withQueryString();

        return view('agendas.index', [
            'agendas' => $agendas,
            'desde'   => $desde,
            'medico'  => $medico,
            'medicos' => $this->medicos(),
        ]);
    }

    public function create()
    {
        return view('agendas.form', [
            'agenda'   => new Agenda(['cupos' => 10]),
            'medicos'  => $this->medicos(),
            'ocupados' => 0,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas(), $this->mensajes(), $this->atributos());

        if ($error = $this->solapamiento($datos)) {
            return back()->withInput()->withErrors(['hora_inicio' => $error]);
        }

        $datos['estado'] = 'abierta';
        Agenda::create($datos);

        return redirect()->route('agendas.index')->with('ok', 'Agenda creada correctamente.');
    }

    public function edit(Agenda $agenda)
    {
        if ($agenda->finalizada) {
            return redirect()->route('agendas.index')
                ->with('error', 'No se puede modificar una agenda que ya finalizó.');
        }

        return view('agendas.form', [
            'agenda'   => $agenda,
            'medicos'  => $this->medicos(),
            'ocupados' => $this->ocupados($agenda),
        ]);
    }

    public function update(Request $request, Agenda $agenda)
    {
        if ($agenda->finalizada) {
            return redirect()->route('agendas.index')
                ->with('error', 'No se puede modificar una agenda que ya finalizó.');
        }

        $ocupados = $this->ocupados($agenda);

        if ($ocupados > 0) {
            // Con fichas reservadas solo se pueden cambiar los cupos
            $datos = $request->validate(
                ['cupos' => ['required', 'integer', 'min:' . $ocupados, 'max:200']],
                $this->mensajes($ocupados),
                $this->atributos()
            );
        } else {
            $datos = $request->validate($this->reglas(), $this->mensajes(), $this->atributos());

            if ($error = $this->solapamiento($datos, $agenda)) {
                return back()->withInput()->withErrors(['hora_inicio' => $error]);
            }
        }

        $agenda->update($datos);

        return redirect()->route('agendas.index')->with('ok', 'Agenda actualizada correctamente.');
    }

    public function destroy(Agenda $agenda)
    {
        if ($agenda->fichas()->exists()) {
            return back()->with('error', 'La agenda tiene fichas asociadas. Ciérrala en lugar de eliminarla.');
        }

        $agenda->delete();

        return back()->with('ok', 'Agenda eliminada.');
    }

    public function cerrar(Agenda $agenda)
    {
        $agenda->update(['estado' => 'cerrada']);

        return back()->with('ok', 'Agenda cerrada: ya no admite nuevas reservas.');
    }

    public function abrir(Agenda $agenda)
    {
        if ($agenda->finalizada) {
            return back()->with('error', 'No se puede reabrir una agenda que ya finalizó.');
        }

        $error = $this->solapamiento([
            'ci_empleado' => $agenda->ci_empleado,
            'fecha'       => $agenda->fecha->toDateString(),
            'hora_inicio' => substr($agenda->hora_inicio, 0, 5),
            'hora_fin'    => substr($agenda->hora_fin, 0, 5),
        ], $agenda);

        if ($error) {
            return back()->with('error', $error);
        }

        $agenda->update(['estado' => 'abierta']);

        return back()->with('ok', 'Agenda reabierta.');
    }

    // ---------- auxiliares ----------

    private function medicos()
    {
        return Empleado::where('rol', 'medico')
            ->where('estado', 'activo')
            ->orderBy('paterno')->orderBy('nombre')
            ->get();
    }

    private function ocupados(Agenda $agenda): int
    {
        return $agenda->fichas()->where('estado', '<>', 'cancelada')->count();
    }

    private function solapamiento(array $datos, ?Agenda $excluir = null): ?string
    {
        $cruza = Agenda::where('ci_empleado', $datos['ci_empleado'])
            ->where('fecha', $datos['fecha'])
            ->where('estado', '<>', 'cerrada')
            ->where('hora_inicio', '<', $datos['hora_fin'])
            ->where('hora_fin', '>', $datos['hora_inicio'])
            ->when($excluir, fn ($q) => $q->where('id_agenda', '<>', $excluir->id_agenda))
            ->exists();

        return $cruza ? 'El médico ya tiene una agenda abierta que se cruza con ese horario.' : null;
    }

    private function reglas(): array
    {
        return [
            'ci_empleado' => ['required', Rule::exists('empleado', 'ci')->where('rol', 'medico')->where('estado', 'activo')],
            'fecha'       => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin'    => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'cupos'       => ['required', 'integer', 'min:1', 'max:200'],
        ];
    }

    private function mensajes(int $ocupados = 0): array
    {
        $mensajes = [
            'required'       => 'El campo :attribute es obligatorio.',
            'date'           => 'Ingresa una fecha válida.',
            'after_or_equal' => 'La :attribute no puede ser anterior a hoy.',
            'date_format'    => 'Ingresa una hora válida.',
            'after'          => 'La hora de fin debe ser posterior a la de inicio.',
            'integer'        => 'Los cupos deben ser un número entero.',
            'min'            => 'Los cupos deben ser al menos :min.',
            'max'            => 'Los cupos no pueden superar :max.',
            'exists'         => 'El médico seleccionado no es válido.',
        ];

        if ($ocupados > 0) {
            $mensajes['cupos.min'] = "No puedes bajar los cupos por debajo de las fichas ya reservadas ($ocupados).";
        }

        return $mensajes;
    }

    private function atributos(): array
    {
        return [
            'ci_empleado' => 'médico',
            'fecha'       => 'fecha',
            'hora_inicio' => 'hora de inicio',
            'hora_fin'    => 'hora de fin',
            'cupos'       => 'cupos',
        ];
    }
}