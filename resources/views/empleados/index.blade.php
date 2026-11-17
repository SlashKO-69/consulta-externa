@extends('layouts.app')

@section('titulo', 'Empleados')

@section('contenido')
@php
    $rolActual    = (string) $rol;
    $estadoActual = (string) $estado;
    // Cada botón conserva la búsqueda y el otro filtro; cambia solo el suyo
    $enlace = fn (array $cambio) => route('empleados.index', array_filter(
        array_merge(['q' => $q, 'rol' => $rolActual, 'estado' => $estadoActual], $cambio),
        fn ($v) => $v !== '' && $v !== null
    ));
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Empleados</h3>
    <a href="{{ route('empleados.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nuevo empleado
    </a>
</div>

<form method="GET" class="row g-2 mb-2">
    <div class="col-12 col-md-7">
        <input type="search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Buscar por cédula, nombre o apellido" aria-label="Buscar empleado">
    </div>
    <div class="col-8 col-md-3">
        <button class="btn btn-primary w-100">Buscar</button>
    </div>
    <div class="col-4 col-md-2">
        <a href="{{ route('empleados.index') }}" class="btn btn-outline-secondary w-100">Limpiar</a>
    </div>
    {{-- Así los filtros de tipo y estado no se pierden al buscar --}}
    <input type="hidden" name="rol" value="{{ $rolActual }}">
    <input type="hidden" name="estado" value="{{ $estadoActual }}">
</form>

{{-- Filtros: se aplican al tocar --}}
<div class="d-flex flex-wrap gap-2 mb-2" role="group" aria-label="Tipo de empleado">
    <a href="{{ $enlace(['rol' => '']) }}"
       class="btn btn-sm rounded-pill {{ $rolActual === '' ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
    @foreach($roles as $clave => $nombre)
        <a href="{{ $enlace(['rol' => (string) $clave]) }}"
           class="btn btn-sm rounded-pill {{ $rolActual === (string) $clave ? 'btn-primary' : 'btn-outline-primary' }}">{{ $nombre }}</a>
    @endforeach
</div>

<div class="btn-group w-100 mb-3" role="group" aria-label="Estado del empleado">
    <a href="{{ $enlace(['estado' => '']) }}"
       class="btn btn-sm {{ $estadoActual === '' ? 'btn-secondary' : 'btn-outline-secondary' }}">Todos</a>
    <a href="{{ $enlace(['estado' => 'activo']) }}"
       class="btn btn-sm {{ $estadoActual === 'activo' ? 'btn-secondary' : 'btn-outline-secondary' }}">Activos</a>
    <a href="{{ $enlace(['estado' => 'baja']) }}"
       class="btn btn-sm {{ $estadoActual === 'baja' ? 'btn-secondary' : 'btn-outline-secondary' }}">De baja</a>
</div>

{{-- Celular: una tarjeta por empleado --}}
<div class="d-md-none">
    <div class="list-group mb-3">
        @forelse($empleados as $e)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">
                            {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                            @if($e->ci === auth()->user()->ci)
                                <span class="badge text-bg-primary ms-1">Tú</span>
                            @endif
                        </div>
                        <div class="small text-body-secondary">
                            {{ $e->ci }} · {{ \App\Models\Empleado::ROLES[$e->rol] ?? $e->rol }}@if($e->especialidad) · {{ $e->especialidad }}@endif
                        </div>
                        <div class="small text-body-secondary">
                            {{ $e->telefono ?: 'Sin teléfono' }}@if($e->correo) · {{ $e->correo }}@endif
                        </div>
                    </div>
                    @if($e->estado === 'activo')
                        <span class="badge bg-success flex-shrink-0">Activo</span>
                    @else
                        <span class="badge bg-secondary flex-shrink-0">De baja</span>
                    @endif
                </div>

                <div class="d-flex gap-2 mt-2">
                    <a href="{{ route('empleados.edit', $e) }}" class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="bi bi-pencil"></i> Editar
                    </a>

                    @if($e->ci === auth()->user()->ci)
                        {{-- No se muestra el botón de baja en la propia fila --}}
                    @elseif($e->estado === 'activo')
                        <form method="POST" action="{{ route('empleados.baja', $e) }}" class="d-flex flex-fill"
                              data-confirm="¿Dar de baja a este empleado? Ya no podrá ingresar al sistema.">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-person-x"></i> Dar de baja
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('empleados.alta', $e) }}" class="d-flex flex-fill">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-success w-100">
                                <i class="bi bi-person-check"></i> Reactivar
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-center text-secondary py-4">No se encontraron empleados.</div>
        @endforelse
    </div>
</div>

{{-- Pantalla ancha: tabla --}}
<div class="card d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Cédula</th>
                    <th>Nombre</th>
                    <th>Rol</th>
                    <th>Especialidad</th>
                    <th>Contacto</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($empleados as $e)
                <tr>
                    <td>{{ $e->ci }}</td>
                    <td>
                        {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                        @if($e->ci === auth()->user()->ci)
                            <span class="badge text-bg-primary ms-1">Tú</span>
                        @endif
                    </td>
                    <td>{{ \App\Models\Empleado::ROLES[$e->rol] ?? $e->rol }}</td>
                    <td>{{ $e->especialidad ?: '—' }}</td>
                    <td>
                        {{ $e->telefono ?: '—' }}
                        @if($e->correo)<br><small class="text-secondary">{{ $e->correo }}</small>@endif
                    </td>
                    <td>
                        @if($e->estado === 'activo')
                            <span class="badge bg-success">Activo</span>
                        @else
                            <span class="badge bg-secondary">De baja</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('empleados.edit', $e) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>

                        @if($e->ci === auth()->user()->ci)
                            {{-- No se muestra el botón de baja en la propia fila --}}
                        @elseif($e->estado === 'activo')
                            <form method="POST" action="{{ route('empleados.baja', $e) }}" class="d-inline"
                                  data-confirm="¿Dar de baja a este empleado? Ya no podrá ingresar al sistema.">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-danger" title="Dar de baja">
                                    <i class="bi bi-person-x"></i>
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('empleados.alta', $e) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-success" title="Reactivar">
                                    <i class="bi bi-person-check"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-secondary py-4">No se encontraron empleados.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $empleados->links() }}</div>
@endsection