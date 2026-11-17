@extends('layouts.app')

@section('titulo', 'Seguros y precios')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Seguros y precios</h1>
    <a href="{{ route('aranceles.create') }}" class="btn btn-primary text-nowrap">
        <i class="bi bi-plus-lg"></i> Nuevo servicio
    </a>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="{{ route('convenios.index') }}">Seguros</a></li>
    <li class="nav-item"><a class="nav-link active" href="{{ route('aranceles.index') }}">Precios</a></li>
</ul>

{{-- Celular: una tarjeta por servicio --}}
<div class="d-md-none">
    <div class="list-group mb-3">
        @forelse ($aranceles as $a)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $a->nombre }}</div>
                        <div class="text-body-secondary">Bs {{ number_format($a->precio, 2, '.', '') }}</div>
                    </div>
                    <span class="badge {{ $a->estado === 'activo' ? 'text-bg-success' : 'text-bg-secondary' }} flex-shrink-0">
                        {{ $a->estado === 'activo' ? 'Activo' : 'De baja' }}
                    </span>
                </div>

                <div class="d-flex gap-2 mt-2">
                    <a href="{{ route('aranceles.edit', $a->id_arancel) }}" class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    @if ($a->estado === 'activo')
                        <form method="POST" action="{{ route('aranceles.baja', $a->id_arancel) }}" class="d-flex flex-fill"
                              data-confirm="¿Dar de baja este servicio? Los cobros anteriores no cambian.">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">Dar de baja</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('aranceles.alta', $a->id_arancel) }}" class="d-flex flex-fill"
                              data-confirm="¿Dar de alta este servicio?">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-success w-100">Dar de alta</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-center text-body-secondary py-4">Aún no hay servicios registrados.</div>
        @endforelse
    </div>
</div>

{{-- Pantalla ancha: tabla --}}
<div class="d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Servicio</th>
                    <th>Precio</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($aranceles as $a)
                    <tr>
                        <td>{{ $a->nombre }}</td>
                        <td>Bs {{ number_format($a->precio, 2, '.', '') }}</td>
                        <td>
                            <span class="badge {{ $a->estado === 'activo' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $a->estado === 'activo' ? 'Activo' : 'De baja' }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('aranceles.edit', $a->id_arancel) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                            @if ($a->estado === 'activo')
                                <form method="POST" action="{{ route('aranceles.baja', $a->id_arancel) }}" class="d-inline"
                                      data-confirm="¿Dar de baja este servicio? Los cobros anteriores no cambian.">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Dar de baja</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('aranceles.alta', $a->id_arancel) }}" class="d-inline"
                                      data-confirm="¿Dar de alta este servicio?">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-success">Dar de alta</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-body-secondary py-4">Aún no hay servicios registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection