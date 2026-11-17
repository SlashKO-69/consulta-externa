@extends('layouts.app')

@section('titulo', 'Fichas')

@section('contenido')
@php
    $estadoActual = (string) $estado;
    // Cada botón conserva la fecha y la búsqueda actuales y cambia solo el estado
    $enlaceEstado = fn (string $valor) => route('fichas.index', array_filter([
        'fecha'  => $fecha,
        'q'      => $q,
        'estado' => $valor,
    ], fn ($v) => $v !== '' && $v !== null));
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-0">Fichas de atención</h3>
        <small class="text-secondary">{{ \Carbon\Carbon::parse($fecha)->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}</small>
    </div>
    <a href="{{ route('fichas.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nueva ficha
    </a>
</div>

<form method="GET" class="row g-2 mb-2">
    <div class="col-8 col-md-3">
        <input type="date" name="fecha" value="{{ $fecha }}" class="form-control" aria-label="Fecha">
    </div>
    <div class="col-4 col-md-1">
        <a href="{{ route('fichas.index') }}" class="btn btn-outline-secondary w-100">Hoy</a>
    </div>
    <div class="col-8 col-md-5">
        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cédula o nombre" aria-label="Paciente">
    </div>
    <div class="col-4 col-md-3">
        <button class="btn btn-primary w-100">Filtrar</button>
    </div>
    {{-- Así el filtro de estado no se pierde al buscar por fecha o nombre --}}
    <input type="hidden" name="estado" value="{{ $estadoActual }}">
</form>

{{-- Filtro por estado: se aplica al tocar --}}
<div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Estado de la ficha">
    <a href="{{ $enlaceEstado('') }}"
       class="btn btn-sm rounded-pill {{ $estadoActual === '' ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
    @foreach(\App\Models\Ficha::ESTADOS as $clave => $nombre)
        <a href="{{ $enlaceEstado((string) $clave) }}"
           class="btn btn-sm rounded-pill {{ $estadoActual === (string) $clave ? 'btn-primary' : 'btn-outline-primary' }}">{{ $nombre }}</a>
    @endforeach
</div>

{{-- Celular: una tarjeta por ficha --}}
<div class="d-md-none">
    <div class="list-group mb-3">
        @forelse($fichas as $f)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $f->paciente->paterno }} {{ $f->paciente->materno }}, {{ $f->paciente->nombre }}</div>
                        <div class="small text-body-secondary">
                            {{ $f->ci_paciente }} · Ficha N.º {{ $f->numero ?? '—' }} · {{ substr($f->hora, 0, 5) }}
                        </div>
                        <div class="small text-body-secondary">
                            @if($f->agenda?->medico)
                                {{ $f->agenda->medico->paterno }}, {{ $f->agenda->medico->nombre }}@if($f->agenda->medico->especialidad) · {{ $f->agenda->medico->especialidad }}@endif
                            @else
                                Sin médico
                            @endif
                            · {{ $f->canal === 'web' ? 'En línea' : 'Presencial' }}
                        </div>
                    </div>
                    <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$f->estado] ?? 'secondary' }} flex-shrink-0">
                        {{ \App\Models\Ficha::ESTADOS[$f->estado] ?? $f->estado }}
                    </span>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a href="{{ route('fichas.comprobante', $f) }}" target="_blank" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bi bi-printer"></i> Comprobante
                    </a>

                    @if($f->estado === 'reservada')
                        @if($f->fecha->isToday())
                            <form method="POST" action="{{ route('fichas.admitir', $f) }}" class="d-flex flex-fill">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-success w-100">
                                    <i class="bi bi-box-arrow-in-right"></i> Admitir
                                </button>
                            </form>
                        @endif

                        @if($f->fecha->lt(today()))
                            <form method="POST" action="{{ route('fichas.noasistio', $f) }}" class="d-flex flex-fill"
                                  data-confirm="¿Marcar esta ficha como «No asistió»?"
                                  data-confirm-estilo="warning">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-outline-warning w-100">
                                    <i class="bi bi-person-dash"></i> No asistió
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('fichas.cancelar', $f) }}" class="d-flex flex-fill"
                              data-confirm="¿Cancelar esta ficha? El cupo quedará libre.">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-center text-secondary py-4">No hay fichas para ese filtro.</div>
        @endforelse
    </div>
</div>

{{-- Pantalla ancha: tabla --}}
<div class="card d-none d-md-block">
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