<?php

namespace App\Http\Controllers;

use App\Models\ConsultaMedica;
use App\Models\Diagnostico;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConsultaController extends Controller
{
    /** Médico o administrador pueden entrar a ver; devuelve el usuario. */
    private function usuario(): object
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->rol, ['medico', 'administrador'], true), 403);

        return $u;
    }

    /** Solo el médico atiende; devuelve su CI. */
    private function ciMedico(): string
    {
        $u = Auth::user();
        abort_unless($u && $u->rol === 'medico', 403);

        return (string) $u->ci;
    }

    /** Agrega nombre completo y edad a una fila que trae datos del paciente. */
    private function decorar(object $r): object
    {
        $r->nombre_completo = trim(($r->paterno ?? '') . ' ' . ($r->materno ?? '') . ' ' . ($r->nombre ?? ''));
        $r->edad = !empty($r->fecha_nacimiento) ? Carbon::parse($r->fecha_nacimiento)->age : null;

        return $r;
    }

    /** Ficha con datos del paciente y del triaje; 404 si no es de la agenda del médico. */
    private function fichaDelMedico(int $ficha, string $ci): object
    {
        $f = DB::table('ficha_admision as f')
            ->join('agenda as a', 'a.id_agenda', '=', 'f.id_agenda')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->leftJoin('triaje as t', 't.id_ficha', '=', 'f.id_ficha')
            ->where('f.id_ficha', $ficha)
            ->where('a.ci_empleado', $ci)
            ->select(
                'f.id_ficha', 'f.numero', 'f.fecha', 'f.estado',
                'p.ci as ci_paciente', 'p.nombre', 'p.paterno', 'p.materno', 'p.sexo', 'p.fecha_nacimiento',
                't.peso', 't.altura', 't.temperatura', 't.presion_arterial',
                't.frecuencia_cardiaca', 't.imc', 't.motivo_evaluacion'
            )
            ->first();

        abort_unless($f, 404);

        return $this->decorar($f);
    }

    // -------------------------------------------------------------------------
    // Lista del día
    // -------------------------------------------------------------------------
    public function index(Request $request)
    {
        $u     = $this->usuario();
        $admin = $u->rol === 'administrador';
        $ci    = (string) $u->ci;
        $hoy   = now()->toDateString();
        $vista = $request->query('ver') === 'atendidos' ? 'atendidos' : 'espera';

        // Fichas de hoy: las de la agenda del médico, o todas si es el administrador
        $deHoy = fn () => DB::table('ficha_admision as f')
            ->join('agenda as a', 'a.id_agenda', '=', 'f.id_agenda')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->join('empleado as e', 'e.ci', '=', 'a.ci_empleado')
            ->where('f.fecha', $hoy)
            ->when(!$admin, fn ($q) => $q->where('a.ci_empleado', $ci));

        $totalEspera = $deHoy()->where('f.estado', 'en_espera')->count();

        $totalAtendidos = $deHoy()
            ->join('consulta_medica as c', 'c.id_ficha', '=', 'f.id_ficha')
            ->count();

        if ($vista === 'espera') {
            $filas = $deHoy()
                ->leftJoin('triaje as t', 't.id_ficha', '=', 'f.id_ficha')
                ->where('f.estado', 'en_espera')
                ->orderBy('t.hora')
                ->orderBy('f.numero')
                ->select(
                    'f.id_ficha', 'f.numero',
                    'p.nombre', 'p.paterno', 'p.materno', 'p.ci', 'p.fecha_nacimiento',
                    't.motivo_evaluacion',
                    'e.nombre as medico_nombre', 'e.paterno as medico_paterno'
                )
                ->get();
        } else {
            $filas = $deHoy()
                ->join('consulta_medica as c', 'c.id_ficha', '=', 'f.id_ficha')
                ->join('registro_soap as s', 's.id_consulta', '=', 'c.id_consulta')
                ->join('diagnostico as d', 'd.id_diagnostico', '=', 's.id_diagnostico')
                ->orderByDesc('c.id_consulta')
                ->select(
                    'c.id_consulta', 'f.numero',
                    'p.nombre', 'p.paterno', 'p.materno', 'p.ci', 'p.fecha_nacimiento',
                    'd.nombre as diagnostico', 'd.cie10',
                    'e.nombre as medico_nombre', 'e.paterno as medico_paterno'
                )
                ->get();
        }

        $filas->each(fn ($r) => $this->decorar($r));

        return view('consulta.index', compact('vista', 'filas', 'totalEspera', 'totalAtendidos', 'admin'));
    }

    // -------------------------------------------------------------------------
    // Atender una ficha (solo médico)
    // -------------------------------------------------------------------------
    public function create(int $ficha)
    {
        $ci = $this->ciMedico();
        $f  = $this->fichaDelMedico($ficha, $ci);

        // Si ya tiene consulta, se muestra esa consulta
        $idConsulta = ConsultaMedica::where('id_ficha', $ficha)->value('id_consulta');
        if ($idConsulta) {
            return redirect()->route('consulta.show', $idConsulta);
        }

        if ($f->estado !== 'en_espera') {
            return redirect()->route('consulta.index')
                ->with('consulta_aviso', 'Esa ficha no está en espera de consulta.');
        }

        // Consultas anteriores del paciente (las 5 más recientes)
        $historial = DB::table('consulta_medica as c')
            ->join('ficha_admision as fa', 'fa.id_ficha', '=', 'c.id_ficha')
            ->join('registro_soap as s', 's.id_consulta', '=', 'c.id_consulta')
            ->join('diagnostico as d', 'd.id_diagnostico', '=', 's.id_diagnostico')
            ->where('fa.ci_paciente', $f->ci_paciente)
            ->orderByDesc('c.fecha')
            ->orderByDesc('c.id_consulta')
            ->limit(5)
            ->select('c.fecha', 'c.motivo', 'd.nombre as diagnostico', 'd.cie10')
            ->get();

        // Catálogo CIE agrupado para el selector
        $diagnosticos = Diagnostico::activos()
            ->orderBy('grupo')
            ->orderBy('nombre')
            ->get()
            ->groupBy('grupo');

        return view('consulta.create', compact('f', 'historial', 'diagnosticos'));
    }

    // -------------------------------------------------------------------------
    // Guardar la consulta (solo médico)
    // -------------------------------------------------------------------------
    public function store(Request $request, int $ficha)
    {
        $ci = $this->ciMedico();
        $this->fichaDelMedico($ficha, $ci); // 404 si no es de su agenda

        $datos = $request->validate([
            'motivo'         => ['required', 'string', 'max:500'],
            'tipo'           => ['required', Rule::in(['Consulta nueva', 'Control'])],
            'subjetivo'      => ['required', 'string', 'max:5000'],
            'objetivo'       => ['required', 'string', 'max:5000'],
            'id_diagnostico' => ['required', 'integer', Rule::exists('diagnostico', 'id_diagnostico')->where('estado', 'activo')],
            'plan'           => ['required', 'string', 'max:5000'],
            'receta'         => ['nullable', 'string', 'max:5000'],
        ], [
            'required'               => 'Este campo es obligatorio.',
            'max'                    => 'El texto es demasiado largo.',
            'in'                     => 'Opción no válida.',
            'id_diagnostico.required' => 'Elige un diagnóstico.',
            'id_diagnostico.exists'   => 'El diagnóstico elegido no es válido.',
        ]);

        $idConsulta = DB::transaction(function () use ($ficha, $ci, $datos) {
            // Se bloquea la ficha para que un doble clic no cree dos consultas
            $f = DB::table('ficha_admision')->where('id_ficha', $ficha)->lockForUpdate()->first();

            $yaTieneConsulta = ConsultaMedica::where('id_ficha', $ficha)->exists();

            if (!$f || $f->estado !== 'en_espera' || $yaTieneConsulta) {
                return null;
            }

            $hoy = now()->toDateString();

            $consulta = ConsultaMedica::create([
                'fecha'       => $hoy,
                'motivo'      => trim($datos['motivo']),
                'tipo'        => $datos['tipo'],
                'id_ficha'    => $ficha,
                'ci_empleado' => $ci,
            ]);

            $consulta->registroSoap()->create([
                'subjetivo'      => trim($datos['subjetivo']),
                'objetivo'       => trim($datos['objetivo']),
                'plan'           => trim($datos['plan']),
                'id_diagnostico' => $datos['id_diagnostico'],
            ]);

            if (trim($datos['receta'] ?? '') !== '') {
                $consulta->recetas()->create([
                    'fecha'    => $hoy,
                    'detalles' => trim($datos['receta']),
                ]);
            }

            DB::table('ficha_admision')->where('id_ficha', $ficha)->update(['estado' => 'atendida']);

            return $consulta->id_consulta;
        });

        if (!$idConsulta) {
            return redirect()->route('consulta.index')
                ->with('consulta_aviso', 'Esa ficha ya fue atendida o no está en espera.');
        }

        return redirect()->route('consulta.show', $idConsulta)
            ->with('consulta_ok', 'Consulta registrada. La ficha pasó a atendida.');
    }

    // -------------------------------------------------------------------------
    // Ver una consulta registrada (médico: las suyas; administrador: todas)
    // -------------------------------------------------------------------------
    public function show(int $consulta)
    {
        $u     = $this->usuario();
        $admin = $u->rol === 'administrador';

        $c = DB::table('consulta_medica as c')
            ->join('ficha_admision as f', 'f.id_ficha', '=', 'c.id_ficha')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->join('registro_soap as s', 's.id_consulta', '=', 'c.id_consulta')
            ->join('diagnostico as d', 'd.id_diagnostico', '=', 's.id_diagnostico')
            ->join('empleado as e', 'e.ci', '=', 'c.ci_empleado')
            ->where('c.id_consulta', $consulta)
            ->when(!$admin, fn ($q) => $q->where('c.ci_empleado', (string) $u->ci))
            ->select(
                'c.id_consulta', 'c.fecha', 'c.motivo', 'c.tipo', 'f.numero',
                'p.ci as ci_paciente', 'p.nombre', 'p.paterno', 'p.materno', 'p.sexo', 'p.fecha_nacimiento',
                's.subjetivo', 's.objetivo', 's.plan',
                'd.nombre as diagnostico', 'd.cie10', 'd.cie11',
                'e.nombre as medico_nombre', 'e.paterno as medico_paterno'
            )
            ->first();

        abort_unless($c, 404);
        $this->decorar($c);

        $recetas = DB::table('receta')->where('id_consulta', $consulta)->get();

        return view('consulta.show', compact('c', 'recetas'));
    }
}