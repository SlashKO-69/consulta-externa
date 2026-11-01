<?php

namespace App\Http\Controllers;

use App\Exports\ReporteExport;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;


class ReporteController extends Controller
{
    private const POR_PAGINA = 90;

    public function __construct(private ReporteService $reportes)
    {
    }

    // -------------------------------------------------------------------------
    // Pantalla
    // -------------------------------------------------------------------------
    public function index(Request $request)
    {
        $u     = Auth::user();
        $f     = $this->filtros($request);
        $datos = $this->reportes->generar($f['tipo'], $f);

        // Paginación sobre las filas ya armadas
        $total  = count($datos['filas']);
        $ultima = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, (int) $request->query('page', 1)), $ultima);

        $paginador = new LengthAwarePaginator(
            array_slice($datos['filas'], ($pagina - 1) * self::POR_PAGINA, self::POR_PAGINA),
            $total,
            self::POR_PAGINA,
            $pagina,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $especialidades = DB::table('empleado')
            ->where('rol', 'medico')
            ->whereNotNull('especialidad')
            ->distinct()
            ->orderBy('especialidad')
            ->pluck('especialidad');

        return view('reportes.index', [
            'f'              => Arr::except($f, ['medico_exacto']),
            'tipos'          => ReporteService::TIPOS,
            'estados'        => ReporteService::ESTADOS,
            'titulo'         => $datos['titulo'],
            'subtitulo'      => $this->subtitulo($f),
            'columnas'       => $datos['columnas'],
            'paginador'      => $paginador,
            'total'          => $total,
            'especialidades' => $especialidades,
            'esAdmin'        => $u->rol === 'administrador',
        ]);
    }

    // -------------------------------------------------------------------------
    // PDF
    // -------------------------------------------------------------------------
    public function pdf(Request $request)
    {
        $f     = $this->filtros($request);
        $datos = $this->reportes->generar($f['tipo'], $f);

        $orientacion = count($datos['columnas']) <= 7 ? 'portrait' : 'landscape';

        return Pdf::loadView('reportes.pdf', [
            'titulo'    => $datos['titulo'],
            'subtitulo' => $this->subtitulo($f),
            'columnas'  => $datos['columnas'],
            'filas'     => $datos['filas'],
            'emitido'   => now()->format('d/m/Y H:i'),
            'usuario'   => trim(Auth::user()->nombre . ' ' . Auth::user()->paterno),
        ])
            ->setPaper('a4', $orientacion)
            ->download($this->nombreArchivo($f) . '.pdf');
    }

    // -------------------------------------------------------------------------
    // Excel
    // -------------------------------------------------------------------------
    public function excel(Request $request)
    {
        $f     = $this->filtros($request);
        $datos = $this->reportes->generar($f['tipo'], $f);

        return Excel::download(
            new ReporteExport($datos['columnas'], $datos['filas'], $datos['titulo']),
            $this->nombreArchivo($f) . '.xlsx'
        );
    }

    // -------------------------------------------------------------------------
    // Filtros (se limpian aquí para que una fecha o un valor raro no dé error)
    // -------------------------------------------------------------------------
    private function filtros(Request $request): array
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->rol, ['administrador', 'medico'], true), 403);

        $t    = (string) $request->query('tipo', 'resumen');
        $tipo = isset(ReporteService::TIPOS[$t]) ? $t : 'resumen';

        $desde = $this->fecha($request->query('desde'), now()->startOfMonth());
        $hasta = $this->fecha($request->query('hasta'), now());

        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        if ($desde->diffInDays($hasta) > 366) {
            $desde = $hasta->copy()->subDays(366);
        }

        // El médico solo ve lo suyo, aunque cambie la dirección a mano
        $esMedico = $u->rol === 'medico';
        $medico   = $esMedico ? (string) $u->ci : $this->texto($request->query('medico'));

        $estado = (string) $request->query('estado', '');

        return [
            'tipo'          => $tipo,
            'desde'         => $desde->toDateString(),
            'hasta'         => $hasta->toDateString(),
            'especialidad'  => $this->texto($request->query('especialidad')) ?: null,
            'medico'        => $medico !== '' ? $medico : null,
            'medico_exacto' => $esMedico,
            'paciente'      => $this->texto($request->query('paciente')) ?: null,
            'estado'        => isset(ReporteService::ESTADOS[$estado]) ? $estado : null,
        ];
    }

    /** Texto de búsqueda limpio (sin espacios de más y con largo máximo). */
    private function texto($valor): string
    {
        return is_string($valor) ? trim(mb_substr($valor, 0, 80)) : '';
    }

    private function fecha($valor, Carbon $porDefecto): Carbon
    {
        if (!is_string($valor) || $valor === '') {
            return $porDefecto->copy()->startOfDay();
        }

        try {
            $f = Carbon::createFromFormat('!Y-m-d', $valor);
        } catch (\Throwable $e) {
            $f = false;
        }

        return $f instanceof Carbon ? $f : $porDefecto->copy()->startOfDay();
    }

    private function subtitulo(array $f): string
    {
        $t = 'Del ' . Carbon::parse($f['desde'])->format('d/m/Y')
           . ' al ' . Carbon::parse($f['hasta'])->format('d/m/Y');

        if ($f['especialidad']) {
            $t .= ' · Especialidad: ' . $f['especialidad'];
        }

        if ($f['medico']) {
            if ($f['medico_exacto']) {
                $m = DB::table('empleado')->where('ci', $f['medico'])->first(['nombre', 'paterno']);
                $t .= ' · Médico: ' . ($m ? $m->nombre . ' ' . $m->paterno : $f['medico']);
            } else {
                $t .= ' · Médico: «' . $f['medico'] . '»';
            }
        }

        if ($f['paciente']) {
            $t .= ' · Paciente: «' . $f['paciente'] . '»';
        }

        // El estado de la ficha solo se aplica al cuaderno de admisión
        if ($f['estado'] && $f['tipo'] === 'admision') {
            $t .= ' · Estado: ' . ReporteService::ESTADOS[$f['estado']];
        }

        return $t;
    }

    private function nombreArchivo(array $f): string
    {
        return 'reporte-' . $f['tipo'] . '-' . $f['desde'] . '-' . $f['hasta'];
    }
}