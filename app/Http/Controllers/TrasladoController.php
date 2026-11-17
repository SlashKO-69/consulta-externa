<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrasladoController extends Controller
{
    /* ---------- Ayudas ---------- */

    private function centro(): string
    {
        return config('centro.nombre');
    }

    private function base()
    {
        return DB::table('traslado as t')
            ->join('consulta_medica as c', 'c.id_consulta', '=', 't.id_consulta')
            ->join('ficha_admision as f', 'f.id_ficha', '=', 'c.id_ficha')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->join('empleado as m', 'm.ci', '=', 'c.ci_empleado')
            ->leftJoin('registro_soap as s', 's.id_consulta', '=', 'c.id_consulta')
            ->leftJoin('diagnostico as d', 'd.id_diagnostico', '=', 's.id_diagnostico')
            ->leftJoin('triaje as tr', 'tr.id_ficha', '=', 'f.id_ficha')
            ->select(
                't.*',
                'c.ci_empleado as ci_medico', 'c.motivo',
                'p.ci as ci_paciente', 'p.nombre as p_nombre', 'p.paterno as p_paterno',
                'p.materno as p_materno', 'p.fecha_nacimiento', 'p.sexo', 'p.celular',
                'm.nombre as m_nombre', 'm.paterno as m_paterno', 'm.especialidad',
                's.subjetivo', 's.objetivo', 's.plan',
                'd.nombre as diagnostico', 'd.cie10', 'd.cie11',
                'tr.peso', 'tr.altura', 'tr.temperatura', 'tr.presion_arterial', 'tr.frecuencia_cardiaca'
            );
    }

    private function esContra($t): bool
    {
        return $t->centro_recibido === $this->centro();
    }

    /** El médico solo ve lo suyo; admisión y administrador ven todo. */
    private function cargar(int $id)
    {
        $t = $this->base()->where('t.id_traslado', $id)->first();
        abort_if(!$t, 404);

        $u = auth()->user();
        if ($u->rol === 'medico' && $t->ci_medico !== $u->ci) {
            abort(403);
        }

        return $t;
    }

    /** Consulta del médico logueado (el administrador queda en solo lectura). */
    private function consultaPropia(int $id)
    {
        $u = auth()->user();
        abort_if($u->rol !== 'medico', 403);

        $c = DB::table('consulta_medica as c')
            ->join('ficha_admision as f', 'f.id_ficha', '=', 'c.id_ficha')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->where('c.id_consulta', $id)
            ->select('c.id_consulta', 'c.ci_empleado', 'p.nombre', 'p.paterno', 'p.materno')
            ->first();

        abort_if(!$c, 404);
        abort_if($c->ci_empleado !== $u->ci, 403);

        return $c;
    }

    private function referenciaDe(int $consulta)
    {
        return DB::table('traslado')
            ->where('id_consulta', $consulta)
            ->where('centro_envio', $this->centro())
            ->first();
    }

    private function puedeContra($t): bool
    {
        $u = auth()->user();
        if ($this->esContra($t)) {
            return false;
        }
        return $u->rol === 'admision' || ($u->rol === 'medico' && $t->ci_medico === $u->ci);
    }

    /* ---------- Lista ---------- */

    public function index(Request $request)
    {
        $u = auth()->user();

        $q = $this->base()->orderByDesc('t.fecha')->orderByDesc('t.hora');

        if ($u->rol === 'medico') {
            $q->where('c.ci_empleado', $u->ci);
        }
        if ($request->filled('fecha')) {
            $q->where('t.fecha', $request->fecha);
        }

        $traslados = $q->paginate(20)->withQueryString();
        $centro = $this->centro();

        return view('traslados.index', compact('traslados', 'centro'));
    }

    /* ---------- Referencia ---------- */

    public function create(int $consulta)
    {
        $c = $this->consultaPropia($consulta);

        if ($existente = $this->referenciaDe($consulta)) {
            return redirect()->route('traslados.show', $existente->id_traslado)
                ->with('info', 'Esta consulta ya tiene una referencia.');
        }

        return view('traslados.form', [
            'modo'     => 'referencia',
            'titulo'   => 'Referir paciente',
            'accion'   => route('traslados.store', $consulta),
            'paciente' => trim("$c->nombre $c->paterno $c->materno"),
            'centro'   => old('centro_recibido'),
        ]);
    }

    public function store(Request $request, int $consulta)
    {
        $this->consultaPropia($consulta);

        if ($existente = $this->referenciaDe($consulta)) {
            return redirect()->route('traslados.show', $existente->id_traslado);
        }

        $datos = $request->validate([
            'centro_recibido' => 'required|string|max:150',
            'detalle'         => 'required|string|max:3000',
        ]);

        $id = DB::table('traslado')->insertGetId([
            'fecha'           => now()->toDateString(),
            'hora'            => now()->format('H:i:s'),
            'detalle'         => $datos['detalle'],
            'centro_envio'    => $this->centro(),
            'centro_recibido' => $datos['centro_recibido'],
            'id_consulta'     => $consulta,
        ], 'id_traslado');

        return redirect()->route('traslados.show', $id)->with('ok', 'Referencia registrada.');
    }

    /* ---------- Contra-referencia ---------- */

    public function contra(int $id)
    {
        $t = $this->cargar($id);
        abort_unless($this->puedeContra($t), 403);

        return view('traslados.form', [
            'modo'     => 'contra',
            'titulo'   => 'Registrar contra-referencia',
            'accion'   => route('traslados.contra.store', $id),
            'paciente' => trim("$t->p_nombre $t->p_paterno $t->p_materno"),
            'centro'   => old('centro_envio', $t->centro_recibido),
        ]);
    }

    public function storeContra(Request $request, int $id)
    {
        $t = $this->cargar($id);
        abort_unless($this->puedeContra($t), 403);

        $datos = $request->validate([
            'centro_envio' => 'required|string|max:150',
            'detalle'      => 'required|string|max:3000',
        ]);

        $nuevo = DB::table('traslado')->insertGetId([
            'fecha'           => now()->toDateString(),
            'hora'            => now()->format('H:i:s'),
            'detalle'         => $datos['detalle'],
            'centro_envio'    => $datos['centro_envio'],
            'centro_recibido' => $this->centro(),
            'id_consulta'     => $t->id_consulta,
        ], 'id_traslado');

        return redirect()->route('traslados.show', $nuevo)->with('ok', 'Contra-referencia registrada.');
    }

    /* ---------- Ver y PDF ---------- */

    public function show(int $id)
    {
        $t = $this->cargar($id);
        $esContra = $this->esContra($t);

        $contras = collect();
        if (!$esContra) {
            $contras = $this->base()
                ->where('t.id_consulta', $t->id_consulta)
                ->where('t.centro_recibido', $this->centro())
                ->orderBy('t.fecha')->orderBy('t.hora')
                ->get();
        }

        return view('traslados.show', [
            't'           => $t,
            'esContra'    => $esContra,
            'contras'     => $contras,
            'puedeContra' => $this->puedeContra($t),
        ]);
    }

    public function pdf(int $id)
    {
        $t = $this->cargar($id);

        $edad = $t->fecha_nacimiento ? Carbon::parse($t->fecha_nacimiento)->age : null;

        return Pdf::loadView('traslados.pdf', [
            't'        => $t,
            'esContra' => $this->esContra($t),
            'edad'     => $edad,
            'centro'   => $this->centro(),
        ])->setPaper('letter')->stream('traslado-' . $t->id_traslado . '.pdf');
    }
}