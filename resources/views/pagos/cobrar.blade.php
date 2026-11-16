@extends('layouts.app')

@section('titulo', 'Cobrar ficha')

@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0">Cobrar ficha N.º {{ $ficha->numero }}</h1>
        <div class="text-body-secondary">{{ $ficha->paterno }} {{ $ficha->materno }}, {{ $ficha->nombre }} · {{ $ficha->ci_paciente }}</div>
    </div>
    <a href="{{ route('pagos.index', ['fecha' => $ficha->fecha]) }}" class="btn btn-outline-secondary">Volver</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form id="form-cobro" method="POST" action="{{ route('pagos.store', $ficha->id_ficha) }}" data-confirm="¿Registrar el cobro de esta ficha?">
    @csrf

    <div class="card mb-3">
        <div class="card-header">Servicios</div>
        <ul class="list-group list-group-flush">
            @forelse ($aranceles as $a)
                <li class="list-group-item d-flex align-items-center gap-3">
                    <input class="form-check-input mt-0 servicio" type="checkbox" name="servicios[]"
                           value="{{ $a->id_arancel }}" id="servicio{{ $a->id_arancel }}"
                           data-precio="{{ $a->precio }}"
                           @checked(in_array($a->id_arancel, array_map('intval', old('servicios', []))))>
                    <label class="flex-grow-1" for="servicio{{ $a->id_arancel }}">{{ $a->nombre }}</label>
                    <span class="text-body-secondary">Bs {{ number_format($a->precio, 2, '.', '') }}</span>
                    <div class="col-3 col-md-2">
                        <input type="number" name="cantidad[{{ $a->id_arancel }}]" min="1" max="20"
                               value="{{ old('cantidad.' . $a->id_arancel, 1) }}"
                               class="form-control form-control-sm cantidad" aria-label="Cantidad">
                    </div>
                </li>
            @empty
                <li class="list-group-item text-body-secondary">No hay servicios activos. Pide al administrador que registre los precios.</li>
            @endforelse
        </ul>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <label for="convenio" class="form-label">Seguro</label>
            <select name="id_convenio" id="convenio" class="form-select">
                <option value="" data-porcentaje="0">Sin seguro</option>
                @foreach ($convenios as $c)
                    <option value="{{ $c->id_convenio }}" data-porcentaje="{{ $c->porcentaje }}"
                            @selected((string) old('id_convenio') === (string) $c->id_convenio)>
                        {{ $c->nombre_ins_seg }} (cubre {{ $c->porcentaje }}%)
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label for="metodo" class="form-label">Forma de pago</label>
            <select name="metodo_pago" id="metodo" class="form-select">
                <option value="efectivo" @selected(old('metodo_pago', 'efectivo') === 'efectivo')>Efectivo</option>
                <option value="qr" @selected(old('metodo_pago') === 'qr')>QR</option>
            </select>
        </div>
    </div>

    <div id="panel-qr" class="card card-body text-center mb-3 d-none">
        @if (file_exists(public_path('img/qr-pago.png')))
            <img src="{{ asset('img/qr-pago.png') }}" alt="QR de pago del centro" class="img-fluid mx-auto col-8 col-md-4">
            <div class="mt-2 text-body-secondary">Confirma que el pago llegó antes de registrar el cobro.</div>
        @else
            <div class="text-body-secondary">Falta la imagen del QR. Guárdala como <code>public/img/qr-pago.png</code>.</div>
        @endif
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-6">Subtotal</dt>
                <dd class="col-6 text-end" id="r-subtotal">Bs 0.00</dd>
                <dt class="col-6">Cubre el seguro</dt>
                <dd class="col-6 text-end" id="r-cubre">Bs 0.00</dd>
                <dt class="col-6 fs-5">Total a pagar</dt>
                <dd class="col-6 text-end fs-5 fw-bold mb-0" id="r-total">Bs 0.00</dd>
            </dl>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Registrar cobro</button>
</form>

<script>
    (function () {
        const form = document.getElementById('form-cobro');
        const convenio = document.getElementById('convenio');
        const metodo = document.getElementById('metodo');
        const panelQr = document.getElementById('panel-qr');
        const dinero = n => 'Bs ' + n.toFixed(2);

        function calcular() {
            let subtotal = 0;
            form.querySelectorAll('.servicio:checked').forEach(function (marca) {
                const cantidad = parseInt(marca.closest('li').querySelector('.cantidad').value, 10) || 1;
                subtotal += parseFloat(marca.dataset.precio) * cantidad;
            });

            const porcentaje = parseFloat(convenio.options[convenio.selectedIndex].dataset.porcentaje) || 0;
            const cubre = Math.round(subtotal * porcentaje) / 100;
            const total = subtotal - cubre;

            document.getElementById('r-subtotal').textContent = dinero(subtotal);
            document.getElementById('r-cubre').textContent = dinero(cubre);
            document.getElementById('r-total').textContent = dinero(total);

            panelQr.classList.toggle('d-none', !(metodo.value === 'qr' && total > 0));
        }

        form.addEventListener('input', calcular);
        form.addEventListener('change', calcular);
        calcular();
    })();
</script>
@endsection