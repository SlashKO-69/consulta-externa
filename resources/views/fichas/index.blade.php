@extends('layouts.app')

@section('titulo', 'Fichas')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-0">Fichas de atención</h3>
        <small class="text-secondary">{{ \Carbon\Carbon::parse($fecha)->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}</small>
    </div>
    <a href="{{ route('fichas.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nueva ficha
    </a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Fecha</label>
        <input type="date" name="fecha" value="{{ $fecha }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Estado</label>
        <select name="estado" class="form-select">
            <option value="">Todos</option>
            @foreach(\App\Models\Ficha::ESTADOS as $clave => $nombre)
                <option value="{{ $clave }}" @selected($estado === $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Paciente</label>
        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cédula o nombre">
    </div>
    <div class="col-md-3 d-flex align-items-end gap-2">
        <button class="btn btn-outline-primary">Filtrar</button>
        <a href="{{ route('fichas.index') }}" class="btn btn-link">Hoy</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>N.º</th>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                    <th>Canal</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($fichas as $f)
                <tr>
                    <td class="fw-bold">{{ $f->numero ?? '—' }}</td>
                    <td>{{ substr($f->hora, 0, 5) }}</td>
                    <td>
                        {{ $f->paciente->paterno }} {{ $f->paciente->materno }}, {{ $f->paciente->nombre }}
                        <br><small class="text-secondary">{{ $f->ci_paciente }}</small>
                    </td>
                    <td>
                        @if($f->agenda?->medico)
                            {{ $f->agenda->medico->paterno }}, {{ $f->agenda->medico->nombre }}
                            <br><small class="text-secondary">
                                {{ $f->agenda->medico->ci }}@if($f->agenda->medico->especialidad) · {{ $f->agenda->medico->especialidad }}@endif
                            </small>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $f->canal === 'web' ? 'En línea' : 'Presencial' }}</td>
                    <td>
                        <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$f->estado] ?? 'secondary' }}">
                            {{ \App\Models\Ficha::ESTADOS[$f->estado] ?? $f->estado }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('fichas.comprobante', $f) }}" target="_blank"
                           class="btn btn-sm btn-outline-secondary" title="Comprobante">
                            <i class="bi bi-printer"></i>
                        </a>

                        @if($f->estado === 'reservada')
                            @if($f->fecha->isToday())
                                <form method="POST" action="{{ route('fichas.admitir', $f) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-success" title="Admitir (el paciente llegó)">
                                        <i class="bi bi-box-arrow-in-right"></i>
                                    </button>
                                </form>
                            @endif

                            @if($f->fecha->lt(today()))
                                <form method="POST" action="{{ route('fichas.noasistio', $f) }}" class="d-inline"
                                      data-confirm="¿Marcar esta ficha como «No asistió»?"
                                      data-confirm-estilo="warning">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-warning" title="No asistió">
                                        <i class="bi bi-person-dash"></i>
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('fichas.cancelar', $f) }}" class="d-inline"
                                  data-confirm="¿Cancelar esta ficha? El cupo quedará libre.">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-danger" title="Cancelar ficha">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-secondary py-4">No hay fichas para ese filtro.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $fichas->links() }}</div>
@endsection