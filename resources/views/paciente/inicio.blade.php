@extends('layouts.paciente')

@section('titulo', 'Mis reservas')

@section('contenido')
<h4 class="mb-1">Hola, {{ $paciente->nombre }}</h4>
<p class="text-secondary">Reservas activas: {{ $activas }} de {{ $maximo }}</p>

<div class="d-grid mb-4">
    <a href="{{ route('paciente.reservar') }}" class="btn btn-primary btn-lg">
        <i class="bi bi-calendar-plus"></i> Reservar una ficha
    </a>
</div>

<h5 class="mb-3">Mis próximas fichas</h5>

@forelse($proximas as $f)
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold">{{ $f->fecha->locale('es')->isoFormat('dddd D [de] MMMM') }}</div>
                    <div class="text-secondary">{{ substr($f->hora, 0, 5) }} · Ficha N.º {{ $f->numero ?? '—' }}</div>
                </div>
                <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$f->estado] ?? 'secondary' }}">
                    {{ \App\Models\Ficha::ESTADOS[$f->estado] ?? $f->estado }}
                </span>
            </div>

            @if($f->agenda?->medico)
                <div class="mt-2">
                    {{ $f->agenda->medico->paterno }}, {{ $f->agenda->medico->nombre }}
                    @if($f->agenda->medico->especialidad)
                        <br><small class="text-secondary">{{ $f->agenda->medico->especialidad }}</small>
                    @endif
                </div>
            @endif

            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="{{ route('paciente.reservas.comprobante', $f) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-ticket-detailed"></i> Ver comprobante
                </a>

                @if(in_array($f->id_ficha, $cancelables))
                    <form method="POST" action="{{ route('paciente.reservas.cancelar', $f) }}"
                          data-confirm="¿Cancelar esta reserva? El horario quedará libre para otra persona.">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-x-circle"></i> Cancelar
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@empty
    <div class="alert alert-info">
        No tienes fichas próximas. Pulsa «Reservar una ficha» para sacar una.
    </div>
@endforelse

@if($proximas->isNotEmpty())
    <p class="text-secondary small">Puedes cancelar hasta {{ $horasCancelar }} horas antes de la cita.</p>
@endif

<h5 class="mt-4 mb-3">Historial reciente</h5>

@if($historial->isEmpty())
    <p class="text-secondary">Todavía no tienes fichas anteriores.</p>
@else
    <div class="list-group">
        @foreach($historial as $f)
            <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div>
                    {{ $f->fecha->format('d/m/Y') }} · {{ substr($f->hora, 0, 5) }}
                    <br>
                    <small class="text-secondary">
                        {{ $f->agenda?->medico?->paterno }}, {{ $f->agenda?->medico?->nombre }}
                    </small>
                </div>
                <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$f->estado] ?? 'secondary' }}">
                    {{ \App\Models\Ficha::ESTADOS[$f->estado] ?? $f->estado }}
                </span>
            </div>
        @endforeach
    </div>
@endif
@endsection