@extends('layouts.app')

@section('titulo', 'Seguros y precios')

@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Seguros y precios</h1>
    <a href="{{ route('convenios.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo seguro</a>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" href="{{ route('convenios.index') }}">Seguros</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('aranceles.index') }}">Precios</a></li>
</ul>

<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Seguro</th>
                <th>Cubre</th>
                <th>Estado</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($convenios as $c)
                <tr>
                    <td>{{ $c->nombre_ins_seg }}</td>
                    <td>{{ $c->porcentaje }}%</td>
                    <td>
                        <span class="badge {{ $c->estado === 'activo' ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $c->estado === 'activo' ? 'Activo' : 'De baja' }}
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('convenios.edit', $c->id_convenio) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                        @if ($c->estado === 'activo')
                            <form method="POST" action="{{ route('convenios.baja', $c->id_convenio) }}" class="d-inline"
                                  data-confirm="¿Dar de baja este seguro? Los cobros anteriores no cambian.">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Dar de baja</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('convenios.alta', $c->id_convenio) }}" class="d-inline"
                                  data-confirm="¿Dar de alta este seguro?">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-success">Dar de alta</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary py-4">Aún no hay seguros registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection