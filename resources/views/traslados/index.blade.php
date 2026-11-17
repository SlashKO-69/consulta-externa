@extends('layouts.app')

@section('titulo', 'Traslados')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Traslados</h1>

    <form method="GET" class="d-flex gap-2">
        <input type="date" name="fecha" value="{{ request('fecha') }}" class="form-control form-control-sm">
        <button class="btn btn-primary btn-sm">Filtrar</button>
        @if(request('fecha'))
            <a href="{{ route('traslados.index') }}" class="btn btn-outline-secondary btn-sm">Quitar</a>
        @endif
    </form>
</div>

@if(session('info'))
    <div class="alert alert-info">{{ session('info') }}</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Tipo</th>
                    <th class="d-none d-md-table-cell">Centro</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($traslados as $t)
                    @php $contra = $t->centro_recibido === $centro; @endphp
                    <tr>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($t->fecha)->format('d/m/Y') }}</td>
                        <td>{{ $t->p_nombre }} {{ $t->p_paterno }}</td>
                        <td>
                            <span class="badge {{ $contra ? 'text-bg-success' : 'text-bg-primary' }}">
                                {{ $contra ? 'Contra-ref.' : 'Referencia' }}
                            </span>
                        </td>
                        <td class="d-none d-md-table-cell">{{ $contra ? $t->centro_envio : $t->centro_recibido }}</td>
                        <td class="text-end">
                            <a href="{{ route('traslados.show', $t->id_traslado) }}" class="btn btn-outline-primary btn-sm">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-body-secondary py-4">No hay traslados registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $traslados->links() }}
</div>
@endsection