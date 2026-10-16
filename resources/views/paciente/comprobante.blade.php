<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante de ficha N.º {{ $ficha->numero ?? $ficha->id_ficha }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $medico = $ficha->agenda?->medico;
    $texto = 'Mi ficha en Consulta Externa: N.º ' . ($ficha->numero ?? $ficha->id_ficha)
        . ' · ' . $ficha->fecha->locale('es')->isoFormat('ddd DD/MM/YYYY') . ' ' . substr($ficha->hora, 0, 5)
        . ($medico ? ' · ' . $medico->paterno . ' ' . $medico->nombre : '');
@endphp
<div class="container py-4">

    <div class="d-print-none">
        <div class="row justify-content-center">
            <div class="col-sm-8 col-md-6 col-lg-4">
                @include('partials.alertas')
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Imprimir
            </button>
            <a href="https://wa.me/?text={{ rawurlencode($texto) }}" target="_blank" rel="noopener"
               class="btn btn-success">
                <i class="bi bi-whatsapp"></i> Compartir
            </a>
            <a href="{{ route('paciente.inicio') }}" class="btn btn-outline-primary">Mis reservas</a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-sm-8 col-md-6 col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="text-center mb-0">Consulta Externa</h5>
                    <p class="text-center text-secondary small mb-3">Comprobante de reserva en línea</p>

                    <div class="text-center mb-3">
                        <div class="small text-secondary">Ficha N.º</div>
                        <div class="display-3 fw-bold text-primary lh-1">{{ $ficha->numero ?? $ficha->id_ficha }}</div>
                    </div>

                    <ul class="list-group list-group-flush">
                        <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                            <span class="text-secondary">Fecha</span>
                            <strong class="text-end">{{ $ficha->fecha->locale('es')->isoFormat('ddd DD/MM/YYYY') }}</strong>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                            <span class="text-secondary">Hora</span>
                            <strong class="text-end">{{ substr($ficha->hora, 0, 5) }}</strong>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                            <span class="text-secondary">Médico</span>
                            <strong class="text-end">{{ $medico?->paterno }} {{ $medico?->nombre }}</strong>
                        </li>
                        @if($medico?->especialidad)
                            <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                                <span class="text-secondary">Especialidad</span>
                                <strong class="text-end">{{ $medico->especialidad }}</strong>
                            </li>
                        @endif
                        <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                            <span class="text-secondary">Paciente</span>
                            <strong class="text-end">{{ $ficha->paciente->paterno }} {{ $ficha->paciente->materno }}, {{ $ficha->paciente->nombre }}</strong>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                            <span class="text-secondary">Cédula</span>
                            <strong class="text-end">{{ $ficha->ci_paciente }}</strong>
                        </li>
                        <li class="list-group-item bg-transparent d-flex justify-content-between gap-3 px-0">
                            <span class="text-secondary">Estado</span>
                            <strong class="text-end">{{ \App\Models\Ficha::ESTADOS[$ficha->estado] ?? $ficha->estado }}</strong>
                        </li>
                    </ul>

                    @if($ficha->estado === 'cancelada')
                        <div class="alert alert-warning text-center py-1 mt-3 mb-0">RESERVA CANCELADA</div>
                    @endif
                </div>
                <div class="card-footer text-center text-secondary small">
                    Reservado en línea · Presenta este comprobante en admisión
                </div>
            </div>
        </div>
    </div>

</div>
</body>
</html>