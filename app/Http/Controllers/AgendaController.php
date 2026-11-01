<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Empleado;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgendaController extends Controller
{
    private const REGEX_MES = '/^\d{4}-(0[1-9]|1[0-2])$/';

    // Vista principal: horario de la semana, una fila por empleado
    public function index(Request $request)
    {
        $inicio = $this->fecha($request->input('semana'))->startOfWeek(Carbon::MONDAY);
        $fin    = $inicio->copy()->addDays(6);

        $buscar = trim((string) $request->input('q', ''));
        $rol    = (string) $request->input('rol', '');

        $empleados = Empleado::where('estado', 'activo')
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($w) use ($buscar) {
                    $w->where('nombre', 'ilike', "%$buscar%")
                      ->orWhere('paterno', 'ilike', "%$buscar%")
                      ->orWhere('materno', 'ilike', "%$buscar%")
                      ->orWhere('ci', 'like', "%$buscar%");
                });
            })
            ->when($rol !== '', fn ($q) => $q->where('rol', $rol))
            ->orderByRaw("CASE rol WHEN 'medico' THEN 1 WHEN 'enfermero' THEN 2 WHEN 'admision' THEN 3 WHEN 'cajero' THEN 4 ELSE 5 END")
            ->orderBy('paterno')->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        // Se trae también el día anterior porque un horario nocturno puede terminar dentro de la semana
        $agendas = Agenda::whereBetween('fecha', [
                $inicio->copy()->subDay()->toDateString(),
                $fin->toDateString(),
            ])
            ->where('estado', '<>', 'cerrada')
            ->orderBy('hora_inicio')
            ->get();

        // [ci][fecha] => horarios de ese día
        $porEmpleado = $agendas
            ->filter(fn ($a) => $a->fecha->gte($inicio))
            ->groupBy('ci_empleado')
            ->map(fn ($g) => $g->groupBy(fn ($a) => $a->fecha->toDateString()));

        // Cobertura de 24 horas de todo el personal (no solo de la página actual)
        $intervalos = $agendas->map(fn ($a) => [
            ($a->inicio_completo->timestamp - $inicio->timestamp) / 60,
            ($a->fin_completo->timestamp - $inicio->timestamp) / 60,
        ])->sortBy(0)->values();

        $sinCobertura = [];
        for ($d = 0; $d < 7; $d++) {
            $ventana  = $d * 1440;
            $cubierto = $ventana;
            foreach ($intervalos as [$ini, $fi]) {
                if ($fi <= $cubierto) {
                    continue;
                }
                if ($ini > $cubierto) {
                    break;
                }
                $cubierto = $fi;
                if ($cubierto >= $ventana + 1440) {
                    break;
                }
            }
            if ($cubierto < $ventana + 1440) {
                $sinCobertura[] = $inicio->copy()->addDays($d);
            }
        }

        return view('agendas.index', [
            'inicio'       => $inicio,
            'fin'          => $fin,
            'empleados'    => $empleados,
            'porEmpleado'  => $porEmpleado,
            'sinCobertura' => $sinCobertura,
            'hayHorarios'  => $agendas->isNotEmpty(),
            'buscar'       => $buscar,
            'rol'          => $rol,
        ]);
    }

    // Lista de horarios (todo el personal o de un empleado), con acciones
    public function lista(Request $request)
    {
        $desde = $request->has('desde') ? (string) $request->input('desde') : today()->toDateString();
        if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $desde = today()->toDateString();
        }
        $empleado = (string) $request->input('empleado', '');

        $agendas = Agenda::with('empleado')
            ->withCount(['fichas as ocupados' => fn ($q) => $q->where('estado', '<>', 'cancelada')])
            ->when($desde !== '', fn ($q) => $q->where('fecha', '>=', $desde))
            ->when($empleado !== '', fn ($q) => $q->where('ci_empleado', $empleado))
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->paginate(10)
            ->withQueryString();

        return view('agendas.lista', [
            'agendas'   => $agendas,
            'desde'     => $desde,
            'empleado'  => $empleado,
            'persona'   => $empleado !== '' ? Empleado::find($empleado) : null,
            'empleados' => $this->empleados(),
        ]);
    }

    // Cada empleado ve su propio horario del mes
    public function mio(Request $request)
    {
        $inicio = $this->mes($request->input('mes'));
        $fin    = $inicio->copy()->endOfMonth();

        $agendas = Agenda::where('ci_empleado', $request->user()->ci)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->where('estado', '<>', 'cerrada')
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get();

        return view('agendas.mio', compact('inicio', 'agendas'));
    }

    public function create(Request $request)
    {
        return view('agendas.form', [
            'agenda'    => new Agenda(['cupos' => 10, 'ci_empleado' => (string) $request->query('empleado', '')]),
            'empleados' => $this->empleados(),
            'ocupados'  => 0,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->normalizar($request->validate($this->reglas(), $this->mensajes(), $this->atributos()));

        if ($error = $this->solapamiento($datos)) {
            return back()->withInput()->withErrors(['hora_inicio' => $error]);
        }

        $datos['estado'] = 'abierta';
        Agenda::create($datos);

        return redirect()
            ->route('agendas.lista', ['empleado' => $datos['ci_empleado']])
            ->with('ok', 'Horario creado correctamente.');
    }

    // Carga el horario de un empleado para varios días de un mes
    public function loteCreate(Request $request)
    {
        return view('agendas.lote', [
            'empleados'    => $this->empleados(),
            'seleccionado' => (string) $request->query('empleado', ''),
        ]);
    }

    public function loteStore(Request $request)
    {
        $datos = $request->validate(
            $this->reglasBase() + [
                'mes'    => ['required', 'regex:' . self::REGEX_MES],
                'dias'   => ['required', 'array', 'min:1'],
                'dias.*' => ['integer', 'between:0,6'],
            ],
            $this->mensajes() + ['dias.required' => 'Marca al menos un día de la semana.', 'dias.min' => 'Marca al menos un día de la semana.'],
            $this->atributos() + ['mes' => 'mes']
        );

        $datos  = $this->normalizar($datos);
        $inicio = Carbon::createFromFormat('!Y-m', $datos['mes']);
        $dias   = array_map('intval', $datos['dias']);

        $creadas = 0;
        $omitidas = 0;

        for ($d = 0; $d < $inicio->daysInMonth; $d++) {
            $fecha = $inicio->copy()->addDays($d);

            if ($fecha->lt(today()) || !in_array($fecha->dayOfWeek, $dias, true)) {
                continue;
            }

            $fila = [
                'ci_empleado' => $datos['ci_empleado'],
                'fecha'       => $fecha->toDateString(),
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin'    => $datos['hora_fin'],
                'cupos'       => $datos['cupos'],
            ];

            if ($this->solapamiento($fila)) {
                $omitidas++;
                continue;
            }

            Agenda::create($fila + ['estado' => 'abierta']);
            $creadas++;
        }

        $mensaje = "Horarios creados: $creadas.";
        if ($omitidas > 0) {
            $mensaje .= " Omitidos por cruzarse con otro horario: $omitidas.";
        }

        return redirect()
            ->route('agendas.lista', ['empleado' => $datos['ci_empleado'], 'desde' => $datos['mes'] . '-01'])
            ->with('ok', $mensaje);
    }

    public function edit(Agenda $agenda)
    {
        if ($agenda->finalizada) {
            return redirect()->route('agendas.lista', ['empleado' => $agenda->ci_empleado])
                ->with('error', 'No se puede modificar un horario que ya finalizó.');
        }

        return view('agendas.form', [
            'agenda'    => $agenda,
            'empleados' => $this->empleados(),
            'ocupados'  => $this->ocupados($agenda),
        ]);
    }

    public function update(Request $request, Agenda $agenda)
    {
        if ($agenda->finalizada) {
            return redirect()->route('agendas.lista', ['empleado' => $agenda->ci_empleado])
                ->with('error', 'No se puede modificar un horario que ya finalizó.');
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
            $datos = $this->normalizar($request->validate($this->reglas(), $this->mensajes(), $this->atributos()));

            if ($error = $this->solapamiento($datos, $agenda)) {
                return back()->withInput()->withErrors(['hora_inicio' => $error]);
            }
        }

        $agenda->update($datos);

        return redirect()
            ->route('agendas.lista', ['empleado' => $agenda->ci_empleado])
            ->with('ok', 'Horario actualizado correctamente.');
    }

    public function destroy(Agenda $agenda)
    {
        if ($agenda->fichas()->exists()) {
            return back()->with('error', 'El horario tiene fichas asociadas. Ciérralo en lugar de eliminarlo.');
        }

        $agenda->delete();

        return back()->with('ok', 'Horario eliminado.');
    }

    public function cerrar(Agenda $agenda)
    {
        if ($agenda->cupos === null) {
            return back()->with('error', 'Solo los horarios de médicos reciben fichas. Para quitar este horario, elimínalo.');
        }

        $agenda->update(['estado' => 'cerrada']);

        return back()->with('ok', 'Horario cerrado: ya no recibe fichas.');
    }

    public function abrir(Agenda $agenda)
    {
        if ($agenda->cupos === null) {
            return back()->with('error', 'Solo los horarios de médicos reciben fichas.');
        }

        if ($agenda->finalizada) {
            return back()->with('error', 'No se puede reabrir un horario que ya finalizó.');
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

        return back()->with('ok', 'Horario reabierto.');
    }

    // ---------- auxiliares ----------

    private function empleados()
    {
        return Empleado::where('estado', 'activo')
            ->orderBy('rol')->orderBy('paterno')->orderBy('nombre')
            ->get();
    }

    private function ocupados(Agenda $agenda): int
    {
        return $agenda->fichas()->where('estado', '<>', 'cancelada')->count();
    }

    private function mes(?string $valor): Carbon
    {
        if ($valor && preg_match(self::REGEX_MES, $valor)) {
            return Carbon::createFromFormat('!Y-m', $valor);
        }

        return today()->startOfMonth();
    }

    private function fecha(?string $valor): Carbon
    {
        if ($valor && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return Carbon::createFromFormat('!Y-m-d', $valor);
        }

        return today();
    }

    // Médicos: cupos obligatorios y sin cruzar la medianoche. Resto del personal: sin cupos.
    private function normalizar(array $datos): array
    {
        $empleado = Empleado::findOrFail($datos['ci_empleado']);

        if ($empleado->rol === 'medico') {
            if (empty($datos['cupos'])) {
                throw ValidationException::withMessages(['cupos' => 'Los médicos necesitan cupos para recibir fichas.']);
            }
            if ($datos['hora_fin'] <= $datos['hora_inicio']) {
                throw ValidationException::withMessages(['hora_fin' => 'El horario de un médico no puede cruzar la medianoche.']);
            }
        } else {
            $datos['cupos'] = null;
        }

        return $datos;
    }

    // Un horario de fin menor o igual al de inicio termina al día siguiente
    private function solapamiento(array $datos, ?Agenda $excluir = null): ?string
    {
        $inicio = Carbon::parse($datos['fecha'] . ' ' . $datos['hora_inicio']);
        $fin    = Carbon::parse($datos['fecha'] . ' ' . $datos['hora_fin']);
        if ($fin->lte($inicio)) {
            $fin->addDay();
        }

        $dia = Carbon::parse($datos['fecha']);

        $otras = Agenda::where('ci_empleado', $datos['ci_empleado'])
            ->whereBetween('fecha', [$dia->copy()->subDay()->toDateString(), $dia->copy()->addDay()->toDateString()])
            ->where('estado', '<>', 'cerrada')
            ->when($excluir, fn ($q) => $q->where('id_agenda', '<>', $excluir->id_agenda))
            ->get();

        foreach ($otras as $o) {
            if ($inicio->lt($o->fin_completo) && $fin->gt($o->inicio_completo)) {
                return 'El empleado ya tiene un horario abierto que se cruza con ese.';
            }
        }

        return null;
    }

    private function reglasBase(): array
    {
        return [
            'ci_empleado' => ['required', Rule::exists('empleado', 'ci')->where('estado', 'activo')],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin'    => ['required', 'date_format:H:i', 'different:hora_inicio'],
            'cupos'       => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    private function reglas(): array
    {
        return $this->reglasBase() + [
            'fecha' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    private function mensajes(int $ocupados = 0): array
    {
        $mensajes = [
            'required'       => 'El campo :attribute es obligatorio.',
            'date'           => 'Ingresa una fecha válida.',
            'after_or_equal' => 'La :attribute no puede ser anterior a hoy.',
            'date_format'    => 'Ingresa una hora válida.',
            'different'      => 'La hora de fin debe ser distinta a la de inicio.',
            'integer'        => 'Los cupos deben ser un número entero.',
            'min'            => 'Los cupos deben ser al menos :min.',
            'max'            => 'Los cupos no pueden superar :max.',
            'exists'         => 'El empleado seleccionado no es válido.',
        ];

        if ($ocupados > 0) {
            $mensajes['cupos.min'] = "No puedes bajar los cupos por debajo de las fichas ya reservadas ($ocupados).";
        }

        return $mensajes;
    }

    private function atributos(): array
    {
        return [
            'ci_empleado' => 'empleado',
            'fecha'       => 'fecha',
            'hora_inicio' => 'hora de inicio',
            'hora_fin'    => 'hora de fin',
            'cupos'       => 'cupos',
        ];
    }
}