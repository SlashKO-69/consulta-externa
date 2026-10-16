@extends('layouts.app')

@section('titulo', 'Mi cuenta')

@section('contenido')
<h3 class="mb-1">Mi cuenta</h3>
<p class="text-secondary">
    {{ auth()->user()->nombre }} {{ auth()->user()->paterno }} · Cédula {{ auth()->user()->ci }}
</p>

<div class="row">
    <div class="col-md-8 col-lg-5">
        <div class="card">
            <div class="card-body">
                <h5 class="mb-3">Cambiar contraseña</h5>
                <form method="POST" action="{{ route('cuenta.password') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        @include('partials.campo', ['name' => 'password_actual', 'tipo' => 'password', 'col' => 'col-12',
                            'label' => 'Contraseña actual', 'requerido' => true])
                        @include('partials.campo', ['name' => 'password', 'tipo' => 'password', 'col' => 'col-12',
                            'label' => 'Nueva contraseña', 'requerido' => true, 'ayuda' => 'Mínimo 8 caracteres.'])
                        @include('partials.campo', ['name' => 'password_confirmation', 'tipo' => 'password', 'col' => 'col-12',
                            'label' => 'Confirmar nueva contraseña', 'requerido' => true])
                    </div>
                    <button class="btn btn-primary mt-3">Actualizar contraseña</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection