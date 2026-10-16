@extends('layouts.paciente')

@section('titulo', 'Reservar ficha')

@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="mb-0">Reservar una ficha</h4>
    <a href="{{ route('paciente.inicio') }}" class="btn btn-sm btn-outline-secondary">Volver</a>
</div>
<p class="text-secondary">Reservas activas: {{ $activas }} de {{ $maximo }}</p>

<form method="GET" class="mb-3">
    <label class="form-label">Especialidad</label>
    <div class="input-group">
        <select name="especialidad" class="form-select">
            <option value="">Todas</option>
            @foreach($especialidades as $e)
                <option value="{{ $e }}" @selected($especialidad === $e)>{{ $e }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Filtrar</button>
    </div>
</form>

@error('id_agenda')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror

@if($agendas->isEmpty())
    <div class="alert alert-info">
        No hay horarios disponibles por ahora. Vuelve a intentarlo más tarde o consulta en admisión.
    </div>
@else
    <form method="POST" action="{{ route('paciente.reservar.guardar') }}">
        @csrf

        @foreach($agendas->groupBy(fn ($a) => $a->fecha->toDateString()) as $dia => $delDia)
            <h6 class="text-secondary mt-3">
                {{ \Carbon\Carbon::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM') }}
                @if(\Carbon\Carbon::parse($dia)->isToday())
                    <span class="badge text-bg-primary ms-1">Hoy</span>
                @endif
            </h6>
            <div class="list-group mb-2">
                @foreach($delDia as $a)
                    <label class="list-group-item d-flex gap-3 align-items-start" for="ag{{ $a->id_agenda }}">
                        <input class="form-check-input mt-1" type="radio" name="id_agenda"
                               value="{{ $a->id_agenda }}" id="ag{{ $a->id_agenda }}"
                               @checked((string) old('id_agenda') === (string) $a->id_agenda) required>
                        <span>
                            <span class="fw-semibold">{{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }}</span>
                            <br>{{ $a->medico->paterno }}, {{ $a->medico->nombre }}
                            @if($a->medico->especialidad)
                                <small class="text-secondary">· {{ $a->medico->especialidad }}</small>
                            @endif
                            <br><small class="text-secondary">Cupos libres: {{ $a->cupos - $a->ocupados }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        @endforeach

        <div class="d-grid mt-3">
            <button class="btn btn-primary btn-lg"><i class="bi bi-check-lg"></i> Confirmar reserva</button>
        </div>
    </form>
@endif
@endsection