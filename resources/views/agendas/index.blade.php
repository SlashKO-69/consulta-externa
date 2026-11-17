@extends('layouts.app')

@section('titulo', 'Horarios')

@section('contenido')
@php
    $dias = collect(range(0, 6))->map(fn ($i) => $inicio->copy()->addDays($i));
    $rango = $inicio->copy()->locale('es')->translatedFormat('d M') . ' – ' . $fin->copy()->locale('es')->translatedFormat('d M Y');
    $rolActual = (string) $rol;
    // Los filtros vacíos no se ponen en la dirección
    $limpiar = fn (array $datos) => array_filter($datos, fn ($v) => $v !== '' && $v !== null);
    $filtros = $limpiar(['q' => $buscar, 'rol' => $rolActual]);
    // 07:00 -> 07 ; 07:30 -> 07:30
    $hora = fn ($t) => substr($t, 3, 2) === '00' ? substr($t, 0, 2) : substr($t, 0, 5);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Horarios</h3>
    <a href="{{ route('agendas.lote') }}" class="btn btn-primary">
        <i class="bi bi-calendar-plus"></i> Cargar horario del mes
    </a>
</div>

{{-- Navegación de la semana: una sola fila --}}
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="{{ route('agendas.index', $filtros + ['semana' => $inicio->copy()->subWeek()->toDateString()]) }}"
       class="btn btn-outline-secondary" title="Semana anterior" aria-label="Semana anterior">
        <i class="bi bi-chevron-left"></i>
    </a>
    <span class="fw-semibold text-center flex-grow-1">{{ $rango }}</span>
    <a href="{{ route('agendas.index', $filtros + ['semana' => $inicio->copy()->addWeek()->toDateString()]) }}"
       class="btn btn-outline-secondary" title="Semana siguiente" aria-label="Semana siguiente">
        <i class="bi bi-chevron-right"></i>
    </a>
    <a href="{{ route('agendas.index', $filtros) }}" class="btn btn-outline-secondary">Hoy</a>
</div>

<form method="GET" class="row g-2 mb-2">
    <input type="hidden" name="semana" value="{{ $inicio->toDateString() }}">
    {{-- Así el filtro de rol no se pierde al buscar --}}
    <input type="hidden" name="rol" value="{{ $rolActual }}">
    <div class="col-12 col-md-7">
        <input type="search" name="q" value="{{ $buscar }}" class="form-control"
               placeholder="Buscar por nombre o CI" aria-label="Buscar empleado">
    </div>
    <div class="col-8 col-md-3">
        <button class="btn btn-primary w-100">Buscar</button>
    </div>
    <div class="col-4 col-md-2">
        <a href="{{ route('agendas.index', ['semana' => $inicio->toDateString()]) }}" class="btn btn-outline-secondary w-100">Limpiar</a>
    </div>
</form>

{{-- Filtro por rol: se aplica al tocar --}}
<div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Rol del empleado">
    <a href="{{ route('agendas.index', $limpiar(['q' => $buscar, 'semana' => $inicio->toDateString()])) }}"
       class="btn btn-sm rounded-pill {{ $rolActual === '' ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
    @foreach(\App\Models\Empleado::ROLES as $clave => $nombre)
        <a href="{{ route('agendas.index', $limpiar(['q' => $buscar, 'rol' => (string) $clave, 'semana' => $inicio->toDateString()])) }}"
           class="btn btn-sm rounded-pill {{ $rolActual === (string) $clave ? 'btn-primary' : 'btn-outline-primary' }}">{{ $nombre }}</a>
    @endforeach
</div>

@if($hayHorarios)
    @if(count($sinCobertura) === 0)
        <p class="small text-success mb-2">
            <i class="bi bi-check-circle"></i> Toda la semana está cubierta las 24 horas.
        </p>
    @else
        <p class="small text-warning mb-2">
            <i class="bi bi-exclamation-triangle"></i>
            Sin cobertura de 24 horas:
            {{ collect($sinCobertura)->map(fn ($f) => $f->copy()->locale('es')->translatedFormat('D d'))->implode(', ') }}.
        </p>
    @endif
@endif

<p class="text-secondary small mb-2 d-md-none">
    <i class="bi bi-arrow-left-right"></i> Desliza hacia los lados para ver toda la semana.
</p>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    {{-- Columna del empleado: queda fija a la izquierda al deslizar --}}
                    <th class="bg-body" style="position: sticky; left: 0; z-index: 2; min-width: 6.5rem;">Empleado</th>
                    @foreach($dias as $f)
                        <th class="text-center {{ $f->isToday() ? 'text-info' : '' }}">
                            {{ $f->copy()->locale('es')->translatedFormat('D') }}
                            <span class="fw-normal">{{ $f->day }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse($empleados as $e)
                <tr>
                    <td class="bg-body small" style="position: sticky; left: 0; z-index: 1; min-width: 6.5rem;">
                        <a href="{{ route('agendas.lista', ['empleado' => $e->ci]) }}" class="text-decoration-none">
                            {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                        </a>
                        <br>
                        <small class="text-secondary">{{ \App\Models\Empleado::ROLES[$e->rol] ?? $e->rol }}</small>
                    </td>
                    @foreach($dias as $f)
                        @php $delDia = $porEmpleado->get($e->ci)?->get($f->toDateString()); @endphp
                        <td class="text-center text-nowrap small {{ $f->isToday() ? 'table-active' : '' }}">
                            @if($delDia)
                                @foreach($delDia as $a)
                                    <div title="{{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }}{{ $a->cruza_medianoche ? ' (termina al día siguiente)' : '' }}">
                                        {{ $hora($a->hora_inicio) }}–{{ $hora($a->hora_fin) }}
                                        @if($a->cruza_medianoche)
                                            <i class="bi bi-moon-stars text-info"></i>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                <span class="text-secondary">·</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-secondary py-4">No hay empleados para esa búsqueda.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="text-secondary small mt-2 mb-0">
    Horas en formato de 24 h. <i class="bi bi-moon-stars text-info"></i> termina al día siguiente.
    Toca el nombre de un empleado para ver o cambiar sus horarios.
</p>

<div class="mt-3">{{ $empleados->links() }}</div>
@endsection