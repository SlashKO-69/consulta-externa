<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Mis reservas') | Consulta Externa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

<nav class="navbar navbar-dark ce-topbar">
    <div class="container">
        <a class="navbar-brand" href="{{ route('paciente.inicio') }}">
            <i class="bi bi-hospital"></i> Consulta Externa
        </a>
        <div class="d-flex align-items-center text-white gap-2">
            <span class="d-none d-sm-inline">{{ auth('paciente')->user()->nombre }}</span>
            <form method="POST" action="{{ route('paciente.logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i> Salir
                </button>
            </form>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            @include('partials.alertas')
            @yield('contenido')
        </div>
    </div>
</main>

{{-- Modal de confirmación (lo usan los formularios con data-confirm) --}}
<div class="modal fade" id="modalConfirmar" tabindex="-1" aria-labelledby="modalConfirmarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarTitulo">Confirmar acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modalConfirmarTexto"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Volver</button>
                <button type="button" class="btn btn-danger" id="modalConfirmarOk">Confirmar</button>
            </div>
        </div>
    </div>
</div>

</body>
</html>