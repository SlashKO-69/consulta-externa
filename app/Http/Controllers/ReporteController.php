<?php

namespace App\Http\Controllers;

use App\Exports\ReporteExport;
use App\Services\ReporteGraficoService;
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

    /** Gráficos que se incluyen en el PDF, en este orden (clave => título). */
    private const GRAFICOS = [
        'grafEstado'       => 'Fichas por estado',
        'grafCanal'        => 'Fichas por canal',
        'grafEspecialidad' => 'Atenciones por especialidad',
        'grafDia'          => 'Atenciones en el tiempo',
        'grafEdad'         => 'Enfermedades más frecuentes por grupo de edad',
        'grafEpoca'        => 'Enfermedades por época del año',
        'grafDiagnostico'  => 'Diagnósticos más frecuentes (CIE-10)',
        'grafMedico'       => 'Pacientes atendidos por médico y especialidad',
    ];

    public function __construct(
        private ReporteService $reportes,
        private ReporteGraficoService $graficos
    ) {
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

        return view('reportes.index', [
            'f'              => Arr::except($f, ['medico_exacto']),
            'tipos'          => ReporteService::TIPOS,
            'estados'        => ReporteService::ESTADOS,
            'titulo'         => $datos['titulo'],
            'subtitulo'      => $this->subtitulo($f),
            'columnas'       => $datos['columnas'],
            'paginador'      => $paginador,
            'total'          => $total,
            'especialidades' => $this->especialidades(),
            'esAdmin'        => $u->rol === 'administrador',
        ]);
    }

    // -------------------------------------------------------------------------
    // Gráficos (pantalla)
    // -------------------------------------------------------------------------
    public function graficos(Request $request)
    {
        $u = Auth::user();
        $f = $this->filtros($request);

        return view('reportes.graficos', [
            'f'              => Arr::except($f, ['medico_exacto']),
            'tipos'          => ReporteService::TIPOS,
            'subtitulo'      => $this->subtitulo($f),
            'g'              => $this->graficos->generar($f),
            'especialidades' => $this->especialidades(),
            'esAdmin'        => $u->rol === 'administrador',
        ]);
    }

    // -------------------------------------------------------------------------
    // Gráficos (PDF): el navegador manda las imágenes de las gráficas
    // -------------------------------------------------------------------------
    public function graficosPdf(Request $request)
    {
        $f = $this->filtros($request);   // los filtros viajan en la dirección (query string)
        $g = $this->graficos->generar($f);

        // Solo se aceptan los gráficos conocidos y que sean imágenes PNG de tamaño razonable
        $imagenes = [];
        foreach (self::GRAFICOS as $clave => $nombre) {
            $img = $request->input('img.' . $clave);

            if (is_string($img)
                && str_starts_with($img, 'data:image/png;base64,')
                && strlen($img) < 2_500_000) {
                $imagenes[] = ['nombre' => $nombre, 'src' => $img];
            }
        }

        return Pdf::loadView('reportes.graficos_pdf', [
            'subtitulo'  => $this->subtitulo($f),
            'totales'    => $g['totales'],
            'resumen'    => $g['resumen'],
            'destacados' => $g['destacados'],
            'imagenes'   => $imagenes,
            'emitido'    => now()->format('d/m/Y H:i'),
            'usuario'    => trim(Auth::user()->nombre . ' ' . Auth::user()->paterno),
        ])
            ->setPaper('a4', 'portrait')
            ->download('graficos-' . $f['desde'] . '-' . $f['hasta'] . '.pdf');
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

    private function especialidades()
    {
        return DB::table('empleado')
            ->where('rol', 'medico')
            ->whereNotNull('especialidad')
            ->distinct()
            ->orderBy('especialidad')
            ->pluck('especialidad');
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