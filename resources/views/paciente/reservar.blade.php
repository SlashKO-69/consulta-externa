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
    <form method="POST" action="{{ route('paciente.reservar.guardar') }}" id="form-reserva">
        @csrf

        @foreach($agendas->groupBy(fn ($a) => $a->fecha->toDateString()) as $dia => $delDia)
            @php
                $diaTexto = \Carbon\Carbon::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM');
            @endphp
            <h6 class="text-secondary mt-3">
                {{ $diaTexto }}
                @if(\Carbon\Carbon::parse($dia)->isToday())
                    <span class="badge text-bg-primary ms-1">Hoy</span>
                @endif
            </h6>
            <div class="list-group mb-2">
                @foreach($delDia as $a)
                    <label class="list-group-item d-flex gap-3 align-items-start" for="ag{{ $a->id_agenda }}">
                        <input class="form-check-input mt-1" type="radio" name="id_agenda"
                               value="{{ $a->id_agenda }}" id="ag{{ $a->id_agenda }}"
                               data-resumen="{{ $diaTexto }} · {{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }} · {{ $a->medico->paterno }}, {{ $a->medico->nombre }}"
                               @checked((string) old('id_agenda') === (string) $a->id_agenda)>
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

        <div class="sticky-bottom bg-body-tertiary border-top py-2 mt-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <small class="text-secondary flex-grow-1" id="resumen-reserva">Elige un horario para reservar.</small>
                <button class="btn btn-primary" id="btn-confirmar" disabled>
                    <i class="bi bi-check-lg"></i> Confirmar reserva
                </button>
            </div>
        </div>
    </form>

    <script>
        (function () {
            const form = document.getElementById('form-reserva');
            const boton = document.getElementById('btn-confirmar');
            const resumen = document.getElementById('resumen-reserva');

            function actualizar() {
                const elegido = form.querySelector('input[name="id_agenda"]:checked');
                boton.disabled = !elegido;
                resumen.textContent = elegido ? elegido.dataset.resumen : 'Elige un horario para reservar.';
            }

            form.addEventListener('change', actualizar);
            actualizar();
        })();
    </script>
@endif
@endsection