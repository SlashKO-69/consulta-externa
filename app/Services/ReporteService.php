<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;


class ReporteService
{
    public const TIPOS = [
        'resumen'    => 'Resumen',
        'admision'   => 'Cuaderno de admisión',
        'triaje'     => 'Cuaderno de triaje',
        'consulta'   => 'Cuaderno de consulta',
        'morbilidad' => 'Morbilidad',
    ];

    public const ESTADOS = [
        'atendida'   => 'Atendida',
        'no_asistio' => 'No asistió',
        'cancelada'  => 'Cancelada',
        'reservada'  => 'Reservada',
        'admitida'   => 'Admitida',
        'en_espera'  => 'En espera',
    ];

    /** @return array{titulo: string, columnas: array, filas: array} */
    public function generar(string $tipo, array $f): array
    {
        return match ($tipo) {
            'admision'   => $this->admision($f),
            'triaje'     => $this->triaje($f),
            'consulta'   => $this->consulta($f),
            'morbilidad' => $this->morbilidad($f),
            default      => $this->resumen($f),
        };
    }

    // -------------------------------------------------------------------------
    // Resumen
    // -------------------------------------------------------------------------
    private function resumen(array $f): array
    {
        $fichas = fn () => $this->filtrar(
            DB::table('ficha_admision as f')
                ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
                ->leftJoin('agenda as a', 'a.id_agenda', '=', 'f.id_agenda')
                ->leftJoin('empleado as m', 'm.ci', '=', 'a.ci_empleado')
                ->whereBetween('f.fecha', [$f['desde'], $f['hasta']]),
            'm', $f
        );

        $consultas = fn () => $this->filtrar(
            DB::table('consulta_medica as c')
                ->join('ficha_admision as fa', 'fa.id_ficha', '=', 'c.id_ficha')
                ->join('paciente as p', 'p.ci', '=', 'fa.ci_paciente')
                ->join('empleado as m', 'm.ci', '=', 'c.ci_empleado')
                ->whereBetween('c.fecha', [$f['desde'], $f['hasta']]),
            'm', $f
        );

        $porEstado = $fichas()
            ->select('f.estado', DB::raw('count(*) as n'))
            ->groupBy('f.estado')
            ->pluck('n', 'estado');

        $n = fn (string $estado) => (int) ($porEstado[$estado] ?? 0);

        $recetas = $this->filtrar(
            DB::table('receta as r')
                ->join('consulta_medica as c', 'c.id_consulta', '=', 'r.id_consulta')
                ->join('ficha_admision as fa', 'fa.id_ficha', '=', 'c.id_ficha')
                ->join('paciente as p', 'p.ci', '=', 'fa.ci_paciente')
                ->join('empleado as m', 'm.ci', '=', 'c.ci_empleado')
                ->whereBetween('c.fecha', [$f['desde'], $f['hasta']]),
            'm', $f
        )->count();

        $filas = [
            ['Fichas emitidas',                                        (int) $porEstado->sum()],
            ['Fichas atendidas',                                       $n('atendida')],
            ['Fichas con inasistencia',                                $n('no_asistio')],
            ['Fichas canceladas',                                      $n('cancelada')],
            ['Fichas pendientes (reservadas, admitidas o en espera)',  $n('reservada') + $n('admitida') + $n('en_espera')],
            ['Consultas registradas',                                  (int) $consultas()->count()],
            ['Consultas nuevas',                                       (int) $consultas()->where('c.tipo', 'Consulta nueva')->count()],
            ['Controles',                                              (int) $consultas()->where('c.tipo', 'Control')->count()],
            ['Pacientes distintos atendidos',                          (int) $consultas()->distinct()->count('fa.ci_paciente')],
            ['Recetas emitidas',                                       (int) $recetas],
        ];

        return ['titulo' => 'Resumen de atención', 'columnas' => ['Concepto', 'Cantidad'], 'filas' => $filas];
    }

    // -------------------------------------------------------------------------
    // Cuaderno de admisión (fichas)
    // -------------------------------------------------------------------------
    private function admision(array $f): array
    {
        $q = $this->filtrar(
            DB::table('ficha_admision as f')
                ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
                ->leftJoin('agenda as a', 'a.id_agenda', '=', 'f.id_agenda')
                ->leftJoin('empleado as m', 'm.ci', '=', 'a.ci_empleado')
                ->whereBetween('f.fecha', [$f['desde'], $f['hasta']]),
            'm', $f
        );

        if (!empty($f['estado'])) {
            $q->where('f.estado', $f['estado']);
        }

        $rows = $q
            ->orderBy('f.fecha')->orderBy('f.hora')->orderBy('f.numero')
            ->selectRaw("f.fecha, f.hora, f.numero, f.canal, f.estado,
                         p.nombre, p.paterno, p.materno, p.ci, p.sexo,
                         date_part('year', age(f.fecha, p.fecha_nacimiento))::int as edad,
                         m.nombre as medico_nombre, m.paterno as medico_paterno, m.especialidad")
            ->get();

        $filas = $rows->map(fn ($r) => [
            $this->fecha($r->fecha),
            $this->hora($r->hora),
            $r->numero,
            $this->nombre($r),
            $r->ci,
            $r->edad,
            $this->sexo($r->sexo),
            ucfirst((string) $r->canal),
            $this->medico($r),
            $r->especialidad,
            self::ESTADOS[$r->estado] ?? ucfirst((string) $r->estado),
        ])->all();

        return [
            'titulo'   => 'Cuaderno de admisión',
            'columnas' => ['Fecha', 'Hora', 'Ficha', 'Paciente', 'CI', 'Edad', 'Sexo', 'Canal', 'Médico', 'Especialidad', 'Estado'],
            'filas'    => $filas,
        ];
    }

    // -------------------------------------------------------------------------
    // Cuaderno de triaje
    // -------------------------------------------------------------------------
    private function triaje(array $f): array
    {
        $rows = $this->filtrar(
            DB::table('triaje as t')
                ->join('ficha_admision as fa', 'fa.id_ficha', '=', 't.id_ficha')
                ->join('paciente as p', 'p.ci', '=', 'fa.ci_paciente')
                ->join('empleado as en', 'en.ci', '=', 't.ci_empleado')
                ->leftJoin('agenda as a', 'a.id_agenda', '=', 'fa.id_agenda')
                ->leftJoin('empleado as m', 'm.ci', '=', 'a.ci_empleado')
                ->whereBetween('t.fecha', [$f['desde'], $f['hasta']]),
            'm', $f
        )
            ->orderBy('t.fecha')->orderBy('t.hora')
            ->selectRaw("t.fecha, t.hora, t.presion_arterial, t.temperatura, t.frecuencia_cardiaca,
                         t.peso, t.altura, t.imc, t.motivo_evaluacion,
                         p.nombre, p.paterno, p.materno, p.ci,
                         date_part('year', age(t.fecha, p.fecha_nacimiento))::int as edad,
                         en.nombre as enfermero_nombre, en.paterno as enfermero_paterno")
            ->get();

        $filas = $rows->map(fn ($r) => [
            $this->fecha($r->fecha),
            $this->hora($r->hora),
            $this->nombre($r),
            $r->ci,
            $r->edad,
            $r->presion_arterial,
            $this->num($r->temperatura, 1),
            $r->frecuencia_cardiaca,
            $this->num($r->peso, 1),
            $this->num($r->altura, 0),
            $this->num($r->imc, 1),
            $r->motivo_evaluacion,
            trim(($r->enfermero_nombre ?? '') . ' ' . ($r->enfermero_paterno ?? '')),
        ])->all();

        return [
            'titulo'   => 'Cuaderno de triaje',
            'columnas' => ['Fecha', 'Hora', 'Paciente', 'CI', 'Edad', 'Presión', 'Temp. °C', 'FC', 'Peso kg', 'Talla cm', 'IMC', 'Motivo', 'Enfermero'],
            'filas'    => $filas,
        ];
    }

    // -------------------------------------------------------------------------
    // Cuaderno de consulta
    // -------------------------------------------------------------------------
    private function consulta(array $f): array
    {
        $rows = $this->filtrar($this->baseConsultas($f), 'm', $f)
            ->orderBy('c.fecha')->orderBy('c.id_consulta')
            ->selectRaw("c.fecha, c.motivo, c.tipo,
                         p.nombre, p.paterno, p.materno, p.ci, p.sexo,
                         date_part('year', age(c.fecha, p.fecha_nacimiento))::int as edad,
                         d.nombre as diagnostico, d.cie10, d.cie11,
                         m.nombre as medico_nombre, m.paterno as medico_paterno")
            ->get();

        $filas = $rows->map(fn ($r) => [
            $this->fecha($r->fecha),
            $this->nombre($r),
            $r->ci,
            $r->edad,
            $this->sexo($r->sexo),
            $r->motivo,
            $r->tipo,
            $r->diagnostico,
            $r->cie10,
            $r->cie11,
            $this->medico($r),
        ])->all();

        return [
            'titulo'   => 'Cuaderno de consulta',
            'columnas' => ['Fecha', 'Paciente', 'CI', 'Edad', 'Sexo', 'Motivo', 'Tipo', 'Diagnóstico', 'CIE-10', 'CIE-11', 'Médico'],
            'filas'    => $filas,
        ];
    }

    // -------------------------------------------------------------------------
    // Morbilidad: consultas por diagnóstico, por sexo y grupo de edad
    // -------------------------------------------------------------------------
    private function morbilidad(array $f): array
    {
        $edad = "date_part('year', age(c.fecha, p.fecha_nacimiento))";

        $rows = $this->filtrar($this->baseConsultas($f), 'm', $f)
            ->groupBy('d.id_diagnostico', 'd.cie10', 'd.cie11', 'd.nombre')
            ->orderByRaw('count(*) desc')
            ->orderBy('d.nombre')
            ->selectRaw("d.nombre, d.cie10, d.cie11,
                         count(*) as total,
                         sum(case when upper(left(p.sexo, 1)) = 'M' then 1 else 0 end) as masculino,
                         sum(case when upper(left(p.sexo, 1)) = 'F' then 1 else 0 end) as femenino,
                         sum(case when {$edad} < 5 then 1 else 0 end) as g_0_4,
                         sum(case when {$edad} >= 5  and {$edad} < 15 then 1 else 0 end) as g_5_14,
                         sum(case when {$edad} >= 15 and {$edad} < 60 then 1 else 0 end) as g_15_59,
                         sum(case when {$edad} >= 60 then 1 else 0 end) as g_60")
            ->get();

        $filas = $rows->map(fn ($r) => [
            $r->nombre,
            $r->cie10,
            $r->cie11,
            (int) $r->total,
            (int) $r->masculino,
            (int) $r->femenino,
            (int) $r->g_0_4,
            (int) $r->g_5_14,
            (int) $r->g_15_59,
            (int) $r->g_60,
        ])->all();

        if ($filas) {
            $suma = fn (int $i) => array_sum(array_column($filas, $i));
            $filas[] = ['TOTAL', '', '', $suma(3), $suma(4), $suma(5), $suma(6), $suma(7), $suma(8), $suma(9)];
        }

        return [
            'titulo'   => 'Morbilidad por diagnóstico',
            'columnas' => ['Diagnóstico', 'CIE-10', 'CIE-11', 'Total', 'Masc.', 'Fem.', '0-4 años', '5-14 años', '15-59 años', '60+ años'],
            'filas'    => $filas,
        ];
    }

    // -------------------------------------------------------------------------
    // Ayudas
    // -------------------------------------------------------------------------

    /** Consultas con paciente, SOAP, diagnóstico y médico, dentro del rango de fechas. */
    private function baseConsultas(array $f): Builder
    {
        return DB::table('consulta_medica as c')
            ->join('ficha_admision as fa', 'fa.id_ficha', '=', 'c.id_ficha')
            ->join('paciente as p', 'p.ci', '=', 'fa.ci_paciente')
            ->join('registro_soap as s', 's.id_consulta', '=', 'c.id_consulta')
            ->join('diagnostico as d', 'd.id_diagnostico', '=', 's.id_diagnostico')
            ->join('empleado as m', 'm.ci', '=', 'c.ci_empleado')
            ->whereBetween('c.fecha', [$f['desde'], $f['hasta']]);
    }

    /**
     * Filtros comunes. Cada consulta debe tener unido el médico (alias indicado)
     * y el paciente (alias "p").
     */
    private function filtrar(Builder $q, string $aliasMedico, array $f): Builder
    {
        if (!empty($f['medico'])) {
            if (!empty($f['medico_exacto'])) {
                $q->where("{$aliasMedico}.ci", $f['medico']);
            } else {
                $this->buscarPersona($q, $aliasMedico, $f['medico']);
            }
        }

        if (!empty($f['especialidad'])) {
            $q->where("{$aliasMedico}.especialidad", $f['especialidad']);
        }

        if (!empty($f['paciente'])) {
            $this->buscarPersona($q, 'p', $f['paciente']);
        }

        return $q;
    }

    /**
     * Busca por CI (incluye los códigos provisionales SIN-00001 de quien no tiene carnet)
     * o por nombre y apellidos. Cada palabra escrita debe aparecer en alguno de esos campos,
     * así "juan mamani" encuentra a Juan Carlos Mamani Quispe.
     */
    private function buscarPersona(Builder $q, string $alias, string $texto): void
    {
        $palabras = array_slice(preg_split('/\s+/', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);

        foreach ($palabras as $palabra) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $palabra) . '%';

            $q->where(function ($w) use ($alias, $like) {
                $w->where("{$alias}.ci", 'ilike', $like)
                  ->orWhere("{$alias}.nombre", 'ilike', $like)
                  ->orWhere("{$alias}.paterno", 'ilike', $like)
                  ->orWhere("{$alias}.materno", 'ilike', $like);
            });
        }
    }

    private function fecha($v): string
    {
        return $v ? Carbon::parse($v)->format('d/m/Y') : '';
    }

    private function hora($v): string
    {
        return $v ? substr((string) $v, 0, 5) : '';
    }

    private function num($v, int $decimales)
    {
        return $v === null ? '' : round((float) $v, $decimales);
    }

    private function sexo($v): string
    {
        $s = strtoupper(substr((string) $v, 0, 1));

        return $s === 'M' ? 'Masculino' : ($s === 'F' ? 'Femenino' : '');
    }

    private function nombre(object $r): string
    {
        return trim(($r->paterno ?? '') . ' ' . ($r->materno ?? '') . ' ' . ($r->nombre ?? ''));
    }

    private function medico(object $r): string
    {
        return trim(($r->medico_nombre ?? '') . ' ' . ($r->medico_paterno ?? ''));
    }
}