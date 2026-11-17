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

@php
    // El QR del centro puede estar guardado como PNG, JPG o JPEG
    $qr = collect(['png', 'jpg', 'jpeg'])
        ->map(fn ($extension) => 'img/qr-pago.' . $extension)
        ->first(fn ($ruta) => file_exists(public_path($ruta)));
@endphp

<form id="form-cobro" method="POST" action="{{ route('pagos.store', $ficha->id_ficha) }}" data-confirm="¿Registrar el cobro de esta ficha?">
    @csrf

    <div class="card">
        <div class="card-header">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-4">Servicios</div>
                @if (count($aranceles))
                    <div class="col-12 col-md-8">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" id="buscar-servicio" class="form-control"
                                   placeholder="Buscar servicio..." autocomplete="off" aria-label="Buscar servicio">
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <ul class="list-group list-group-flush" id="lista-servicios">
            @forelse ($aranceles as $a)
                <li class="list-group-item d-flex align-items-center gap-3 item-servicio" style="cursor: pointer;">
                    <input class="form-check-input mt-0 servicio" type="checkbox" name="servicios[]"
                           value="{{ $a->id_arancel }}" id="servicio{{ $a->id_arancel }}"
                           data-precio="{{ $a->precio }}"
                           @checked(in_array($a->id_arancel, array_map('intval', old('servicios', $sugeridos ?? []))))>
                    <label class="flex-grow-1 nombre-servicio" for="servicio{{ $a->id_arancel }}">{{ $a->nombre }}</label>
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
            <li id="sin-resultados" class="list-group-item text-body-secondary d-none">Ningún servicio coincide con la búsqueda.</li>
        </ul>
    </div>

    {{-- Espacio al final para que la barra fija no tape el último servicio --}}
    <div id="barra-cobro-espacio"></div>

    {{-- Barra fija abajo: todo el cobro viaja con ella. Su posición y ancho se ajustan con JavaScript
         al formulario, así queda bien en escritorio y en celular sin tapar el menú lateral. --}}
    <div id="barra-cobro" class="bg-body border-top shadow"
         style="position: fixed; bottom: 0; left: 0; z-index: 1030; padding-bottom: env(safe-area-inset-bottom);">

        {{-- Detalles del cobro: se despliegan hacia arriba --}}
        <div id="detalle-cobro" class="px-3 pt-3 d-none" style="max-height: 60vh; overflow-y: auto;">
            <div class="row g-3">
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

                <div id="panel-qr" class="col-12 text-center d-none">
                    @if ($qr)
                        <img src="{{ asset($qr) }}" alt="QR de pago del centro" class="img-fluid mx-auto" style="max-height: 220px;">
                        <div class="mt-2 text-body-secondary small">Confirma que el pago llegó antes de registrar el cobro.</div>
                    @else
                        <div class="text-body-secondary small">Falta la imagen del QR. Guárdala en <code>public/img/</code> como <code>qr-pago.png</code> o <code>qr-pago.jpg</code>.</div>
                    @endif
                </div>

                {{-- Vuelto: solo para la pantalla, el campo no se envía ni se guarda --}}
                <div id="panel-efectivo" class="col-12 d-none">
                    <div class="row g-3 align-items-end">
                        <div class="col-6">
                            <label for="recibido" class="form-label">Recibido</label>
                            <div class="input-group">
                                <span class="input-group-text">Bs</span>
                                <input type="number" id="recibido" min="0" step="0.01" class="form-control" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-body-secondary">Cambio</div>
                            <div class="fs-5 fw-bold" id="r-cambio">—</div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <dl class="row mb-0 border-top pt-2">
                        <dt class="col-6">Subtotal</dt>
                        <dd class="col-6 text-end" id="r-subtotal">Bs 0.00</dd>
                        <dt class="col-6">Cubre el seguro</dt>
                        <dd class="col-6 text-end mb-2" id="r-cubre">Bs 0.00</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Fila principal, siempre visible --}}
        <div class="d-flex align-items-center gap-2 px-3 py-2">
            <button type="button" id="btn-detalle" class="btn btn-outline-secondary flex-shrink-0"
                    aria-expanded="false" aria-controls="detalle-cobro">
                <i class="bi bi-chevron-up" id="icono-detalle"></i>
                <span class="d-none d-sm-inline ms-1">Seguro y pago</span>
            </button>
            <div class="flex-grow-1 text-end text-sm-start ms-sm-2">
                <div class="text-body-secondary small" id="r-resumen">Efectivo · Sin seguro</div>
                <div class="fs-4 fw-bold lh-1" id="r-total">Bs 0.00</div>
            </div>
            <button type="submit" class="btn btn-primary flex-shrink-0">Registrar cobro</button>
        </div>
    </div>
</form>

<script>
    (function () {
        const form = document.getElementById('form-cobro');
        const convenio = document.getElementById('convenio');
        const metodo = document.getElementById('metodo');
        const panelQr = document.getElementById('panel-qr');
        const panelEfectivo = document.getElementById('panel-efectivo');
        const recibido = document.getElementById('recibido');
        const rCambio = document.getElementById('r-cambio');
        const buscador = document.getElementById('buscar-servicio');
        const sinResultados = document.getElementById('sin-resultados');
        const barra = document.getElementById('barra-cobro');
        const espacio = document.getElementById('barra-cobro-espacio');
        const detalle = document.getElementById('detalle-cobro');
        const btnDetalle = document.getElementById('btn-detalle');
        const iconoDetalle = document.getElementById('icono-detalle');
        const dinero = n => 'Bs ' + n.toFixed(2);

        // Pasa a minúsculas y quita tildes para comparar ("flúor" = "fluor")
        const limpiar = texto => texto.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();

        // La barra ocupa el mismo ancho y posición horizontal que el formulario
        // (no queda encima del menú lateral) y deja un espacio al final de la página.
        function ubicarBarra() {
            const caja = form.getBoundingClientRect();
            barra.style.left = caja.left + 'px';
            barra.style.width = caja.width + 'px';
            espacio.style.height = barra.offsetHeight + 'px';
        }

        // Abre o cierra los detalles del cobro (seguro, forma de pago, recibido)
        function alternarDetalle() {
            const abrir = detalle.classList.contains('d-none');
            detalle.classList.toggle('d-none', !abrir);
            btnDetalle.setAttribute('aria-expanded', abrir ? 'true' : 'false');
            iconoDetalle.classList.toggle('bi-chevron-up', !abrir);
            iconoDetalle.classList.toggle('bi-chevron-down', abrir);
            ubicarBarra();
        }

        function filtrar() {
            const termino = limpiar(buscador.value);
            let visibles = 0;

            form.querySelectorAll('.item-servicio').forEach(function (item) {
                const nombre = limpiar(item.querySelector('.nombre-servicio').textContent);
                const marcado = item.querySelector('.servicio').checked;
                // Los servicios ya marcados siempre quedan a la vista
                const mostrar = termino === '' || nombre.includes(termino) || marcado;
                item.classList.toggle('d-none', !mostrar);
                if (mostrar) visibles++;
            });

            sinResultados.classList.toggle('d-none', visibles > 0);
        }

        function calcular() {
            let subtotal = 0;

            form.querySelectorAll('.item-servicio').forEach(function (item) {
                const marca = item.querySelector('.servicio');
                // Resalta las filas marcadas
                item.classList.toggle('bg-primary-subtle', marca.checked);

                if (marca.checked) {
                    const cantidad = parseInt(item.querySelector('.cantidad').value, 10) || 1;
                    subtotal += parseFloat(marca.dataset.precio) * cantidad;
                }
            });

            const opcion = convenio.options[convenio.selectedIndex];
            const porcentaje = parseFloat(opcion.dataset.porcentaje) || 0;
            const cubre = Math.round(subtotal * porcentaje) / 100;
            const total = subtotal - cubre;

            document.getElementById('r-subtotal').textContent = dinero(subtotal);
            document.getElementById('r-cubre').textContent = dinero(cubre);
            document.getElementById('r-total').textContent = dinero(total);

            // Resumen corto bajo el total, para ver la elección sin abrir los detalles
            const nombreMetodo = metodo.options[metodo.selectedIndex].text;
            const nombreSeguro = convenio.value === '' ? 'Sin seguro' : opcion.text.replace(/\s*\(cubre.*$/, '');
            document.getElementById('r-resumen').textContent = nombreMetodo + ' · ' + nombreSeguro;

            panelQr.classList.toggle('d-none', !(metodo.value === 'qr' && total > 0));
            panelEfectivo.classList.toggle('d-none', !(metodo.value === 'efectivo' && total > 0));

            // Cambio para el cliente
            const dado = parseFloat(recibido.value);
            rCambio.classList.remove('text-danger');
            if (isNaN(dado)) {
                rCambio.textContent = '—';
            } else if (dado < total) {
                rCambio.textContent = 'Faltan ' + dinero(total - dado);
                rCambio.classList.add('text-danger');
            } else {
                rCambio.textContent = dinero(dado - total);
            }

            ubicarBarra();
        }

        // Tocar cualquier parte de la fila marca o desmarca el servicio.
        // Se ignoran los clics en el checkbox, la etiqueta y la cantidad, que ya funcionan solos.
        form.querySelectorAll('.item-servicio').forEach(function (item) {
            item.addEventListener('click', function (e) {
                if (e.target.closest('input, label')) return;
                const marca = item.querySelector('.servicio');
                marca.checked = !marca.checked;
                marca.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        btnDetalle.addEventListener('click', alternarDetalle);

        if (buscador) {
            buscador.addEventListener('input', filtrar);
        }

        // Enter en el buscador o en "Recibido" no debe enviar el cobro
        [buscador, recibido].forEach(function (campo) {
            if (campo) {
                campo.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') e.preventDefault();
                });
            }
        });

        form.addEventListener('input', calcular);
        form.addEventListener('change', calcular);
        window.addEventListener('resize', ubicarBarra);
        // Si el menú lateral se abre o se cierra y cambia el ancho del formulario, la barra lo sigue
        if (window.ResizeObserver) {
            new ResizeObserver(ubicarBarra).observe(form);
            new ResizeObserver(ubicarBarra).observe(barra);
        }

        calcular();
        ubicarBarra();
    })();
</script>
@endsection