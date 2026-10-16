@extends('layouts.app')

@php
    $editar = $paciente->exists;
    $sinCedula = !$editar && (string) old('sin_cedula', request('sin_cedula')) === '1';
@endphp

@section('titulo', $editar ? 'Editar paciente' : 'Nuevo paciente')

@section('contenido')
<h3 class="mb-3">{{ $editar ? 'Editar paciente' : 'Nuevo paciente' }}</h3>

<div class="card">
    <div class="card-body">
        <form method="POST"
              action="{{ $editar ? route('pacientes.update', $paciente) : route('pacientes.store') }}">
            @csrf
            @if($editar) @method('PUT') @endif
            @if($sinCedula) <input type="hidden" name="sin_cedula" value="1"> @endif

            <div class="row g-3">
                @if($sinCedula)
                    <div class="col-md-4">
                        <label class="form-label">Cédula de Identidad</label>
                        <input type="text" class="form-control" value="Se generará un código provisional" disabled>
                        <div class="form-text">Para pacientes sin cédula, por ejemplo niños.</div>
                    </div>
                @else
                    @include('partials.campo', ['name' => 'ci', 'label' => 'Cédula de Identidad', 'col' => 'col-md-4',
                        'valor' => $paciente->ci, 'requerido' => !$editar, 'soloLectura' => $editar,
                        'ayuda' => $editar ? 'La cédula o código no se puede modificar.' : null])
                @endif

                @include('partials.campo', ['name' => 'nombre', 'label' => 'Nombre', 'col' => 'col-md-4',
                    'valor' => $paciente->nombre, 'requerido' => true])
                @include('partials.campo', ['name' => 'paterno', 'label' => 'Apellido paterno', 'col' => 'col-md-4',
                    'valor' => $paciente->paterno, 'requerido' => true])
                @include('partials.campo', ['name' => 'materno', 'label' => 'Apellido materno', 'col' => 'col-md-4',
                    'valor' => $paciente->materno])
                @include('partials.campo', ['name' => 'fecha_nacimiento', 'label' => 'Fecha de nacimiento', 'tipo' => 'date',
                    'col' => 'col-md-4', 'valor' => $paciente->fecha_nacimiento?->format('Y-m-d'),
                    'max' => now()->format('Y-m-d'), 'requerido' => true])

                <div class="col-md-4">
                    <label class="form-label">Sexo</label>
                    <select name="sexo" class="form-select @error('sexo') is-invalid @enderror">
                        <option value="">Sin especificar</option>
                        @foreach(\App\Models\Paciente::SEXOS as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old('sexo', $paciente->sexo) === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    @error('sexo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @include('partials.campo', ['name' => 'celular', 'label' => 'Celular', 'col' => 'col-md-4',
                    'valor' => $paciente->celular])
                @include('partials.campo', ['name' => 'direccion', 'label' => 'Dirección', 'col' => 'col-md-8',
                    'valor' => $paciente->direccion])
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> {{ $editar ? 'Guardar cambios' : 'Registrar paciente' }}
                </button>
                <a href="{{ route('pacientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

@if($editar)
    <div class="card mt-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-semibold">Cuenta web del paciente</div>
                <small class="text-secondary">
                    {{ $paciente->password ? 'Tiene cuenta para reservar desde el celular.' : 'Todavía no creó su cuenta.' }}
                </small>
            </div>

            @if($paciente->password)
                <form method="POST" action="{{ route('pacientes.cuenta.reiniciar', $paciente) }}"
                      data-confirm="¿Reiniciar la cuenta web de este paciente? Podrá crear una nueva contraseña desde el celular con su cédula y su fecha de nacimiento."
                      data-confirm-estilo="warning">
                    @csrf @method('PATCH')
                    <button class="btn btn-outline-warning">
                        <i class="bi bi-key"></i> Reiniciar cuenta web
                    </button>
                </form>
            @endif
        </div>
    </div>
@endif
@endsection