<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReporteGraficoService
{
    private const GRUPOS_EDAD = [
        '0-4 años', '5-11 años', '12-17 años', '18-29 años',
        '30-44 años', '45-59 años', '60 años o más',
    ];

    private const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    private const MESES_LARGO = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];

    /** Grupo de edad (0 a 6) del paciente a la fecha de la consulta. */
    private const GRUPO_EDAD_SQL = "CASE
        WHEN date_part('year', age(c.fecha, p.fecha_nacimiento)) < 5  THEN 0
        WHEN date_part('year', age(c.fecha, p.fecha_nacimiento)) < 12 THEN 1
        WHEN date_part('year', age(c.fecha, p.fecha_nacimiento)) < 18 THEN 2
        WHEN date_part('year', age(c.fecha, p.fecha_nacimiento)) < 30 THEN 3
        WHEN date_part('year', age(c.fecha, p.fecha_nacimiento)) < 45 THEN 4
        WHEN date_part('year', age(c.fecha, p.fecha_nacimiento)) < 60 THEN 5
        ELSE 6 END";

    /**
     * Todo lo que necesitan los gráficos.
     * Series simples: ['labels' => [...], 'data' => [...]]
     * Series múltiples: ['labels' => [...], 'series' => [['label' => ..., 'data' => [...]], ...]]
     */
    public function generar(array $f): array
    {
        $estado = $this->porEstado($f);
        $diag   = $this->topDiagnosticos($f);
        $edad   = $this->porEdad($f);
        $epoca  = $this->porEpoca($f);

        [$medico, $destacados] = $this->porMedicoEspecialidad($f);

        $totales = [
            'fichas'     => array_sum($estado['data']),
            'atendidas'  => $this->valor($estado, 'Atendida'),
            'no_asistio' => $this->valor($estado, 'No asistió'),
            'canceladas' => $this->valor($estado, 'Cancelada'),
            'consultas'  => (int) $this->consultas($f)->count(),
        ];

        return [
            'totales'      => $totales,
            'resumen'      => $this->resumen($diag, $epoca, $edad, $destacados),
            'estado'       => $estado,
            'canal'        => $this->porCanal($f),
            'especialidad' => $this->porEspecialidad($f),
            'dia'          => $this->porDia($f),
            'diagnostico'  => $diag,
            'edad'         => $edad,
            'epoca'        => $epoca,
            'medico'       => $medico,
            'destacados'   => $destacados,
        ];
    }

    // -------------------------------------------------------------------------
    // Consultas base (cada una aplica los mismos filtros del reporte)
    // -------------------------------------------------------------------------
    private function consultas(array $f): Builder
    {
        $q = DB::table('consulta_medica as c')
            ->join('empleado as m', 'm.ci', '=', 'c.ci_empleado')
            ->leftJoin('ficha_admision as f', 'f.id_ficha', '=', 'c.id_ficha')
            ->leftJoin('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->whereBetween('c.fecha', [$f['desde'], $f['hasta']]);

        return $this->filtrar($q, $f);
    }

    /** Consultas con su diagnóstico (alias s = registro_soap, d = diagnostico). */
    private function conDiagnostico(array $f): Builder
    {
        return $this->consultas($f)
            ->join('registro_soap as s', 's.id_consulta', '=', 'c.id_consulta')
            ->join('diagnostico as d', 'd.id_diagnostico', '=', 's.id_diagnostico');
    }

    private function fichas(array $f): Builder
    {
        $q = DB::table('ficha_admision as f')
            ->leftJoin('agenda as a', 'a.id_agenda', '=', 'f.id_agenda')
            ->leftJoin('empleado as m', 'm.ci', '=', 'a.ci_empleado')
            ->leftJoin('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->whereBetween('f.fecha', [$f['desde'], $f['hasta']]);

        return $this->filtrar($q, $f);
    }

    /** Filtros comunes: especialidad, médico y paciente (alias m y p). */
    private function filtrar(Builder $q, array $f): Builder
    {
        if (!empty($f['especialidad'])) {
            $q->where('m.especialidad', $f['especialidad']);
        }

        if (!empty($f['medico'])) {
            if (!empty($f['medico_exacto'])) {
                $q->where('m.ci', $f['medico']);
            } else {
                $like = '%' . $f['medico'] . '%';
                $q->where(function ($w) use ($like) {
                    $w->where('m.ci', 'ilike', $like)
                      ->orWhere('m.nombre', 'ilike', $like)
                      ->orWhere('m.paterno', 'ilike', $like)
                      ->orWhereRaw("(m.nombre || ' ' || m.paterno) ilike ?", [$like]);
                });
            }
        }

        if (!empty($f['paciente'])) {
            $like = '%' . $f['paciente'] . '%';
            $q->where(function ($w) use ($like) {
                $w->where('p.ci', 'ilike', $like)
                  ->orWhere('p.nombre', 'ilike', $like)
                  ->orWhere('p.paterno', 'ilike', $like)
                  ->orWhereRaw("(p.nombre || ' ' || p.paterno) ilike ?", [$like]);
            });
        }

        return $q;
    }

    // -------------------------------------------------------------------------
    // Series simples
    // -------------------------------------------------------------------------
    private function porEstado(array $f): array
    {
        $filas = $this->fichas($f)
            ->selectRaw('f.estado as clave, count(*) as total')
            ->groupBy('f.estado')
            ->orderByDesc('total')
            ->get();

        return $this->serie($filas, function ($clave) {
            return ReporteService::ESTADOS[$clave] ?? Str::headline((string) $clave);
        });
    }

    private function porCanal(array $f): array
    {
        $filas = $this->fichas($f)
            ->selectRaw("coalesce(f.canal, 'sin dato') as clave, count(*) as total")
            ->groupBy('clave')
            ->orderByDesc('total')
            ->get();

        return $this->serie($filas, fn ($clave) => ucfirst((string) $clave));
    }

    private function porEspecialidad(array $f): array
    {
        $filas = $this->consultas($f)
            ->selectRaw("coalesce(m.especialidad, 'Sin especialidad') as clave, count(*) as total")
            ->groupBy('clave')
            ->orderByDesc('total')
            ->get();

        return $this->serie($filas, fn ($clave) => (string) $clave);
    }

    private function topDiagnosticos(array $f): array
    {
        $filas = $this->conDiagnostico($f)
            ->selectRaw('d.cie10 as cie10, d.nombre as nombre, count(*) as total')
            ->groupBy('d.id_diagnostico', 'd.cie10', 'd.nombre')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $labels = [];
        $data   = [];
        foreach ($filas as $r) {
            $labels[] = $r->cie10 . ' ' . Str::limit($r->nombre, 28);
            $data[]   = (int) $r->total;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Atenciones por día; si el rango es largo se agrupa por mes. */
    private function porDia(array $f): array
    {
        $desde = Carbon::parse($f['desde'])->startOfDay();
        $hasta = Carbon::parse($f['hasta'])->startOfDay();
        $mensual = $desde->diffInDays($hasta) > 62;

        $formatoSql = $mensual ? 'YYYY-MM' : 'YYYY-MM-DD';

        $filas = $this->consultas($f)
            ->selectRaw("to_char(c.fecha, '{$formatoSql}') as clave, count(*) as total")
            ->groupBy('clave')
            ->pluck('total', 'clave');

        $labels = [];
        $data   = [];

        if ($mensual) {
            $periodo = CarbonPeriod::create($desde->copy()->startOfMonth(), '1 month', $hasta);
            foreach ($periodo as $d) {
                $labels[] = $d->format('m/Y');
                $data[]   = (int) ($filas[$d->format('Y-m')] ?? 0);
            }
        } else {
            foreach (CarbonPeriod::create($desde, '1 day', $hasta) as $d) {
                $labels[] = $d->format('d/m');
                $data[]   = (int) ($filas[$d->format('Y-m-d')] ?? 0);
            }
        }

        return ['labels' => $labels, 'data' => $data, 'mensual' => $mensual];
    }

    // -------------------------------------------------------------------------
    // Enfermedades por grupo de edad (barras apiladas)
    // -------------------------------------------------------------------------
    private function porEdad(array $f): array
    {
        $filas = $this->conDiagnostico($f)
            ->whereNotNull('p.fecha_nacimiento')
            ->selectRaw(self::GRUPO_EDAD_SQL . ' as rango_edad, d.id_diagnostico as id, d.cie10 as cie10, d.nombre as nombre, count(*) as total')
            ->groupByRaw(self::GRUPO_EDAD_SQL . ', d.id_diagnostico, d.cie10, d.nombre')
            ->get();

        $n = count(self::GRUPOS_EDAD);

        $porDiag = [];   // id => total general
        $nombres = [];   // id => texto para la leyenda
        foreach ($filas as $r) {
            $id = (int) $r->id;
            $porDiag[$id] = ($porDiag[$id] ?? 0) + (int) $r->total;
            $nombres[$id] = $r->cie10 . ' ' . Str::limit($r->nombre, 24);
        }
        arsort($porDiag);
        $top = array_slice(array_keys($porDiag), 0, 5);

        // matriz[id | 'otros'][grupo] = total
        $matriz = [];
        foreach ($filas as $r) {
            $id = (int) $r->id;
            $k  = in_array($id, $top, true) ? $id : 'otros';
            $g  = (int) $r->rango_edad;
            $matriz[$k][$g] = ($matriz[$k][$g] ?? 0) + (int) $r->total;
        }

        $series = [];
        foreach ($top as $id) {
            $series[] = ['label' => $nombres[$id], 'data' => $this->vector($matriz[$id] ?? [], $n)];
        }
        if (isset($matriz['otros'])) {
            $series[] = ['label' => 'Otros', 'data' => $this->vector($matriz['otros'], $n)];
        }

        return ['labels' => self::GRUPOS_EDAD, 'series' => $series];
    }

    // -------------------------------------------------------------------------
    // Enfermedades por época del año (líneas por mes, enero a diciembre)
    // -------------------------------------------------------------------------
    private function porEpoca(array $f): array
    {
        $filas = $this->conDiagnostico($f)
            ->selectRaw("date_part('month', c.fecha) as mes, d.id_diagnostico as id, d.cie10 as cie10, d.nombre as nombre, count(*) as total")
            ->groupByRaw("date_part('month', c.fecha), d.id_diagnostico, d.cie10, d.nombre")
            ->get();

        $porDiag = [];
        $nombres = [];
        foreach ($filas as $r) {
            $id = (int) $r->id;
            $porDiag[$id] = ($porDiag[$id] ?? 0) + (int) $r->total;
            $nombres[$id] = $r->cie10 . ' ' . Str::limit($r->nombre, 24);
        }
        arsort($porDiag);
        $top = array_slice(array_keys($porDiag), 0, 4);

        $matriz = [];
        foreach ($filas as $r) {
            $id = (int) $r->id;
            if (in_array($id, $top, true)) {
                $m = (int) $r->mes - 1;
                $matriz[$id][$m] = ($matriz[$id][$m] ?? 0) + (int) $r->total;
            }
        }

        $series = [];
        foreach ($top as $id) {
            $series[] = ['label' => $nombres[$id], 'data' => $this->vector($matriz[$id] ?? [], 12)];
        }

        // Total de atenciones de cada mes (para la tarjeta de hallazgos)
        $porMes = $this->consultas($f)
            ->selectRaw("date_part('month', c.fecha) as mes, count(*) as total")
            ->groupByRaw("date_part('month', c.fecha)")
            ->get();

        $totalMes = array_fill(0, 12, 0);
        foreach ($porMes as $r) {
            $totalMes[(int) $r->mes - 1] = (int) $r->total;
        }

        return ['labels' => self::MESES, 'series' => $series, 'totalMes' => $totalMes];
    }

    // -------------------------------------------------------------------------
    // Médico con más pacientes por especialidad
    // -------------------------------------------------------------------------
    private function porMedicoEspecialidad(array $f): array
    {
        $filas = $this->consultas($f)
            ->selectRaw("trim(m.nombre || ' ' || m.paterno) as medico,
                         coalesce(m.especialidad, 'Sin especialidad') as esp,
                         count(distinct f.ci_paciente) as pacientes,
                         count(*) as atenciones")
            ->groupBy('m.ci', 'm.nombre', 'm.paterno', 'm.especialidad')
            ->get()
            ->map(fn ($r) => [
                'medico'     => (string) $r->medico,
                'esp'        => (string) $r->esp,
                'pacientes'  => (int) $r->pacientes,
                'atenciones' => (int) $r->atenciones,
            ])
            ->all();

        // Orden: especialidad y, dentro de ella, más pacientes primero
        $porEsp = function ($a, $b) {
            return [$a['esp'], -$a['pacientes']] <=> [$b['esp'], -$b['pacientes']];
        };
        usort($filas, $porEsp);

        // Médico destacado de cada especialidad
        $destacados = [];
        foreach ($filas as $r) {
            if (!isset($destacados[$r['esp']])) {
                $destacados[$r['esp']] = [
                    'especialidad' => $r['esp'],
                    'medico'       => $r['medico'],
                    'pacientes'    => $r['pacientes'],
                    'atenciones'   => $r['atenciones'],
                ];
            }
        }
        $destacados = array_values($destacados);

        // Para el gráfico: los 15 con más pacientes, agrupados por especialidad
        $top = $filas;
        usort($top, fn ($a, $b) => $b['pacientes'] <=> $a['pacientes']);
        $top = array_slice($top, 0, 15);
        usort($top, $porEsp);

        $labels = array_column($top, 'medico');
        $esps   = array_values(array_unique(array_column($top, 'esp')));

        $series = [];
        foreach ($esps as $e) {
            $series[] = [
                'label' => $e,
                'data'  => array_map(fn ($r) => $r['esp'] === $e ? $r['pacientes'] : null, $top),
            ];
        }

        return [['labels' => $labels, 'series' => $series], $destacados];
    }

    // -------------------------------------------------------------------------
    // Tarjetas de hallazgos
    // -------------------------------------------------------------------------
    private function resumen(array $diag, array $epoca, array $edad, array $destacados): array
    {
        $dx = null;
        if (!empty($diag['labels'])) {
            $dx = ['texto' => $diag['labels'][0], 'detalle' => $diag['data'][0] . ' casos en el período'];
        }

        $mes = null;
        $maxMes = max($epoca['totalMes']);
        if ($maxMes > 0) {
            $i   = array_search($maxMes, $epoca['totalMes'], true);
            $mes = ['texto' => self::MESES_LARGO[$i], 'detalle' => $maxMes . ' atenciones'];
        }

        $gedad = null;
        $sumas = array_fill(0, count(self::GRUPOS_EDAD), 0);
        foreach ($edad['series'] as $s) {
            foreach ($s['data'] as $i => $v) {
                $sumas[$i] += $v;
            }
        }
        $maxEdad = max($sumas);
        if ($maxEdad > 0) {
            $i     = array_search($maxEdad, $sumas, true);
            $gedad = ['texto' => self::GRUPOS_EDAD[$i], 'detalle' => $maxEdad . ' atenciones'];
        }

        $med = null;
        foreach ($destacados as $d) {
            if ($med === null || $d['pacientes'] > $med['pacientes']) {
                $med = $d;
            }
        }
        $medico = $med
            ? ['texto' => $med['medico'], 'detalle' => $med['pacientes'] . ' pacientes · ' . $med['especialidad']]
            : null;

        return ['diagnostico' => $dx, 'mes' => $mes, 'edad' => $gedad, 'medico' => $medico];
    }

    // -------------------------------------------------------------------------
    // Utilidades
    // -------------------------------------------------------------------------
    private function serie($filas, callable $nombre): array
    {
        $labels = [];
        $data   = [];

        foreach ($filas as $r) {
            $labels[] = $nombre($r->clave);
            $data[]   = (int) $r->total;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Arma un arreglo de $n posiciones (0 donde no hay dato). */
    private function vector(array $mapa, int $n): array
    {
        $v = [];
        for ($i = 0; $i < $n; $i++) {
            $v[] = (int) ($mapa[$i] ?? 0);
        }

        return $v;
    }

    private function valor(array $serie, string $label): int
    {
        $i = array_search($label, $serie['labels'], true);

        return $i === false ? 0 : (int) $serie['data'][$i];
    }
}