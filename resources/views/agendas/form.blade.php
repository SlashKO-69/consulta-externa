@extends('layouts.app')

@php
    $editar = $agenda->exists;
    $bloqueado = $editar && $ocupados > 0;
@endphp

@section('titulo', $editar ? 'Editar horario' : 'Agregar un día')

@section('contenido')
<h3 class="mb-3">{{ $editar ? 'Editar horario' : 'Agregar un día' }}</h3>

@if($bloqueado)
    <div class="alert alert-warning">
        Este horario ya tiene <strong>{{ $ocupados }}</strong> ficha(s) reservada(s).
        Solo puedes cambiar los cupos, y no por debajo de ese número.
    </div>
@else
    <p class="text-secondary small">
        Los cupos solo se usan en médicos. Si la hora de fin es menor que la de inicio, el horario termina al día siguiente.
    </p>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST"
              action="{{ $editar ? route('agendas.update', $agenda) : route('agendas.store') }}">
            @csrf
            @if($editar) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Empleado</label>
                    <select name="ci_empleado" class="form-select @error('ci_empleado') is-invalid @enderror"
                            @if($bloqueado) disabled @else required @endif>
                        <option value="">Selecciona un empleado</option>
                        @foreach($empleados as $e)
                            <option value="{{ $e->ci }}" @selected(old('ci_empleado', $agenda->ci_empleado) === $e->ci)>
                                {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                                — {{ \App\Models\Empleado::ROLES[$e->rol] ?? $e->rol }}
                            </option>
                        @endforeach
                    </select>
                    @error('ci_empleado')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($empleados->isEmpty())
                        <div class="form-text text-warning">No hay empleados activos. Regístralos primero en Empleados.</div>
                    @endif
                </div>

                @include('partials.campo', ['name' => 'fecha', 'label' => 'Fecha', 'tipo' => 'date', 'col' => 'col-md-3',
                    'valor' => $agenda->fecha?->format('Y-m-d'), 'min' => now()->format('Y-m-d'),
                    'requerido' => !$bloqueado, 'soloLectura' => $bloqueado])
                @include('partials.campo', ['name' => 'cupos', 'label' => 'Cupos (solo médicos)', 'tipo' => 'number', 'col' => 'col-md-3',
                    'valor' => $agenda->cupos, 'min' => max(1, $ocupados), 'max' => 200, 'requerido' => $bloqueado])

                @include('partials.campo', ['name' => 'hora_inicio', 'label' => 'Hora de inicio', 'tipo' => 'time', 'col' => 'col-md-3',
                    'valor' => $agenda->hora_inicio ? substr($agenda->hora_inicio, 0, 5) : null,
                    'requerido' => !$bloqueado, 'soloLectura' => $bloqueado])
                @include('partials.campo', ['name' => 'hora_fin', 'label' => 'Hora de fin', 'tipo' => 'time', 'col' => 'col-md-3',
                    'valor' => $agenda->hora_fin ? substr($agenda->hora_fin, 0, 5) : null,
                    'requerido' => !$bloqueado, 'soloLectura' => $bloqueado])
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> {{ $editar ? 'Guardar cambios' : 'Guardar' }}
                </button>
                <a href="{{ $agenda->ci_empleado ? route('agendas.lista', ['empleado' => $agenda->ci_empleado]) : route('agendas.index') }}"
                   class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection