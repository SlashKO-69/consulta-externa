@extends('layouts.app')

@section('titulo', 'Agendas')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Agendas de atención</h3>
    <a href="{{ route('agendas.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nueva agenda
    </a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Desde</label>
        <input type="date" name="desde" value="{{ $desde }}" class="form-control">
    </div>
    <div class="col-md-5">
        <label class="form-label small text-secondary mb-1">Médico</label>
        <select name="medico" class="form-select">
            <option value="">Todos los médicos</option>
            @foreach($medicos as $m)
                <option value="{{ $m->ci }}" @selected($medico === $m->ci)>
                    {{ $m->paterno }} {{ $m->materno }}, {{ $m->nombre }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 d-flex align-items-end gap-2">
        <button class="btn btn-outline-primary">Filtrar</button>
        <a href="{{ route('agendas.index') }}" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Horario</th>
                    <th>Médico</th>
                    <th>Cupos</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($agendas as $a)
                @php
                    $finalizada = $a->finalizada;
                    $lleno = $a->ocupados >= $a->cupos;
                @endphp
                <tr>
                    <td>{{ $a->fecha->locale('es')->translatedFormat('D d/m/Y') }}</td>
                    <td>{{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }}</td>
                    <td>
                        {{ $a->medico->paterno }} {{ $a->medico->materno }}, {{ $a->medico->nombre }}
                        @if($a->medico->especialidad)
                            <br><small class="text-secondary">{{ $a->medico->especialidad }}</small>
                        @endif
                    </td>
                    <td>
                        {{ $a->ocupados }} / {{ $a->cupos }}
                        @if($lleno && !$finalizada)
                            <span class="badge text-bg-danger ms-1">Lleno</span>
                        @endif
                    </td>
                    <td>
                        @if($finalizada)
                            <span class="badge bg-secondary">Finalizada</span>
                        @elseif($a->estado === 'abierta')
                            <span class="badge bg-success">Abierta</span>
                        @else
                            <span class="badge text-bg-warning">Cerrada</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @unless($finalizada)
                            <a href="{{ route('agendas.edit', $a) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>

                            @if($a->estado === 'abierta')
                                <form method="POST" action="{{ route('agendas.cerrar', $a) }}" class="d-inline"
                                      data-confirm="¿Cerrar esta agenda? Ya no admitirá nuevas reservas."
                                      data-confirm-estilo="warning">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-warning" title="Cerrar agenda">
                                        <i class="bi bi-lock"></i>
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('agendas.abrir', $a) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-success" title="Reabrir agenda">
                                        <i class="bi bi-unlock"></i>
                                    </button>
                                </form>
                            @endif
                        @endunless

                        @if($a->ocupados === 0)
                            <form method="POST" action="{{ route('agendas.destroy', $a) }}" class="d-inline"
                                  data-confirm="¿Eliminar esta agenda? Esta acción no se puede deshacer.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-secondary py-4">No hay agendas para ese filtro.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $agendas->links() }}</div>
@endsection