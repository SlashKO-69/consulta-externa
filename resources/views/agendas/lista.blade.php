@extends('layouts.app')

@section('titulo', 'Lista de horarios')

@section('contenido')
@php
    $esMedico = $persona?->rol === 'medico';
    $mostrarCupos = !$persona || $esMedico;
    $columnas = 4 + ($persona ? 0 : 1) + ($mostrarCupos ? 1 : 0);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-0">
            @if($persona)
                {{ $persona->paterno }} {{ $persona->materno }}, {{ $persona->nombre }}
            @else
                Lista de horarios
            @endif
        </h3>
        @if($persona)
            <span class="text-secondary">{{ \App\Models\Empleado::ROLES[$persona->rol] ?? $persona->rol }}</span>
        @endif
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('agendas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
        <a href="{{ route('agendas.create', $persona ? ['empleado' => $persona->ci] : []) }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Agregar un día
        </a>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Desde</label>
        <input type="date" name="desde" value="{{ $desde }}" class="form-control">
    </div>

    @if($persona)
        <input type="hidden" name="empleado" value="{{ $persona->ci }}">
    @else
        <div class="col-md-5">
            <label class="form-label small text-secondary mb-1">Empleado</label>
            <select name="empleado" class="form-select">
                <option value="">Todo el personal</option>
                @foreach($empleados as $e)
                    <option value="{{ $e->ci }}" @selected($empleado === $e->ci)>
                        {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-md-4 d-flex align-items-end gap-2">
        <button class="btn btn-outline-primary">Filtrar</button>
        <a href="{{ $persona ? route('agendas.lista', ['empleado' => $persona->ci]) : route('agendas.lista') }}"
           class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Horario</th>
                    @unless($persona)<th>Empleado</th>@endunless
                    @if($mostrarCupos)<th>Fichas</th>@endif
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($agendas as $a)
                @php
                    $finalizada = $a->finalizada;
                    $enCurso = !$finalizada && $a->inicio_completo->lte(now());
                    $lleno = $a->cupos !== null && $a->ocupados >= $a->cupos;
                @endphp
                <tr>
                    <td>{{ $a->fecha->locale('es')->translatedFormat('D d/m/Y') }}</td>
                    <td>
                        {{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }}
                        @if($a->cruza_medianoche)
                            <small class="text-secondary">(termina al día siguiente)</small>
                        @endif
                    </td>
                    @unless($persona)
                        <td>
                            {{ $a->empleado->paterno }}, {{ $a->empleado->nombre }}
                            <br><small class="text-secondary">{{ \App\Models\Empleado::ROLES[$a->empleado->rol] ?? $a->empleado->rol }}</small>
                        </td>
                    @endunless
                    @if($mostrarCupos)
                        <td>
                            @if($a->cupos === null)
                                <span class="text-secondary">—</span>
                            @else
                                {{ $a->ocupados }} de {{ $a->cupos }}
                                @if($lleno && !$finalizada)
                                    <span class="badge text-bg-danger ms-1">Lleno</span>
                                @endif
                            @endif
                        </td>
                    @endif
                    <td>
                        @if($finalizada)
                            <span class="badge bg-secondary">Finalizado</span>
                        @elseif($a->cupos === null)
                            @if($enCurso)
                                <span class="badge bg-success">En curso</span>
                            @else
                                <span class="badge text-bg-info">Programado</span>
                            @endif
                        @elseif($a->estado === 'abierta')
                            <span class="badge bg-success">Recibe fichas</span>
                        @else
                            <span class="badge text-bg-warning">Fichas cerradas</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @unless($finalizada)
                            <a href="{{ route('agendas.edit', $a) }}" class="btn btn-sm btn-outline-primary" title="Editar este horario">
                                <i class="bi bi-pencil"></i>
                            </a>

                            {{-- Abrir/cerrar fichas solo tiene sentido en los médicos --}}
                            @if($a->cupos !== null)
                                @if($a->estado === 'abierta')
                                    <form method="POST" action="{{ route('agendas.cerrar', $a) }}" class="d-inline"
                                          data-confirm="¿Dejar de recibir fichas en este horario? Las fichas ya reservadas se mantienen."
                                          data-confirm-estilo="warning">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-warning" title="Dejar de recibir fichas">
                                            <i class="bi bi-lock"></i>
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('agendas.abrir', $a) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-success" title="Volver a recibir fichas">
                                            <i class="bi bi-unlock"></i>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        @endunless

                        @if($a->ocupados === 0)
                            <form method="POST" action="{{ route('agendas.destroy', $a) }}" class="d-inline"
                                  data-confirm="¿Eliminar este horario? Esta acción no se puede deshacer.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Eliminar este horario">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $columnas }}" class="text-center text-secondary py-4">No hay horarios para ese filtro.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $agendas->links() }}</div>
@endsection