@extends('layouts.app')

@section('titulo', 'Reportes')

@section('contenido')
<div class="mb-3">
    <h1 class="h3 mb-0">Reportes</h1>
    <p class="text-body-secondary mb-0">Cuadernos virtuales y estadísticas de atención</p>
</div>

{{-- Tipo de reporte (se conservan los filtros al cambiar de pestaña) --}}
<ul class="nav nav-pills mb-3">
    @foreach ($tipos as $clave => $nombre)
        <li class="nav-item">
            <a class="nav-link {{ $f['tipo'] === $clave ? 'active' : '' }}"
               href="{{ route('reportes.index', array_merge($f, ['tipo' => $clave])) }}">{{ $nombre }}</a>
        </li>
    @endforeach
    <li class="nav-item">
        <a class="nav-link" href="{{ route('reportes.graficos', request()->only(['desde', 'hasta', 'especialidad', 'medico', 'paciente'])) }}">
            <i class="bi bi-pie-chart"></i> Gráficos
        </a>
    </li>
</ul>

{{-- Filtros --}}
<form method="GET" action="{{ route('reportes.index') }}" class="card mb-3">
    <input type="hidden" name="tipo" value="{{ $f['tipo'] }}">
    <div class="card-body">
        <div class="row g-2 align-items-start">
            <div class="col-6 col-md-3 col-xl-2">
                <label for="desde" class="form-label">Desde</label>
                <input type="date" id="desde" name="desde" class="form-control" value="{{ $f['desde'] }}">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label for="hasta" class="form-label">Hasta</label>
                <input type="date" id="hasta" name="hasta" class="form-control" value="{{ $f['hasta'] }}">
            </div>
            <div class="col-md-6 col-xl-3">
                <label for="paciente" class="form-label">Paciente</label>
                <input type="text" id="paciente" name="paciente" class="form-control"
                       placeholder="Carnet, código SIN-… o nombre" maxlength="80" value="{{ $f['paciente'] }}">
                <div class="form-text">Quien no tiene carnet se busca por su código SIN-…</div>
            </div>
            @if ($esAdmin)
                <div class="col-md-6 col-xl-3">
                    <label for="medico" class="form-label">Médico</label>
                    <input type="text" id="medico" name="medico" class="form-control"
                           placeholder="Carnet o nombre" maxlength="80" value="{{ $f['medico'] }}">
                </div>
            @endif
            <div class="col-md-6 col-xl-2">
                <label for="especialidad" class="form-label">Especialidad</label>
                <select id="especialidad" name="especialidad" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($especialidades as $esp)
                        <option value="{{ $esp }}" @selected($f['especialidad'] === $esp)>{{ $esp }}</option>
                    @endforeach
                </select>
            </div>
            @if ($f['tipo'] === 'admision')
                <div class="col-md-6 col-xl-2">
                    <label for="estado" class="form-label">Estado de la ficha</label>
                    <select id="estado" name="estado" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($estados as $clave => $nombre)
                            <option value="{{ $clave }}" @selected($f['estado'] === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-funnel"></i> Aplicar
        </button>
        <a href="{{ route('reportes.index', ['tipo' => $f['tipo']]) }}" class="btn btn-outline-secondary">
            Limpiar
        </a>
    </div>
</form>

{{-- Resultado --}}
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="fw-semibold">{{ $titulo }}</div>
            <div class="small text-body-secondary">{{ $subtitulo }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reportes.pdf', $f) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-file-earmark-pdf"></i> PDF
            </a>
            <a href="{{ route('reportes.excel', $f) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-file-earmark-excel"></i> Excel
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    @foreach ($columnas as $col)
                        <th class="text-nowrap">{{ $col }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($paginador->items() as $fila)
                    <tr class="{{ ($fila[0] ?? '') === 'TOTAL' ? 'fw-bold' : '' }}">
                        @foreach ($fila as $celda)
                            <td>{{ $celda }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columnas) }}" class="text-center text-body-secondary py-4">
                            No hay registros con estos filtros.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($total > 0)
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-body-secondary">
                @if ($paginador->hasPages())
                    Mostrando {{ $paginador->firstItem() }}–{{ $paginador->lastItem() }} de {{ $total }} registros
                    · el PDF y el Excel traen todos
                @else
                    {{ $total }} {{ $total === 1 ? 'registro' : 'registros' }}
                @endif
            </div>
            @if ($paginador->hasPages())
                @php
                    $actual = $paginador->currentPage();
                    $ultima = $paginador->lastPage();
                    $desdeP = max(1, $actual - 2);
                    $hastaP = min($ultima, $actual + 2);
                @endphp
                <nav aria-label="Páginas del reporte">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item {{ $actual === 1 ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $paginador->url(max(1, $actual - 1)) }}">Anterior</a>
                        </li>
                        @if ($desdeP > 1)
                            <li class="page-item"><a class="page-link" href="{{ $paginador->url(1) }}">1</a></li>
                            @if ($desdeP > 2)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                        @endif
                        @foreach (range($desdeP, $hastaP) as $n)
                            <li class="page-item {{ $n === $actual ? 'active' : '' }}">
                                <a class="page-link" href="{{ $paginador->url($n) }}">{{ $n }}</a>
                            </li>
                        @endforeach
                        @if ($hastaP < $ultima)
                            @if ($hastaP < $ultima - 1)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                            <li class="page-item"><a class="page-link" href="{{ $paginador->url($ultima) }}">{{ $ultima }}</a></li>
                        @endif
                        <li class="page-item {{ $actual === $ultima ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $paginador->url(min($ultima, $actual + 1)) }}">Siguiente</a>
                        </li>
                    </ul>
                </nav>
            @endif
        </div>
    @endif
</div>
@endsection