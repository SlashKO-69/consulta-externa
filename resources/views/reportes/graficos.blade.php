@extends('layouts.app')

@section('titulo', 'Reportes · Gráficos')

@section('contenido')
@php
    $filtrosUrl = request()->only(['desde', 'hasta', 'especialidad', 'medico', 'paciente']);
    $t = $g['totales'];
    $r = $g['resumen'];
    $sinDatos = $t['fichas'] === 0 && $t['consultas'] === 0;

    $hallazgos = [
        ['Enfermedad más frecuente', $r['diagnostico'], 'bi-heart-pulse'],
        ['Mes con más atenciones', $r['mes'], 'bi-calendar-event'],
        ['Edad que más consulta', $r['edad'], 'bi-people'],
        ['Médico con más pacientes', $r['medico'], 'bi-person-badge'],
    ];
@endphp

<div class="mb-3">
    <h1 class="h3 mb-0">Reportes</h1>
    <p class="text-body-secondary mb-0">Cuadernos virtuales y estadísticas de atención</p>
</div>

{{-- Pestañas: los cuadernos y los gráficos --}}
<ul class="nav nav-pills mb-3">
    @foreach ($tipos as $clave => $nombre)
        <li class="nav-item">
            <a class="nav-link" href="{{ route('reportes.index', array_merge($filtrosUrl, ['tipo' => $clave])) }}">{{ $nombre }}</a>
        </li>
    @endforeach
    <li class="nav-item">
        <a class="nav-link active" href="{{ route('reportes.graficos', $filtrosUrl) }}">
            <i class="bi bi-pie-chart"></i> Gráficos
        </a>
    </li>
</ul>

{{-- Filtros --}}
<form method="GET" action="{{ route('reportes.graficos') }}" class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-start">
            <div class="col-6 col-md-3 col-xl-2">
                <label for="desde" class="form-label">Desde</label>
                <input type="date" id="desde" name="desde" class="form-control" value="{{ $f['desde'] }}">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label for="hasta" class="form-label">Hasta</label>
                <input type="date" id="hasta" name="hasta" class="form-control" value="{{ $f['hasta'] }}">
            </div>
            <div class="col-md-6 col-xl-3">
                <label for="paciente" class="form-label">Paciente</label>
                <input type="text" id="paciente" name="paciente" class="form-control"
                       placeholder="Carnet, código SIN-… o nombre" maxlength="80" value="{{ $f['paciente'] }}">
            </div>
            @if ($esAdmin)
                <div class="col-md-6 col-xl-3">
                    <label for="medico" class="form-label">Médico</label>
                    <input type="text" id="medico" name="medico" class="form-control"
                           placeholder="Carnet o nombre" maxlength="80" value="{{ $f['medico'] }}">
                </div>
            @endif
            <div class="col-md-6 col-xl-2">
                <label for="especialidad" class="form-label">Especialidad</label>
                <select id="especialidad" name="especialidad" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($especialidades as $esp)
                        <option value="{{ $esp }}" @selected($f['especialidad'] === $esp)>{{ $esp }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-funnel"></i> Aplicar
        </button>
        <a href="{{ route('reportes.graficos') }}" class="btn btn-outline-secondary">Limpiar</a>
    </div>
</form>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <div class="fw-semibold">Estadísticas de atención</div>
        <div class="small text-body-secondary">{{ $subtitulo }}</div>
    </div>
    <button type="button" id="btnPdf" class="btn btn-outline-secondary btn-sm" @disabled($sinDatos)>
        <i class="bi bi-file-earmark-pdf"></i> PDF con gráficos
    </button>
</div>

{{-- Formulario oculto: el script le agrega las imágenes de los gráficos y lo envía --}}
<form id="formPdf" method="POST" action="{{ route('reportes.graficos.pdf', $filtrosUrl) }}" class="d-none">
    @csrf
</form>

@if ($sinDatos)
    <div class="alert alert-info">No hay datos con estos filtros. Prueba con otro rango de fechas.</div>
@endif

{{-- Hallazgos --}}
<div class="row g-3 mb-3">
    @foreach ($hallazgos as [$etiqueta, $dato, $icono])
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-start gap-3">
                    <i class="bi {{ $icono }} fs-3 text-info"></i>
                    <div class="min-w-0">
                        <div class="small text-body-secondary">{{ $etiqueta }}</div>
                        <div class="fw-semibold">{{ $dato['texto'] ?? 'Sin datos' }}</div>
                        @if ($dato)
                            <div class="small text-body-secondary">{{ $dato['detalle'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Totales --}}
<div class="row g-3 mb-3">
    @foreach ([
        ['Fichas emitidas', $t['fichas'], 'bi-ticket-perforated'],
        ['Atenciones médicas', $t['consultas'], 'bi-clipboard2-pulse'],
        ['No asistieron', $t['no_asistio'], 'bi-person-x'],
        ['Canceladas', $t['canceladas'], 'bi-x-circle'],
    ] as [$etiqueta, $valor, $icono])
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="bi {{ $icono }} fs-3 text-body-secondary"></i>
                    <div>
                        <div class="small text-body-secondary">{{ $etiqueta }}</div>
                        <div class="fs-4 fw-semibold">{{ number_format($valor) }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Gráficos circulares --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Fichas por estado</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafEstado" title="Descargar imagen">
                    <i class="bi bi-download"></i>
                </button>
            </div>
            <div class="card-body"><div style="position: relative; height: 280px;"><canvas id="grafEstado"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Fichas por canal</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafCanal" title="Descargar imagen">
                    <i class="bi bi-download"></i>
                </button>
            </div>
            <div class="card-body"><div style="position: relative; height: 280px;"><canvas id="grafCanal"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Atenciones por especialidad</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafEspecialidad" title="Descargar imagen">
                    <i class="bi bi-download"></i>
                </button>
            </div>
            <div class="card-body"><div style="position: relative; height: 280px;"><canvas id="grafEspecialidad"></canvas></div></div>
        </div>
    </div>
</div>

{{-- Atenciones en el tiempo --}}
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Atenciones {{ $g['dia']['mensual'] ? 'por mes' : 'por día' }}</span>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafDia" title="Descargar imagen">
            <i class="bi bi-download"></i>
        </button>
    </div>
    <div class="card-body"><div style="position: relative; height: 280px;"><canvas id="grafDia"></canvas></div></div>
</div>

{{-- Enfermedades por edad --}}
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Enfermedades más frecuentes por grupo de edad</span>
            <div class="small text-body-secondary">Edad del paciente el día de la consulta</div>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafEdad" title="Descargar imagen">
            <i class="bi bi-download"></i>
        </button>
    </div>
    <div class="card-body"><div style="position: relative; height: 340px;"><canvas id="grafEdad"></canvas></div></div>
</div>

{{-- Enfermedades por época del año --}}
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Enfermedades por época del año</span>
            <div class="small text-body-secondary">Casos por mes de las 4 enfermedades más frecuentes. Para ver el año completo elige un rango de 12 meses.</div>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafEpoca" title="Descargar imagen">
            <i class="bi bi-download"></i>
        </button>
    </div>
    <div class="card-body"><div style="position: relative; height: 340px;"><canvas id="grafEpoca"></canvas></div></div>
</div>

{{-- Diagnósticos y médicos --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Diagnósticos más frecuentes (CIE-10)</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafDiagnostico" title="Descargar imagen">
                    <i class="bi bi-download"></i>
                </button>
            </div>
            <div class="card-body">
                <div style="position: relative; height: {{ max(240, count($g['diagnostico']['labels']) * 38 + 60) }}px;">
                    <canvas id="grafDiagnostico"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-semibold">Pacientes atendidos por médico</span>
                    <div class="small text-body-secondary">Pacientes distintos, con un color por especialidad</div>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-descargar="grafMedico" title="Descargar imagen">
                    <i class="bi bi-download"></i>
                </button>
            </div>
            <div class="card-body">
                <div style="position: relative; height: {{ max(240, count($g['medico']['labels']) * 30 + 90) }}px;">
                    <canvas id="grafMedico"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Médico destacado por especialidad --}}
<div class="card mb-3">
    <div class="card-header fw-semibold">Médico con más pacientes en cada especialidad</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Especialidad</th>
                    <th>Médico</th>
                    <th class="text-end">Pacientes</th>
                    <th class="text-end">Atenciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($g['destacados'] as $d)
                    <tr>
                        <td>{{ $d['especialidad'] }}</td>
                        <td>{{ $d['medico'] }}</td>
                        <td class="text-end">{{ number_format($d['pacientes']) }}</td>
                        <td class="text-end">{{ number_format($d['atenciones']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-body-secondary py-3">Sin datos en este período.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const D = @json($g);

    const DATOS = {
        grafEstado:       D.estado,
        grafCanal:        D.canal,
        grafEspecialidad: D.especialidad,
        grafDia:          D.dia,
        grafEdad:         D.edad,
        grafEpoca:        D.epoca,
        grafDiagnostico:  D.diagnostico,
        grafMedico:       D.medico
    };

    const COLORES = ['#3d8bfd', '#fd7e14', '#20c997', '#ffc107', '#d63384', '#6f42c1', '#dc3545', '#6c757d'];
    const GRIS = '#6c757d';

    // Tema de la pantalla (oscuro) y tema para exportar (claro, sobre fondo blanco)
    const css  = getComputedStyle(document.body);
    const card = document.querySelector('.card');
    const OSCURO = {
        texto:   css.getPropertyValue('--bs-secondary-color').trim() || '#adb5bd',
        rejilla: css.getPropertyValue('--bs-border-color').trim() || 'rgba(255,255,255,.15)',
        borde:   card ? getComputedStyle(card).backgroundColor : '#212529'
    };
    const CLARO = { texto: '#444444', rejilla: '#dddddd', borde: '#ffffff' };

    const fondoBlanco = {
        id: 'fondoBlanco',
        beforeDraw: function (c) {
            const x = c.ctx;
            x.save();
            x.globalCompositeOperation = 'destination-over';
            x.fillStyle = '#ffffff';
            x.fillRect(0, 0, c.width, c.height);
            x.restore();
        }
    };

    Chart.defaults.font.size = 12;

    function hayDatos(d) {
        if (d.series) {
            return d.series.some(function (s) {
                return s.data.some(function (v) { return v > 0; });
            });
        }
        return d.data.some(function (v) { return v > 0; });
    }

    function colorSerie(s, i) {
        return s.label === 'Otros' ? GRIS : COLORES[i % COLORES.length];
    }

    const leyenda = { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12 } };

    // ---- Configuraciones (una por tipo de gráfico) ----
    function circular(tipo, d, t) {
        return {
            type: tipo,
            data: {
                labels: d.labels,
                datasets: [{ data: d.data, backgroundColor: COLORES, borderColor: t.borde, borderWidth: 2 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: t.texto,
                cutout: tipo === 'doughnut' ? '60%' : 0,
                plugins: {
                    legend: leyenda,
                    tooltip: {
                        callbacks: {
                            label: function (c) {
                                const total = c.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                                return ' ' + c.label + ': ' + c.parsed + ' (' + Math.round(c.parsed * 100 / total) + '%)';
                            }
                        }
                    }
                }
            }
        };
    }

    function linea(d, t) {
        return {
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [{
                    label: 'Atenciones',
                    data: d.data,
                    borderColor: COLORES[0],
                    backgroundColor: 'rgba(61,139,253,0.15)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: COLORES[0],
                    pointBorderColor: t.borde,
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: t.texto,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 45, autoSkip: true } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: t.rejilla }, border: { display: false } }
                }
            }
        };
    }

    function barras(d, color, t) {
        return {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [{ label: 'Casos', data: d.data, backgroundColor: color, borderRadius: 4, maxBarThickness: 26 }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                color: t.texto,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: t.rejilla }, border: { display: false } },
                    y: { grid: { display: false } }
                }
            }
        };
    }

    // Enfermedades por edad: columnas apiladas
    function apiladas(d, t) {
        return {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: d.series.map(function (s, i) {
                    return { label: s.label, data: s.data, backgroundColor: colorSerie(s, i), maxBarThickness: 56 };
                })
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: t.texto,
                plugins: { legend: leyenda },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: t.rejilla }, border: { display: false } }
                }
            }
        };
    }

    // Enfermedades por época: una línea por enfermedad
    function lineasMulti(d, t) {
        return {
            type: 'line',
            data: {
                labels: d.labels,
                datasets: d.series.map(function (s, i) {
                    return {
                        label: s.label,
                        data: s.data,
                        borderColor: COLORES[i % COLORES.length],
                        backgroundColor: COLORES[i % COLORES.length],
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 3
                    };
                })
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: t.texto,
                plugins: { legend: leyenda },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: t.rejilla }, border: { display: false } }
                }
            }
        };
    }

    // Pacientes por médico: barras horizontales, un color por especialidad
    function medicos(d, t) {
        return {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: d.series.map(function (s, i) {
                    return { label: s.label, data: s.data, backgroundColor: COLORES[i % COLORES.length], borderRadius: 4, maxBarThickness: 22 };
                })
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                color: t.texto,
                plugins: {
                    legend: leyenda,
                    tooltip: {
                        callbacks: {
                            label: function (c) { return ' ' + c.dataset.label + ': ' + c.parsed.x + ' pacientes'; }
                        }
                    }
                },
                scales: {
                    x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: t.rejilla }, border: { display: false } },
                    y: { stacked: true, grid: { display: false } }
                }
            }
        };
    }

    const CONFIG = {
        grafEstado:       function (t) { return circular('doughnut', D.estado, t); },
        grafCanal:        function (t) { return circular('doughnut', D.canal, t); },
        grafEspecialidad: function (t) { return circular('pie', D.especialidad, t); },
        grafDia:          function (t) { return linea(D.dia, t); },
        grafEdad:         function (t) { return apiladas(D.edad, t); },
        grafEpoca:        function (t) { return lineasMulti(D.epoca, t); },
        grafDiagnostico:  function (t) { return barras(D.diagnostico, COLORES[0], t); },
        grafMedico:       function (t) { return medicos(D.medico, t); }
    };

    // ---- Dibujar en pantalla ----
    Object.keys(CONFIG).forEach(function (id) {
        const canvas = document.getElementById(id);

        if (!hayDatos(DATOS[id])) {
            canvas.parentElement.innerHTML =
                '<div class="d-flex h-100 align-items-center justify-content-center text-body-secondary small">Sin datos en este período</div>';
            return;
        }

        new Chart(canvas, CONFIG[id](OSCURO));
    });

    // ---- Imagen para descargar y para el PDF (fondo blanco, colores claros) ----
    function altoImagen(id, d) {
        if (id === 'grafMedico')      { return Math.max(260, d.labels.length * 30 + 110); }
        if (id === 'grafDiagnostico') { return Math.max(240, d.labels.length * 38 + 60); }
        if (id === 'grafEdad' || id === 'grafEpoca') { return 380; }
        return 320;
    }

    function imagen(id) {
        const d = DATOS[id];
        if (!hayDatos(d)) { return null; }

        const canvas  = document.createElement('canvas');
        canvas.width  = 640;
        canvas.height = altoImagen(id, d);

        const cfg = CONFIG[id](CLARO);
        cfg.options.responsive = false;
        cfg.options.animation = false;
        cfg.options.devicePixelRatio = 2;
        cfg.plugins = [fondoBlanco];

        const grafico = new Chart(canvas, cfg);
        const url = grafico.toBase64Image('image/png', 1);
        grafico.destroy();

        return url;
    }

    document.querySelectorAll('[data-descargar]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            const url = imagen(boton.dataset.descargar);
            if (!url) { return; }

            const enlace = document.createElement('a');
            enlace.href = url;
            enlace.download = boton.dataset.descargar + '.png';
            enlace.click();
        });
    });

    // ---- PDF: se envían las imágenes al servidor ----
    const btnPdf = document.getElementById('btnPdf');
    if (btnPdf) {
        btnPdf.addEventListener('click', function () {
            const form = document.getElementById('formPdf');
            form.querySelectorAll('input[name^="img"]').forEach(function (i) { i.remove(); });

            Object.keys(DATOS).forEach(function (id) {
                const url = imagen(id);
                if (!url) { return; }

                const campo = document.createElement('input');
                campo.type  = 'hidden';
                campo.name  = 'img[' + id + ']';
                campo.value = url;
                form.appendChild(campo);
            });

            form.submit();
        });
    }
})();
</script>
@endsection