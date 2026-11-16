@extends('layouts.app')

@section('titulo', 'Pagos')

@section('contenido')
<h1 class="h3 mb-3">Pagos</h1>

<form method="GET" action="{{ route('pagos.index') }}" class="row g-2 mb-3">
    <div class="col-12 col-md-3">
        <input type="date" name="fecha" value="{{ $fecha }}" class="form-control" aria-label="Fecha">
    </div>
    <div class="col-12 col-md-4">
        <input type="text" name="q" value="{{ $buscar }}" class="form-control" placeholder="Buscar por cédula o nombre">
    </div>
    <div class="col-6 col-md-3">
        <select name="estado" class="form-select" aria-label="Estado del pago">
            <option value="" @selected($estado === '')>Todos</option>
            <option value="pendiente" @selected($estado === 'pendiente')>Pendientes</option>
            <option value="pagado" @selected($estado === 'pagado')>Pagados</option>
        </select>
    </div>
    <div class="col-6 col-md-2">
        <button type="submit" class="btn btn-primary w-100">Filtrar</button>
    </div>
</form>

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

{{ $fichas->links() }}
@endsection