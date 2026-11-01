@extends('layouts.app')

@section('titulo', 'Horarios')

@section('contenido')
@php
    $dias = collect(range(0, 6))->map(fn ($i) => $inicio->copy()->addDays($i));
    $rango = $inicio->copy()->locale('es')->translatedFormat('d M') . ' – ' . $fin->copy()->locale('es')->translatedFormat('d M Y');
    $filtros = ['q' => $buscar, 'rol' => $rol];
    // 07:00 -> 07 ; 07:30 -> 07:30
    $hora = fn ($t) => substr($t, 3, 2) === '00' ? substr($t, 0, 2) : substr($t, 0, 5);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Horarios</h3>
    <a href="{{ route('agendas.lote') }}" class="btn btn-primary">
        <i class="bi bi-calendar-plus"></i> Cargar horario del mes
    </a>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('agendas.index', $filtros + ['semana' => $inicio->copy()->subWeek()->toDateString()]) }}"
       class="btn btn-outline-secondary" title="Semana anterior">
        <i class="bi bi-chevron-left"></i>
    </a>
    <span class="px-2 fw-semibold">{{ $rango }}</span>
    <a href="{{ route('agendas.index', $filtros + ['semana' => $inicio->copy()->addWeek()->toDateString()]) }}"
       class="btn btn-outline-secondary" title="Semana siguiente">
        <i class="bi bi-chevron-right"></i>
    </a>
    <a href="{{ route('agendas.index', $filtros) }}" class="btn btn-link">Hoy</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="semana" value="{{ $inicio->toDateString() }}">
    <div class="col-md-6">
        <input type="search" name="q" value="{{ $buscar }}" class="form-control" placeholder="Buscar por nombre o CI">
    </div>
    <div class="col-md-3">
        <select name="rol" class="form-select">
            <option value="">Todos los roles</option>
            @foreach(\App\Models\Empleado::ROLES as $clave => $nombre)
                <option value="{{ $clave }}" @selected($rol === $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-outline-primary">Buscar</button>
        <a href="{{ route('agendas.index', ['semana' => $inicio->toDateString()]) }}" class="btn btn-link">Limpiar</a>
    </div>
</form>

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

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Empleado</th>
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
                    <td class="text-nowrap">
                        <a href="{{ route('agendas.lista', ['empleado' => $e->ci]) }}" class="text-decoration-none">
                            {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                        </a>
                        <br>
                        <small class="text-secondary">{{ \App\Models\Empleado::ROLES[$e->rol] ?? $e->rol }}</small>
                    </td>
                    @foreach($dias as $f)
                        @php $delDia = $porEmpleado->get($e->ci)?->get($f->toDateString()); @endphp
                        <td class="text-center text-nowrap {{ $f->isToday() ? 'table-active' : '' }}">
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