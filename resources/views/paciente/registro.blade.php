<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear cuenta | Consulta Externa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-6">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-plus ce-login-icono"></i>
                        <h4 class="mt-2 mb-1">Crear cuenta de paciente</h4>
                        <p class="text-secondary mb-0">Para reservar tu ficha desde el celular</p>
                    </div>

                    <form method="POST" action="{{ route('paciente.registrar') }}">
                        @csrf
                        <div class="row g-3">
                            @include('partials.campo', ['name' => 'ci', 'label' => 'Cédula de Identidad', 'col' => 'col-12',
                                'requerido' => true,
                                'ayuda' => 'Si ya te atendieron en el centro, usa la misma cédula: tu cuenta se enlaza con tu registro y tus datos se toman de él.'])
                            @include('partials.campo', ['name' => 'fecha_nacimiento', 'label' => 'Fecha de nacimiento',
                                'tipo' => 'date', 'col' => 'col-sm-6', 'max' => now()->format('Y-m-d'), 'requerido' => true])
                            @include('partials.campo', ['name' => 'celular', 'label' => 'Celular', 'tipo' => 'tel',
                                'col' => 'col-sm-6', 'requerido' => true])
                            @include('partials.campo', ['name' => 'nombre', 'label' => 'Nombre', 'col' => 'col-sm-6',
                                'requerido' => true])
                            @include('partials.campo', ['name' => 'paterno', 'label' => 'Apellido paterno', 'col' => 'col-sm-6',
                                'requerido' => true])
                            @include('partials.campo', ['name' => 'materno', 'label' => 'Apellido materno', 'col' => 'col-12'])
                            @include('partials.campo', ['name' => 'password', 'label' => 'Contraseña', 'tipo' => 'password',
                                'col' => 'col-sm-6', 'requerido' => true, 'ayuda' => 'Mínimo 8 caracteres.'])
                            @include('partials.campo', ['name' => 'password_confirmation', 'label' => 'Confirmar contraseña',
                                'tipo' => 'password', 'col' => 'col-sm-6', 'requerido' => true])
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button class="btn btn-primary btn-lg">Crear cuenta</button>
                            <a href="{{ route('login', ['tab' => 'paciente']) }}" class="btn btn-outline-secondary">
                                Ya tengo cuenta
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>