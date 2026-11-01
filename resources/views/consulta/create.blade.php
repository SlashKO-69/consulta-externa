@extends('layouts.app')

@section('titulo', 'Atender paciente')

@section('contenido')
<div class="mb-3">
    <a href="{{ route('consulta.index') }}" class="text-decoration-none">&larr; Volver a la lista</a>
</div>

<div class="row g-3">

    {{-- ================= Columna izquierda: paciente, triaje, historial ================= --}}
    <div class="col-lg-4">

        <div class="card mb-3">
            <div class="card-body">
                <h1 class="h5 mb-1">{{ $f->nombre_completo }}</h1>
                <p class="text-body-secondary mb-0">
                    CI {{ $f->ci_paciente }}
                    @if ($f->edad !== null) · {{ $f->edad }} años @endif
                    @if ($f->sexo === 'F') · Femenino @elseif ($f->sexo === 'M') · Masculino @endif
                </p>
                <p class="small text-body-secondary mb-0">Ficha N° {{ $f->numero }}</p>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Triaje</div>
            <div class="card-body">
                @if ($f->peso === null)
                    <p class="text-body-secondary mb-0">Esta ficha no tiene triaje registrado.</p>
                @else
                    <dl class="row mb-0">
                        <dt class="col-6 fw-normal text-body-secondary">Presión arterial</dt>
                        <dd class="col-6 mb-1">{{ $f->presion_arterial }}</dd>

                        <dt class="col-6 fw-normal text-body-secondary">Temperatura</dt>
                        <dd class="col-6 mb-1">{{ $f->temperatura }} °C</dd>

                        <dt class="col-6 fw-normal text-body-secondary">Frec. cardíaca</dt>
                        <dd class="col-6 mb-1">{{ $f->frecuencia_cardiaca }} lpm</dd>

                        <dt class="col-6 fw-normal text-body-secondary">Peso</dt>
                        <dd class="col-6 mb-1">{{ $f->peso }} kg</dd>

                        <dt class="col-6 fw-normal text-body-secondary">Talla</dt>
                        <dd class="col-6 mb-1">{{ $f->altura }} cm</dd>

                        <dt class="col-6 fw-normal text-body-secondary">IMC</dt>
                        <dd class="col-6 mb-0">{{ $f->imc }}</dd>
                    </dl>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($historial->isEmpty())
                    <p class="text-body-secondary mb-0">Sin consultas anteriores en el sistema.</p>
                @else
                    <button class="btn btn-link p-0 text-decoration-none" type="button"
                            data-bs-toggle="collapse" data-bs-target="#historial" aria-expanded="false" aria-controls="historial">
                        Consultas anteriores ({{ $historial->count() }})
                    </button>
                    <div class="collapse mt-3" id="historial">
                        <ul class="list-group list-group-flush">
                            @foreach ($historial as $h)
                                <li class="list-group-item px-0">
                                    <div class="small text-body-secondary">{{ \Carbon\Carbon::parse($h->fecha)->format('d/m/Y') }}</div>
                                    <div>{{ $h->diagnostico }} <span class="text-body-secondary">({{ $h->cie10 }})</span></div>
                                    @if ($h->motivo)
                                        <div class="small text-body-secondary">{{ $h->motivo }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ================= Columna derecha: formulario SOAP ================= --}}
    <div class="col-lg-8">
        <form method="POST" action="{{ route('consulta.store', $f->id_ficha) }}" class="card"
              data-confirm="¿Guardar la consulta? Revisa que el diagnóstico sea el correcto: después no se podrá modificar.">
            @csrf

            <div class="card-header">Registro de la consulta</div>

            <div class="card-body">

                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label for="motivo" class="form-label">Motivo de consulta</label>
                        <input type="text" id="motivo" name="motivo"
                               class="form-control @error('motivo') is-invalid @enderror"
                               value="{{ old('motivo', $f->motivo_evaluacion) }}" maxlength="500" required>
                        @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="tipo" class="form-label">Tipo</label>
                        @php $tipoPorDefecto = $historial->isEmpty() ? 'Consulta nueva' : 'Control'; @endphp
                        <select id="tipo" name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                            @foreach (['Consulta nueva', 'Control'] as $t)
                                <option value="{{ $t }}" @selected(old('tipo', $tipoPorDefecto) === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                        @error('tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="subjetivo" class="form-label">
                        <span class="badge text-bg-primary me-1">S</span> Subjetivo
                        <span class="text-body-secondary">— lo que cuenta el paciente</span>
                    </label>
                    <textarea id="subjetivo" name="subjetivo" rows="3"
                              class="form-control @error('subjetivo') is-invalid @enderror" required>{{ old('subjetivo') }}</textarea>
                    @error('subjetivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="objetivo" class="form-label">
                        <span class="badge text-bg-primary me-1">O</span> Objetivo
                        <span class="text-body-secondary">— examen físico</span>
                    </label>
                    <textarea id="objetivo" name="objetivo" rows="3"
                              class="form-control @error('objetivo') is-invalid @enderror" required>{{ old('objetivo') }}</textarea>
                    @error('objetivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="id_diagnostico" class="form-label">
                        <span class="badge text-bg-primary me-1">A</span> Diagnóstico
                        <span class="text-body-secondary">— CIE-10 / CIE-11</span>
                    </label>
                    <select id="id_diagnostico" name="id_diagnostico"
                            class="form-select @error('id_diagnostico') is-invalid @enderror" required>
                        <option value="">Selecciona un diagnóstico…</option>
                        @foreach ($diagnosticos as $grupo => $items)
                            <optgroup label="{{ $grupo }}">
                                @foreach ($items as $d)
                                    <option value="{{ $d->id_diagnostico }}" @selected((string) old('id_diagnostico') === (string) $d->id_diagnostico)>{{ $d->nombre }} · CIE-10 {{ $d->cie10 }}{{ $d->cie11 ? ' · CIE-11 ' . $d->cie11 : '' }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('id_diagnostico') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Se sugiere según lo que escribas en S y O. Puedes cambiarlo: la decisión final es tuya.</div>
                    <div id="sugerencias" class="alert alert-info d-none mt-2 mb-0 py-2">
                        <div id="sugerencias-texto" class="small"></div>
                        <div id="sugerencias-botones" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="plan" class="form-label">
                        <span class="badge text-bg-primary me-1">P</span> Plan
                        <span class="text-body-secondary">— tratamiento e indicaciones</span>
                    </label>
                    <textarea id="plan" name="plan" rows="3"
                              class="form-control @error('plan') is-invalid @enderror" required>{{ old('plan') }}</textarea>
                    @error('plan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label for="receta" class="form-label">Receta <span class="text-body-secondary">(opcional)</span></label>
                    <textarea id="receta" name="receta" rows="3"
                              class="form-control @error('receta') is-invalid @enderror"
                              placeholder="Medicamento, dosis y duración">{{ old('receta') }}</textarea>
                    @error('receta') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('consulta.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar consulta</button>
            </div>
        </form>
    </div>

</div>
@php
    $catalogo = $diagnosticos->collapse()->map(fn ($d) => [
        'id'       => $d->id_diagnostico,
        'nombre'   => $d->nombre,
        'cie10'    => $d->cie10,
        'cie11'    => $d->cie11,
        'palabras' => $d->palabras_clave ?? '',
    ])->values();
@endphp

<script>
(function () {
    // Sugerencia de diagnóstico según lo escrito en S y O.
    // Coincidencia de frases del catálogo (columna palabras_clave); ignora lo negado ("sin fiebre").
    var NEGADORES = ['sin', 'no', 'ni', 'niega', 'ausencia', 'descarta'];

    function limpiar(t) {
        return String(t).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
    }

    var catalogo = @json($catalogo).map(function (d) {
        d.claves = (d.palabras || '').split(',').map(limpiar).filter(Boolean);
        return d;
    });

    var campos = ['subjetivo', 'objetivo'].map(function (id) { return document.getElementById(id); });
    var select = document.getElementById('id_diagnostico');
    var caja = document.getElementById('sugerencias');
    var texto = document.getElementById('sugerencias-texto');
    var botones = document.getElementById('sugerencias-botones');

    var manual = select.value !== '';   // si ya hay una elección (por ejemplo tras un error), no se toca
    var automatico = false;             // true mientras la selección la puso el sistema
    var temporizador = null;

    // ¿Aparece la frase completa y sin negación en los 2 términos anteriores?
    function aparece(t, frase) {
        var re = new RegExp('(^| )' + frase + '( |$)', 'g');
        var m;
        while ((m = re.exec(t)) !== null) {
            var antes = t.slice(0, m.index).trim().split(' ').slice(-2);
            var negada = antes.some(function (w) { return NEGADORES.indexOf(w) !== -1; });
            if (!negada) { return true; }
            re.lastIndex = m.index + 1;
        }
        return false;
    }

    function sugerir() {
        var textos = campos.map(function (c) { return limpiar(c.value || ''); }).filter(Boolean);
        if (!textos.length) { return []; }
        var res = [];
        catalogo.forEach(function (d) {
            var puntos = 0;
            d.claves.forEach(function (k) {
                if (textos.some(function (t) { return aparece(t, k); })) { puntos += k.split(' ').length; }
            });
            if (puntos > 0) { res.push({ d: d, puntos: puntos }); }
        });
        res.sort(function (a, b) { return b.puntos - a.puntos; });
        return res.slice(0, 3);
    }

    function codigos(d) {
        return 'CIE-10 ' + d.cie10 + (d.cie11 ? ' · CIE-11 ' + d.cie11 : '');
    }

    function pintar(sug) {
        botones.replaceChildren();
        if (!sug.length) { caja.classList.add('d-none'); return; }
        caja.classList.remove('d-none');

        var elegido = Number(select.value);
        var actual = sug.filter(function (s) { return s.d.id === elegido; })[0];
        texto.textContent = (automatico && actual)
            ? 'Seleccionado según lo que escribiste: ' + actual.d.nombre + ' (' + codigos(actual.d) + '). Revísalo antes de guardar.'
            : 'Posibles diagnósticos según lo que escribiste:';

        sug.forEach(function (s) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-sm ' + (s.d.id === elegido ? 'btn-primary' : 'btn-outline-primary');
            b.textContent = s.d.nombre + ' · ' + s.d.cie10 + (s.d.cie11 ? ' / ' + s.d.cie11 : '');
            b.addEventListener('click', function () {
                select.value = String(s.d.id);
                manual = true;
                automatico = false;
                pintar(sug);
            });
            botones.appendChild(b);
        });
    }

    function actualizar() {
        var sug = sugerir();
        if (!manual) {
            // Se elige sola solo si hay una opción claramente por delante de las demás
            var clara = sug.length > 0 && (sug.length === 1 || sug[0].puntos > sug[1].puntos);
            if (clara) {
                select.value = String(sug[0].d.id);
                automatico = true;
            } else if (automatico) {
                select.value = '';
                automatico = false;
            }
        }
        pintar(sug);
    }

    // Si el médico cambia el selector a mano, su elección manda
    select.addEventListener('change', function () {
        manual = select.value !== '';
        automatico = false;
        pintar(sugerir());
    });

    campos.forEach(function (c) {
        c.addEventListener('input', function () {
            clearTimeout(temporizador);
            temporizador = setTimeout(actualizar, 400);
        });
    });

    actualizar();
})();
</script>
@endsection