@extends('layouts.app')

@section('titulo', 'Cargar horario')

@section('contenido')
@php
    $diasSemana = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom'];
    $marcados = array_map('intval', (array) old('dias', [1, 2, 3, 4, 5]));
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Cargar horario</h3>
    <a href="{{ route('agendas.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<p class="text-secondary small">
    Crea el mismo horario en los días de la semana que marques, durante todo el mes.
    Se omiten los días pasados y los que se crucen con otro horario.
</p>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('agendas.lote.store') }}"
              data-confirm="¿Crear los horarios de este mes para el empleado seleccionado?"
              data-confirm-estilo="warning">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Empleado</label>
                    <select name="ci_empleado" class="form-select" required>
                        <option value="">Selecciona un empleado</option>
                        @foreach($empleados as $e)
                            <option value="{{ $e->ci }}" @selected(old('ci_empleado', $seleccionado) === $e->ci)>
                                {{ $e->paterno }} {{ $e->materno }}, {{ $e->nombre }}
                                — {{ \App\Models\Empleado::ROLES[$e->rol] ?? $e->rol }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mes</label>
                    <input type="month" name="mes" value="{{ old('mes', now()->format('Y-m')) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Cupos (solo médicos)</label>
                    <input type="number" name="cupos" value="{{ old('cupos', 10) }}" min="1" max="200" class="form-control">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Hora de inicio</label>
                    <input type="time" name="hora_inicio" value="{{ old('hora_inicio') }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hora de fin</label>
                    <input type="time" name="hora_fin" value="{{ old('hora_fin') }}" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label d-block">Días de la semana</label>
                    @foreach($diasSemana as $num => $nombre)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="dias[]" value="{{ $num }}"
                                   id="dia{{ $num }}" @checked(in_array($num, $marcados, true))>
                            <label class="form-check-label" for="dia{{ $num }}">{{ $nombre }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-calendar-plus"></i> Cargar horario
                </button>
                <a href="{{ route('agendas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection