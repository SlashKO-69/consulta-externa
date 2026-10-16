@extends('layouts.app')

@section('titulo', 'Nueva ficha')

@section('contenido')
<h3 class="mb-3">Nueva ficha</h3>

<div class="row">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('fichas.create') }}" class="row g-2 align-items-end">
                    <div class="col">
                        <label class="form-label">Cédula o código del paciente</label>
                        <input type="text" name="ci" value="{{ $ci }}" class="form-control"
                               placeholder="Ej.: 1234567 o SIN-00001" autofocus>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Buscar</button>
                    </div>
                </form>
                <div class="form-text mt-2">
                    ¿Paciente nuevo? <a href="{{ route('pacientes.verificar') }}">Regístralo primero</a>.
                </div>
            </div>
        </div>

        @if($ci !== '' && !$paciente)
            <div class="alert alert-warning">
                No existe un paciente con la cédula o código <strong>{{ $ci }}</strong>.
                @unless(str_starts_with($ci, 'SIN-'))
                    <a href="{{ route('pacientes.create', ['ci' => $ci]) }}" class="alert-link">Registrar paciente</a>
                @endunless
            </div>
        @endif
    </div>
</div>

@if($paciente)
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between gap-2">
            <div>
                <div class="fw-semibold fs-5">
                    {{ $paciente->paterno }} {{ $paciente->materno }}, {{ $paciente->nombre }}
                </div>
                <small class="text-secondary">
                    {{ $paciente->ci }} · {{ $paciente->edad_texto }}
                    @if($paciente->celular) · {{ $paciente->celular }} @endif
                </small>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('fichas.store') }}">
        @csrf
        <input type="hidden" name="ci_paciente" value="{{ $paciente->ci }}">

        @error('ci_paciente')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror
        @error('id_agenda')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <div class="card">
            <div class="card-header">Elige la agenda</div>
            @if($agendas->isEmpty())
                <div class="card-body">
                    <div class="alert alert-info mb-0">
                        No hay agendas con cupos disponibles.
                        <a href="{{ route('agendas.create') }}" class="alert-link">Crear una agenda</a>
                    </div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Fecha</th>
                                <th>Horario</th>
                                <th>Médico</th>
                                <th>Cupos libres</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($agendas as $a)
                            <tr>
                                <td>
                                    <input class="form-check-input" type="radio" name="id_agenda"
                                           value="{{ $a->id_agenda }}" id="ag{{ $a->id_agenda }}"
                                           data-hoy="{{ $a->fecha->isToday() ? '1' : '0' }}"
                                           @checked((string) old('id_agenda') === (string) $a->id_agenda) required>
                                </td>
                                <td>
                                    <label for="ag{{ $a->id_agenda }}">
                                        {{ $a->fecha->locale('es')->translatedFormat('D d/m/Y') }}
                                    </label>
                                    @if($a->fecha->isToday())
                                        <span class="badge text-bg-primary ms-1">Hoy</span>
                                    @endif
                                </td>
                                <td>{{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }}</td>
                                <td>
                                    {{ $a->medico->paterno }}, {{ $a->medico->nombre }}
                                    @if($a->medico->especialidad)
                                        <br><small class="text-secondary">{{ $a->medico->especialidad }}</small>
                                    @endif
                                </td>
                                <td>{{ $a->cupos - $a->ocupados }} de {{ $a->cupos }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-body border-top">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="admitir" id="admitir" value="1"
                               @checked(old('admitir')) disabled>
                        <label class="form-check-label" for="admitir">
                            El paciente está presente: admitir ahora
                        </label>
                        <div class="form-text" id="admitirAyuda">
                            Elige primero una agenda de hoy para poder admitir ahora.
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if($agendas->isNotEmpty())
            <div class="mt-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-ticket-detailed"></i> Emitir ficha</button>
                <a href="{{ route('fichas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        @endif
    </form>

    <script>
        (function () {
            var radios = document.querySelectorAll('input[name="id_agenda"]');
            var admitir = document.getElementById('admitir');
            var ayuda = document.getElementById('admitirAyuda');

            if (!admitir) { return; }

            function actualizar() {
                var elegida = document.querySelector('input[name="id_agenda"]:checked');
                var esHoy = !!elegida && elegida.dataset.hoy === '1';

                admitir.disabled = !esHoy;
                if (!esHoy) { admitir.checked = false; }

                if (!elegida) {
                    ayuda.textContent = 'Elige primero una agenda de hoy para poder admitir ahora.';
                } else if (esHoy) {
                    ayuda.textContent = 'Pasa directo a triaje.';
                } else {
                    ayuda.textContent = 'Esta agenda no es de hoy: la ficha quedará reservada y se admitirá el día de la cita.';
                }
            }

            radios.forEach(function (r) { r.addEventListener('change', actualizar); });
            actualizar();
        })();
    </script>
@endif
@endsection