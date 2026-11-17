<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Consulta Externa')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

<nav class="navbar navbar-dark ce-topbar d-print-none">
    <div class="container-fluid">
        <button class="navbar-toggler d-md-none" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand" href="{{ route('dashboard') }}">
            <i class="bi bi-hospital"></i> Consulta Externa
        </a>
        <div class="d-flex align-items-center text-white gap-2">
            <a href="{{ route('cuenta.edit') }}" class="text-white text-decoration-none d-none d-sm-inline">
                {{ auth()->user()->nombre }} {{ auth()->user()->paterno }}
                <span class="badge bg-light text-dark text-capitalize">{{ auth()->user()->rol }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i> Salir
                </button>
            </form>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 p-0 ce-sidebar d-print-none">
            <div class="offcanvas-md offcanvas-start" tabindex="-1" id="menu">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title">Menú</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#menu"></button>
                </div>
                <div class="offcanvas-body p-0 d-block">
                    @include('partials.menu')
                </div>
            </div>
        </div>

        <main class="col-md-9 col-lg-10 p-3 p-md-4">
            @include('partials.alertas')
            @yield('contenido')
        </main>
    </div>
</div>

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
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="modalConfirmarOk">Confirmar</button>
            </div>
        </div>
    </div>
</div>

</body>
</html>