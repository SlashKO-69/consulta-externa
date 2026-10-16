@extends('layouts.app')

@php $editar = $empleado->exists; @endphp

@section('titulo', $editar ? 'Editar empleado' : 'Nuevo empleado')

@section('contenido')
<h3 class="mb-3">{{ $editar ? 'Editar empleado' : 'Nuevo empleado' }}</h3>

<div class="card">
    <div class="card-body">
        <form method="POST"
              action="{{ $editar ? route('empleados.update', $empleado) : route('empleados.store') }}">
            @csrf
            @if($editar) @method('PUT') @endif

            <div class="row g-3">
                @include('partials.campo', ['name' => 'ci', 'label' => 'Cédula de Identidad', 'col' => 'col-md-4',
                    'valor' => $empleado->ci, 'requerido' => !$editar, 'soloLectura' => $editar,
                    'ayuda' => $editar ? 'La cédula no se puede modificar.' : null])
                @include('partials.campo', ['name' => 'nombre', 'label' => 'Nombre', 'col' => 'col-md-4',
                    'valor' => $empleado->nombre, 'requerido' => true])
                @include('partials.campo', ['name' => 'paterno', 'label' => 'Apellido paterno', 'col' => 'col-md-4',
                    'valor' => $empleado->paterno, 'requerido' => true])
                @include('partials.campo', ['name' => 'materno', 'label' => 'Apellido materno', 'col' => 'col-md-4',
                    'valor' => $empleado->materno])

                <div class="col-md-4">
                    <label class="form-label">Rol</label>
                    <select name="rol" class="form-select @error('rol') is-invalid @enderror" required>
                        <option value="">Selecciona un rol</option>
                        @foreach(\App\Models\Empleado::ROLES as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old('rol', $empleado->rol) === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    @error('rol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @include('partials.campo', ['name' => 'especialidad', 'label' => 'Especialidad', 'col' => 'col-md-4',
                    'valor' => $empleado->especialidad, 'ayuda' => 'Obligatoria para el rol Médico.'])
                @include('partials.campo', ['name' => 'correo', 'label' => 'Correo', 'tipo' => 'email', 'col' => 'col-md-4',
                    'valor' => $empleado->correo])
                @include('partials.campo', ['name' => 'telefono', 'label' => 'Teléfono', 'col' => 'col-md-4',
                    'valor' => $empleado->telefono])

                @include('partials.campo', ['name' => 'password', 'tipo' => 'password', 'col' => 'col-md-4',
                    'label' => $editar ? 'Nueva contraseña (opcional)' : 'Contraseña',
                    'requerido' => !$editar,
                    'ayuda' => $editar ? 'Déjala vacía para mantener la actual. Úsala para restablecerla si el empleado la olvidó.' : 'Mínimo 8 caracteres.'])
                @include('partials.campo', ['name' => 'password_confirmation', 'tipo' => 'password', 'col' => 'col-md-4',
                    'label' => 'Confirmar contraseña', 'requerido' => !$editar])
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> {{ $editar ? 'Guardar cambios' : 'Registrar empleado' }}
                </button>
                <a href="{{ route('empleados.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection