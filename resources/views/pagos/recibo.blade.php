@extends('layouts.app')

@section('titulo', 'Recibo')

@section('contenido')
<style>
    /* El recibo siempre se ve como papel: fondo blanco y texto oscuro, sin importar el tema de la app */
    .recibo {
        --bs-card-bg: #fff;
        background-color: #fff !important;
        color: #212529 !important;
        border-color: #dee2e6 !important;
    }
    .recibo .table {
        --bs-table-bg: #fff;
        --bs-table-color: #212529;
        --bs-table-border-color: #dee2e6;
    }
    .recibo .text-body-secondary {
        color: #6c757d !important;
    }

    /* Al imprimir sale solo el recibo, sin bordes ni sombras */
    @media print {
        .recibo {
            border: 0 !important;
            box-shadow: none !important;
            width: 100% !important;
            max-width: 100% !important;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
    <h1 class="h3 mb-0">Recibo</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('pagos.index', ['fecha' => $pago->ficha_fecha]) }}" class="btn btn-outline-secondary">Volver</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir</button>
    </div>
</div>

<div class="card recibo col-lg-7 mx-auto" data-bs-theme="light">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
            <div>
                <div class="h5 mb-0">Recibo N.º {{ str_pad($pago->numero_recibo, 6, '0', STR_PAD_LEFT) }}</div>
                <div class="text-body-secondary">{{ \Illuminate\Support\Carbon::parse($pago->fechapago)->format('d/m/Y H:i') }}</div>
            </div>
            <div class="text-end">
                <div>Ficha N.º {{ $pago->ficha_numero }}</div>
                <div class="text-body-secondary">{{ \Illuminate\Support\Carbon::parse($pago->ficha_fecha)->format('d/m/Y') }}</div>
            </div>
        </div>

        <p class="mb-3">
            <strong>Paciente:</strong> {{ $pago->paciente_paterno }} {{ $pago->paciente_materno }}, {{ $pago->paciente_nombre }}<br>
            <strong>Cédula:</strong> {{ $pago->paciente_ci }}
        </p>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Servicio</th>
                        <th class="text-end">Cant.</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detalles as $d)
                        <tr>
                            <td>{{ $d->nombre }}</td>
                            <td class="text-end">{{ $d->cantidad }}</td>
                            <td class="text-end">{{ number_format($d->precio_unitario, 2, '.', '') }}</td>
                            <td class="text-end">{{ number_format($d->subtotal, 2, '.', '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <dl class="row mb-3">
            <dt class="col-6">Subtotal</dt>
            <dd class="col-6 text-end">Bs {{ number_format($subtotal, 2, '.', '') }}</dd>
            @if ($pago->id_convenio)
                <dt class="col-6">{{ $pago->nombre_ins_seg }} ({{ $pago->porcentaje_aplicado }}%)</dt>
                <dd class="col-6 text-end">− Bs {{ number_format($cubre, 2, '.', '') }}</dd>
            @endif
            <dt class="col-6 fs-5">Total pagado</dt>
            <dd class="col-6 text-end fs-5 fw-bold mb-0">Bs {{ number_format($pago->montototal, 2, '.', '') }}</dd>
        </dl>

        <div class="text-body-secondary small">
            Forma de pago: {{ ['efectivo' => 'Efectivo', 'qr' => 'QR', 'seguro' => 'Cubierto por el seguro'][$pago->metodo_pago] ?? $pago->metodo_pago }}<br>
            Cobró: {{ $pago->cajero_nombre }} {{ $pago->cajero_paterno }}
        </div>
    </div>
</div>
@endsection