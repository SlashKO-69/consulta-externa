@extends('layouts.app')

@section('titulo', 'Empleados')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Empleados</h3>
    <a href="{{ route('empleados.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nuevo empleado
    </a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Buscar por cédula, nombre o apellido">
    </div>
    <div class="col-md-3">
        <select name="rol" class="form-select" aria-label="Tipo de empleado">
            <option value="">Todos los tipos</option>
            @foreach($roles as $clave => $nombre)
                <option value="{{ $clave }}" @selected($rol === (string) $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="estado" class="form-select" aria-label="Estado">
            <option value="">Todos los estados</option>
            <option value="activo" @selected($estado === 'activo')>Activos</option>
            <option value="baja" @selected($estado === 'baja')>Dados de baja</option>
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-outline-primary">Filtrar</button>
        <a href="{{ route('empleados.index') }}" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card">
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