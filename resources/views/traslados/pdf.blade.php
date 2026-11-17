<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $esContra ? 'Contra-referencia' : 'Referencia' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h1 { font-size: 16px; text-align: center; margin: 0 0 2px; }
        .sub { text-align: center; margin-bottom: 14px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        td, th { border: 1px solid #999; padding: 5px 7px; vertical-align: top; text-align: left; }
        th { background: #e8eef2; width: 28%; }
        .titulo { background: #cfdde6; font-weight: bold; }
        .firma td { border: none; text-align: center; padding-top: 50px; }
        .linea { border-top: 1px solid #222; padding-top: 3px; }
    </style>
</head>
<body>
    <h1>{{ $esContra ? 'FORMULARIO DE CONTRA-REFERENCIA' : 'FORMULARIO DE REFERENCIA' }}</h1>
    <div class="sub">{{ $centro }} · N.º {{ str_pad($t->id_traslado, 5, '0', STR_PAD_LEFT) }}</div>

    <table>
        <tr><td colspan="2" class="titulo">Datos del traslado</td></tr>
        <tr><th>Fecha y hora</th><td>{{ \Carbon\Carbon::parse($t->fecha)->format('d/m/Y') }} {{ \Carbon\Carbon::parse($t->hora)->format('H:i') }}</td></tr>
        <tr><th>Centro que envía</th><td>{{ $t->centro_envio }}</td></tr>
        <tr><th>Centro que recibe</th><td>{{ $t->centro_recibido }}</td></tr>
    </table>

    <table>
        <tr><td colspan="2" class="titulo">Datos del paciente</td></tr>
        <tr><th>Nombre</th><td>{{ $t->p_nombre }} {{ $t->p_paterno }} {{ $t->p_materno }}</td></tr>
        <tr><th>Cédula / código</th><td>{{ $t->ci_paciente }}</td></tr>
        <tr><th>Edad / sexo</th><td>{{ $edad !== null ? $edad . ' años' : '—' }} / {{ $t->sexo ?: '—' }}</td></tr>
        <tr><th>Celular</th><td>{{ $t->celular ?: '—' }}</td></tr>
    </table>

    <table>
        <tr><td colspan="2" class="titulo">Resumen clínico</td></tr>
        <tr><th>Motivo de consulta</th><td>{{ $t->motivo ?: '—' }}</td></tr>
        @if($t->presion_arterial)
            <tr>
                <th>Signos vitales</th>
                <td>
                    PA {{ $t->presion_arterial }} · FC {{ $t->frecuencia_cardiaca }} ·
                    T° {{ $t->temperatura }} °C · Peso {{ $t->peso }} kg · Talla {{ $t->altura }} cm
                </td>
            </tr>
        @endif
        @if($t->subjetivo)<tr><th>Subjetivo</th><td>{!! nl2br(e($t->subjetivo)) !!}</td></tr>@endif
        @if($t->objetivo)<tr><th>Objetivo</th><td>{!! nl2br(e($t->objetivo)) !!}</td></tr>@endif
        @if($t->diagnostico)
            <tr><th>Diagnóstico</th><td>{{ $t->diagnostico }} · CIE-10: {{ $t->cie10 }}{{ $t->cie11 ? ' · CIE-11: ' . $t->cie11 : '' }}</td></tr>
        @endif
        @if($t->plan)<tr><th>Plan</th><td>{!! nl2br(e($t->plan)) !!}</td></tr>@endif
    </table>

    <table>
        <tr><td class="titulo">{{ $esContra ? 'Respuesta y seguimiento indicado' : 'Motivo y justificación del traslado' }}</td></tr>
        <tr><td>{!! nl2br(e($t->detalle)) !!}</td></tr>
    </table>

    <table class="firma">
        <tr>
            <td><div class="linea">Dr(a). {{ $t->m_nombre }} {{ $t->m_paterno }}<br>{{ $t->especialidad }}</div></td>
            <td><div class="linea">Sello del establecimiento</div></td>
        </tr>
    </table>
</body>
</html>