@extends('layouts.app')

@section('titulo', 'Consulta registrada')

@section('contenido')
<div class="mb-3">
    <a href="{{ route('consulta.index', ['ver' => 'atendidos']) }}" class="text-decoration-none">&larr; Volver a atendidos</a>
</div>

@if (session('consulta_ok'))
    <div class="alert alert-success">{{ session('consulta_ok') }}</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <h1 class="h5 mb-1">{{ $c->nombre_completo }}</h1>
        <p class="text-body-secondary mb-0">
            CI {{ $c->ci_paciente }}
            @if ($c->edad !== null) · {{ $c->edad }} años @endif
            @if ($c->sexo === 'F') · Femenino @elseif ($c->sexo === 'M') · Masculino @endif
        </p>
        <p class="small text-body-secondary mb-0">
            {{ \Carbon\Carbon::parse($c->fecha)->format('d/m/Y') }} · Ficha N° {{ $c->numero }} · {{ $c->tipo }}
            · Atendió {{ $c->medico_nombre }} {{ $c->medico_paterno }}
        </p>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">

        <div class="mb-3">
            <div class="text-body-secondary small">Motivo de consulta</div>
            <div>{{ $c->motivo ?: '—' }}</div>
        </div>

        <div class="mb-3">
            <div class="text-body-secondary small"><span class="badge text-bg-primary me-1">S</span> Subjetivo</div>
            <div class="text-break">{!! nl2br(e($c->subjetivo)) !!}</div>
        </div>

        <div class="mb-3">
            <div class="text-body-secondary small"><span class="badge text-bg-primary me-1">O</span> Objetivo</div>
            <div class="text-break">{!! nl2br(e($c->objetivo)) !!}</div>
        </div>

        <div class="mb-3">
            <div class="text-body-secondary small"><span class="badge text-bg-primary me-1">A</span> Diagnóstico</div>
            <div>
                {{ $c->diagnostico }}
                <span class="text-body-secondary">· CIE-10 {{ $c->cie10 }}@if ($c->cie11) · CIE-11 {{ $c->cie11 }}@endif</span>
            </div>
        </div>

        <div>
            <div class="text-body-secondary small"><span class="badge text-bg-primary me-1">P</span> Plan</div>
            <div class="text-break">{!! nl2br(e($c->plan)) !!}</div>
        </div>

    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Receta</div>
    <div class="card-body">
        @forelse ($recetas as $r)
            <div class="text-break @if (!$loop->last) mb-3 @endif">{!! nl2br(e($r->detalles)) !!}</div>
        @empty
            <p class="text-body-secondary mb-0">No se indicó receta en esta consulta.</p>
        @endforelse
    </div>
</div>

@if (auth()->user()->rol === 'medico')
    <div class="d-grid d-sm-flex justify-content-sm-end">
        <a href="{{ route('traslados.create', request()->route('consulta')) }}" class="btn btn-outline-primary">
            Referir paciente
        </a>
    </div>
@endif
@endsection