<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gráficos de atención</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        h1 { font-size: 14px; margin: 0 0 2px 0; }
        h2 { font-size: 10px; margin: 0 0 4px 0; }
        .centro { font-size: 9px; color: #555; margin: 0 0 8px 0; }
        .sub { font-size: 9px; margin: 0 0 10px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #bbb; padding: 4px 6px; }
        th { background: #e9ecef; text-align: left; font-weight: bold; }
        table.cifras th, table.cifras td { text-align: center; }
        table.cifras td { font-size: 13px; font-weight: bold; }
        td.hallazgo { width: 25%; vertical-align: top; }
        .etq { font-size: 7px; color: #666; }
        .val { font-size: 10px; font-weight: bold; }
        .det { font-size: 8px; color: #555; }
        .grafico { margin-bottom: 14px; page-break-inside: avoid; }
        .grafico img { width: 100%; border: 1px solid #ddd; }
        .der { text-align: right; }
        .pie { margin-top: 8px; font-size: 7px; color: #666; }
    </style>
</head>
<body>
    <div class="centro">Sistema de Consulta Externa · Centro de salud</div>
    <h1>Gráficos de atención</h1>
    <p class="sub">{{ $subtitulo }}</p>

    <table class="cifras">
        <thead>
            <tr>
                <th>Fichas emitidas</th>
                <th>Atenciones médicas</th>
                <th>No asistieron</th>
                <th>Canceladas</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ number_format($totales['fichas']) }}</td>
                <td>{{ number_format($totales['consultas']) }}</td>
                <td>{{ number_format($totales['no_asistio']) }}</td>
                <td>{{ number_format($totales['canceladas']) }}</td>
            </tr>
        </tbody>
    </table>

    <table>
        <tr>
            @foreach ([
                ['Enfermedad más frecuente', $resumen['diagnostico']],
                ['Mes con más atenciones', $resumen['mes']],
                ['Edad que más consulta', $resumen['edad']],
                ['Médico con más pacientes', $resumen['medico']],
            ] as [$etiqueta, $dato])
                <td class="hallazgo">
                    <div class="etq">{{ $etiqueta }}</div>
                    <div class="val">{{ $dato['texto'] ?? 'Sin datos' }}</div>
                    @if ($dato)
                        <div class="det">{{ $dato['detalle'] }}</div>
                    @endif
                </td>
            @endforeach
        </tr>
    </table>

    @forelse ($imagenes as $img)
        <div class="grafico">
            <h2>{{ $img['nombre'] }}</h2>
            <img src="{{ $img['src'] }}" alt="{{ $img['nombre'] }}">
        </div>
    @empty
        <p>No hay datos para graficar en este período.</p>
    @endforelse

    @if (count($destacados))
        <div class="grafico">
            <h2>Médico con más pacientes en cada especialidad</h2>
            <table>
                <thead>
                    <tr>
                        <th>Especialidad</th>
                        <th>Médico</th>
                        <th class="der">Pacientes</th>
                        <th class="der">Atenciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($destacados as $d)
                        <tr>
                            <td>{{ $d['especialidad'] }}</td>
                            <td>{{ $d['medico'] }}</td>
                            <td class="der">{{ number_format($d['pacientes']) }}</td>
                            <td class="der">{{ number_format($d['atenciones']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="pie">Emitido el {{ $emitido }} por {{ $usuario }}</div>
</body>
</html>