<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Ficha;
use App\Models\Paciente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FichaController extends Controller
{
    public function index(Request $request)
    {
        $fecha = (string) $request->input('fecha', '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = today()->toDateString();
        }

        $estado = (string) $request->input('estado', '');
        $busqueda = trim((string) $request->input('q', ''));

        $fichas = Ficha::with(['paciente', 'agenda.medico'])
            ->where('fecha', $fecha)
            ->when(array_key_exists($estado, Ficha::ESTADOS), fn ($query) => $query->where('estado', $estado))
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $like = '%' . $busqueda . '%';
                $query->whereHas('paciente', fn ($p) => $p->where(fn ($w) => $w
                    ->where('ci', 'ilike', $like)
                    ->orWhere('nombre', 'ilike', $like)
                    ->orWhere('paterno', 'ilike', $like)
                    ->orWhere('materno', 'ilike', $like)));
            })
            ->orderBy('hora')->orderBy('id_agenda')->orderBy('numero')
            ->paginate(15)
            ->withQueryString();

        return view('fichas.index', [
            'fichas' => $fichas,
            'fecha'  => $fecha,
            'estado' => $estado,
            'q'      => $busqueda,
        ]);
    }

    public function create(Request $request)
    {
        $ci = strtoupper(trim((string) $request->query('ci', '')));
        $paciente = $ci !== '' ? Paciente::find($ci) : null;

        $disponibles = $paciente ? $this->agendasDisponibles() : collect();

        $etiqueta = fn ($a) => $a->medico->especialidad ?: 'Sin especialidad';

        // Especialidades que tienen al menos un horario con cupos libres
        $especialidades = $disponibles->map($etiqueta)->unique()->sort()->values();

        $esp = (string) $request->query('esp', '');
        if (!$especialidades->contains($esp)) {
            $esp = '';
        }

        // Médicos de la especialidad elegida (o todos si no se eligió ninguna)
        $medicos = $disponibles
            ->when($esp !== '', fn ($c) => $c->filter(fn ($a) => $etiqueta($a) === $esp))
            ->pluck('medico')
            ->unique('ci')
            ->sortBy(fn ($m) => $m->paterno . $m->nombre)
            ->values();

        $medico = (string) $request->query('medico', '');
        if (!$medicos->contains('ci', $medico)) {
            $medico = '';
        }

        // Se muestran los 5 horarios más cercanos; "Ver más" suma 5 cada vez
        $mostrar = max(5, min(50, (int) $request->query('mostrar', 5)));

        // Solo se listan horarios cuando se eligió una especialidad o un médico
        $agendas = collect();
        $totalAgendas = 0;

        if ($esp !== '' || $medico !== '') {
            $agendas = $disponibles
                ->when($esp !== '', fn ($c) => $c->filter(fn ($a) => $etiqueta($a) === $esp))
                ->when($medico !== '', fn ($c) => $c->where('ci_empleado', $medico))
                ->values();

            $totalAgendas = $agendas->count();
            $agendas = $agendas->take($mostrar);
        }

        return view('fichas.create', [
            'ci'             => $ci,
            'paciente'       => $paciente,
            'especialidades' => $especialidades,
            'medicos'        => $medicos,
            'esp'            => $esp,
            'medico'         => $medico,
            'agendas'        => $agendas,
            'totalAgendas'   => $totalAgendas,
            'mostrar'        => $mostrar,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'ci_paciente' => ['required', Rule::exists('paciente', 'ci')],
            'id_agenda'   => ['required', Rule::exists('agenda', 'id_agenda')],
        ], [
            'ci_paciente.required' => 'Primero busca al paciente.',
            'ci_paciente.exists'   => 'El paciente no existe.',
            'id_agenda.required'   => 'Selecciona una agenda.',
            'id_agenda.exists'     => 'La agenda seleccionada no existe.',
        ]);

        $ficha = DB::transaction(function () use ($datos, $request) {
            // Se bloquea la agenda para que dos reservas simultáneas no se lleven el mismo cupo
            $agenda = Agenda::whereKey($datos['id_agenda'])->lockForUpdate()->firstOrFail();

            $this->validarAgenda($agenda);

            $ocupados = $agenda->fichas()->where('estado', '<>', 'cancelada')->count();
            if ($ocupados >= $agenda->cupos) {
                throw ValidationException::withMessages(['id_agenda' => 'Ya no quedan cupos en esa agenda.']);
            }

            $yaTiene = $agenda->fichas()
                ->where('ci_paciente', $datos['ci_paciente'])
                ->where('estado', '<>', 'cancelada')
                ->exists();
            if ($yaTiene) {
                throw ValidationException::withMessages(['id_agenda' => 'Este paciente ya tiene una ficha en esa agenda.']);
            }

            $admitir = $request->boolean('admitir') && $agenda->fecha->isToday();
            $numero = (int) Ficha::where('id_agenda', $agenda->id_agenda)->max('numero') + 1;

            return Ficha::create([
                'fecha'       => $agenda->fecha,
                'hora'        => now()->format('H:i:s'),
                'estado'      => $admitir ? 'admitida' : 'reservada',
                'canal'       => 'presencial',
                'ci_paciente' => $datos['ci_paciente'],
                'id_agenda'   => $agenda->id_agenda,
                'numero'      => $numero,
            ]);
        });

        return redirect()->route('fichas.comprobante', $ficha);
    }

    public function comprobante(Ficha $ficha)
    {
        $ficha->load(['paciente', 'agenda.medico']);

        return view('fichas.comprobante', compact('ficha'));
    }

    public function admitir(Ficha $ficha)
    {
        if ($ficha->estado !== 'reservada') {
            return back()->with('error', 'Solo se puede admitir una ficha reservada.');
        }
        if (!$ficha->fecha->isToday()) {
            return back()->with('error', 'Solo se pueden admitir fichas del día de hoy.');
        }

        $ficha->update(['estado' => 'admitida']);

        return back()->with('ok', 'Paciente admitido: pasa a triaje.');
    }

    public function cancelar(Ficha $ficha)
    {
        if ($ficha->estado !== 'reservada') {
            return back()->with('error', 'Solo se puede cancelar una ficha reservada.');
        }

        $ficha->update(['estado' => 'cancelada']);

        return back()->with('ok', 'Ficha cancelada. El cupo quedó libre.');
    }

    public function noAsistio(Ficha $ficha)
    {
        if ($ficha->estado !== 'reservada') {
            return back()->with('error', 'Solo se puede marcar «No asistió» en una ficha reservada.');
        }
        if (!$ficha->fecha->lt(today())) {
            return back()->with('error', 'Solo se puede marcar «No asistió» cuando la fecha ya pasó.');
        }

        $ficha->update(['estado' => 'no_asistio']);

        return back()->with('ok', 'Ficha marcada como «No asistió».');
    }

    // ---------- auxiliares ----------

    // Solo los horarios de médicos (con cupos) reciben fichas
    private function agendasDisponibles()
    {
        $hoy = today()->toDateString();
        $ahora = now()->format('H:i:s');

        return Agenda::with('medico')
            ->withCount(['fichas as ocupados' => fn ($q) => $q->where('estado', '<>', 'cancelada')])
            ->where('estado', 'abierta')
            ->whereNotNull('cupos')
            ->where('fecha', '<=', today()->addDays(30)->toDateString())
            ->where(function ($q) use ($hoy, $ahora) {
                $q->where('fecha', '>', $hoy)
                  ->orWhere(fn ($h) => $h->where('fecha', $hoy)->where('hora_fin', '>', $ahora));
            })
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get()
            ->filter(fn ($a) => $a->ocupados < $a->cupos)
            ->values();
    }

    private function validarAgenda(Agenda $agenda): void
    {
        if ($agenda->cupos === null) {
            throw ValidationException::withMessages(['id_agenda' => 'Ese horario no recibe fichas (no es de un médico).']);
        }
        if ($agenda->estado !== 'abierta') {
            throw ValidationException::withMessages(['id_agenda' => 'Esa agenda está cerrada.']);
        }
        if ($agenda->fecha->lt(today())) {
            throw ValidationException::withMessages(['id_agenda' => 'Esa agenda es de una fecha pasada.']);
        }
        if ($agenda->fecha->isToday() && substr($agenda->hora_fin, 0, 5) <= now()->format('H:i')) {
            throw ValidationException::withMessages(['id_agenda' => 'La atención de esa agenda ya terminó.']);
        }
    }
}