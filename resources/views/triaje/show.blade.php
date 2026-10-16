@extends('layouts.app')

@php
    $ficha = $triaje->ficha;
    $puedeCorregir = in_array(auth()->user()->rol, ['enfermero', 'administrador'])
        && $ficha->estado === 'en_espera'
        && $triaje->fecha->isToday();

    $signos = [
        ['Presión arterial',     $triaje->presion_arterial ?: '—',         'mmHg'],
        ['Frecuencia cardíaca',  $triaje->frecuencia_cardiaca ?? '—',      'lpm'],
        ['Temperatura',          $triaje->temperatura,                     '°C'],
        ['Peso',                 $triaje->peso,                            'kg'],
        ['Talla',                $triaje->altura,                          'cm'],
        ['IMC',                  $triaje->imc,                             'kg/m²'],
    ];
@endphp

@section('titulo', 'Detalle de triaje')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Detalle de triaje</h3>
    <div class="d-flex gap-2">
        @if($puedeCorregir)
            <a href="{{ route('triaje.edit', $triaje) }}" class="btn btn-outline-primary">
                <i class="bi bi-pencil"></i> Corregir
            </a>
        @endif
        <a href="{{ route('triaje.index') }}" class="btn btn-outline-secondary">Volver</a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between gap-3">
        <div>
            <div class="fw-semibold fs-5">
                {{ $ficha->paciente->paterno }} {{ $ficha->paciente->materno }}, {{ $ficha->paciente->nombre }}
            </div>
            <small class="text-secondary">
                {{ $ficha->paciente->ci }} · {{ $ficha->paciente->edad_texto }}
                · {{ \App\Models\Paciente::SEXOS[$ficha->paciente->sexo] ?? 'Sexo sin especificar' }}
            </small>
        </div>
        <div class="text-md-end">
            <div>
                Ficha N.º <strong>{{ $ficha->numero ?? '—' }}</strong>
                <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$ficha->estado] ?? 'secondary' }} ms-1">
                    {{ \App\Models\Ficha::ESTADOS[$ficha->estado] ?? $ficha->estado }}
                </span>
            </div>
            @if($ficha->agenda?->medico)
                <small class="text-secondary">
                    {{ $ficha->agenda->medico->paterno }}, {{ $ficha->agenda->medico->nombre }}
                    @if($ficha->agenda->medico->especialidad) · {{ $ficha->agenda->medico->especialidad }} @endif
                </small>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach($signos as [$etiqueta, $valor, $unidad])
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="small text-secondary">{{ $etiqueta }}</div>
                    <div class="fs-4 fw-semibold">{{ $valor }}</div>
                    <small class="text-secondary">{{ $unidad }}</small>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">Motivo de evaluación</div>
    <div class="card-body">
        <p class="mb-0">{{ $triaje->motivo_evaluacion }}</p>
    </div>
    <div class="card-footer text-secondary small">
        Registrado a las {{ substr($triaje->hora, 0, 5) }}
        por {{ $triaje->enfermero?->nombre }} {{ $triaje->enfermero?->paterno }}
    </div>
</div>
@endsection