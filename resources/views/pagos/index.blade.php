@extends('layouts.app')

@section('titulo', 'Pagos')

@section('contenido')
@php
    // Cada botón conserva la fecha y la búsqueda actuales y cambia solo el estado
    $enlaceEstado = fn (string $valor) => route('pagos.index', array_filter([
        'fecha'  => $fecha,
        'q'      => $buscar,
        'estado' => $valor,
    ], fn ($v) => $v !== '' && $v !== null));
@endphp

<h1 class="h3 mb-3">Pagos</h1>

<form method="GET" action="{{ route('pagos.index') }}" class="row g-2 mb-2">
    <div class="col-12 col-md-3">
        <input type="date" name="fecha" value="{{ $fecha }}" class="form-control" aria-label="Fecha">
    </div>
    <div class="col-8 col-md-6">
        <input type="text" name="q" value="{{ $buscar }}" class="form-control" placeholder="Buscar por cédula o nombre">
    </div>
    <div class="col-4 col-md-3">
        <button type="submit" class="btn btn-primary w-100">Filtrar</button>
    </div>
    {{-- Así el filtro de estado no se pierde al buscar por fecha o nombre --}}
    <input type="hidden" name="estado" value="{{ $estado }}">
</form>

{{-- Filtro por estado: se aplica al tocar --}}
<div class="btn-group w-100 mb-3" role="group" aria-label="Estado del pago">
    <a href="{{ $enlaceEstado('') }}"
       class="btn {{ $estado === '' ? 'btn-primary' : 'btn-outline-primary' }}"
       @if ($estado === '') aria-current="true" @endif>Todos</a>
    <a href="{{ $enlaceEstado('pendiente') }}"
       class="btn {{ $estado === 'pendiente' ? 'btn-primary' : 'btn-outline-primary' }}"
       @if ($estado === 'pendiente') aria-current="true" @endif>Pendientes</a>
    <a href="{{ $enlaceEstado('pagado') }}"
       class="btn {{ $estado === 'pagado' ? 'btn-primary' : 'btn-outline-primary' }}"
       @if ($estado === 'pagado') aria-current="true" @endif>Pagados</a>
</div>

{{-- Celular: una tarjeta por ficha --}}
<div class="d-md-none">
    <div class="list-group mb-3">
        @forelse ($fichas as $f)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $f->paterno }} {{ $f->materno }}, {{ $f->nombre }}</div>
                        <div class="small text-body-secondary">
                            {{ $f->ci }} · Ficha N.º {{ $f->numero }} · {{ $f->hora ? substr($f->hora, 0, 5) : '—' }}
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        @if ($f->id_pago)
                            <span class="badge text-bg-success">Pagado</span>
                            <div class="small text-body-secondary">Bs {{ number_format($f->montototal, 2, '.', '') }}</div>
                        @else
                            <span class="badge text-bg-warning">Pendiente</span>
                        @endif
                    </div>
                </div>

                @if ($f->id_pago)
                    <a href="{{ route('pagos.recibo', $f->id_pago) }}" class="btn btn-outline-secondary w-100 mt-2">Ver recibo</a>
                @else
                    <a href="{{ route('pagos.create', $f->id_ficha) }}" class="btn btn-primary w-100 mt-2">Cobrar</a>
                @endif
            </div>
        @empty
            <div class="list-group-item text-center text-body-secondary py-4">No hay fichas para cobrar en esta fecha.</div>
        @endforelse
    </div>
</div>

{{-- Pantalla ancha: tabla --}}
<div class="d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Ficha</th>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Pago</th>
                    <th class="text-end">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($fichas as $f)
                    <tr>
                        <td>{{ $f->numero }}</td>
                        <td>{{ $f->hora ? substr($f->hora, 0, 5) : '—' }}</td>
                        <td>
                            {{ $f->paterno }} {{ $f->materno }}, {{ $f->nombre }}
                            <div class="small text-body-secondary">{{ $f->ci }}</div>
                        </td>
                        <td>
                            @if ($f->id_pago)
                                <span class="badge text-bg-success">Pagado</span>
                                <span class="small text-body-secondary">Bs {{ number_format($f->montototal, 2, '.', '') }}</span>
                            @else
                                <span class="badge text-bg-warning">Pendiente</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($f->id_pago)
                                <a href="{{ route('pagos.recibo', $f->id_pago) }}" class="btn btn-sm btn-outline-secondary">Ver recibo</a>
                            @else
                                <a href="{{ route('pagos.create', $f->id_ficha) }}" class="btn btn-sm btn-primary">Cobrar</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-body-secondary py-4">No hay fichas para cobrar en esta fecha.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $fichas->links() }}
@endsection