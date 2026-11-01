<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    {{-- El PDF es un documento aparte: DomPDF no puede cargar Bootstrap, por eso lleva su propio estilo mínimo --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #222; }
        h1 { font-size: 14px; margin: 0 0 2px 0; }
        .centro { font-size: 9px; color: #555; margin: 0 0 8px 0; }
        .sub { font-size: 9px; margin: 0 0 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #e9ecef; text-align: left; font-weight: bold; }
        th, td { border: 1px solid #bbb; padding: 3px 4px; vertical-align: top; }
        tr.total td { font-weight: bold; background: #f1f3f5; }
        .pie { margin-top: 8px; font-size: 7px; color: #666; }
    </style>
</head>
<body>
    <div class="centro">Sistema de Consulta Externa · Centro de salud</div>
    <h1>{{ $titulo }}</h1>
    <p class="sub">{{ $subtitulo }}</p>

    <table>
        <thead>
            <tr>
                @foreach ($columnas as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr class="{{ ($fila[0] ?? '') === 'TOTAL' ? 'total' : '' }}">
                    @foreach ($fila as $celda)
                        <td>{{ $celda }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columnas) }}">No hay registros en este período.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pie">
        {{ count($filas) }} {{ count($filas) === 1 ? 'registro' : 'registros' }}
        · Emitido el {{ $emitido }} por {{ $usuario }}
    </div>
</body>
</html>