<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar | Consulta Externa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php $tab = old('tab', request('tab', 'personal')); @endphp
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-md-6 col-lg-5 col-xl-4">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <i class="bi bi-hospital ce-login-icono"></i>
                        <h4 class="mt-2 mb-1">Consulta Externa</h4>
                        <p class="text-secondary mb-0">Ingresa con tu cédula</p>
                    </div>

                    <ul class="nav nav-pills nav-fill mb-4" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tab !== 'paciente' ? 'active' : '' }}" type="button" role="tab"
                                    data-bs-toggle="pill" data-bs-target="#tab-personal">
                                <i class="bi bi-person-badge"></i> Personal
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $tab === 'paciente' ? 'active' : '' }}" type="button" role="tab"
                                    data-bs-toggle="pill" data-bs-target="#tab-paciente">
                                <i class="bi bi-person-heart"></i> Paciente
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- Personal de salud --}}
                        <div class="tab-pane fade {{ $tab !== 'paciente' ? 'show active' : '' }}" id="tab-personal" role="tabpanel">
                            <form method="POST" action="{{ route('login') }}">
                                @csrf
                                <input type="hidden" name="tab" value="personal">
                                <div class="mb-3">
                                    <label class="form-label">Cédula de Identidad</label>
                                    <input type="text" name="ci" value="{{ old('ci') }}"
                                           class="form-control @error('ci') is-invalid @enderror" required>
                                    @error('ci')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Contraseña</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="recordar" id="recordar">
                                    <label class="form-check-label" for="recordar">Recordarme</label>
                                </div>
                                <button class="btn btn-primary w-100">Ingresar</button>
                            </form>
                        </div>

                        {{-- Paciente --}}
                        <div class="tab-pane fade {{ $tab === 'paciente' ? 'show active' : '' }}" id="tab-paciente" role="tabpanel">
                            <form method="POST" action="{{ route('paciente.login') }}">
                                @csrf
                                <input type="hidden" name="tab" value="paciente">
                                <div class="mb-3">
                                    <label class="form-label">Cédula de Identidad</label>
                                    <input type="text" name="pac_ci" value="{{ old('pac_ci') }}"
                                           class="form-control @error('pac_ci') is-invalid @enderror" required>
                                    @error('pac_ci')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Contraseña</label>
                                    <input type="password" name="pac_password"
                                           class="form-control @error('pac_password') is-invalid @enderror" required>
                                    @error('pac_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="recordar" id="recordar_pac">
                                    <label class="form-check-label" for="recordar_pac">Recordarme</label>
                                </div>
                                <button class="btn btn-primary w-100">Ingresar</button>
                            </form>

                            <hr>
                            <p class="text-center text-secondary mb-2">¿Primera vez? Reserva tu ficha desde el celular.</p>
                            <a href="{{ route('paciente.registro') }}" class="btn btn-outline-primary w-100">
                                <i class="bi bi-person-plus"></i> Crear cuenta de paciente
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>