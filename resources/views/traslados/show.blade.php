@extends('layouts.app')

@section('titulo', $esContra ? 'Contra-referencia' : 'Referencia')

@section('contenido')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9 col-xl-8">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h1 class="h4 mb-0">{{ $esContra ? 'Contra-referencia' : 'Referencia' }}</h1>
            <a href="{{ route('traslados.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>

        @if(session('ok'))
            <div class="alert alert-success">{{ session('ok') }}</div>
        @endif
        @if(session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Paciente</dt>
                    <dd class="col-sm-8">{{ $t->p_nombre }} {{ $t->p_paterno }} {{ $t->p_materno }}</dd>

                    <dt class="col-sm-4">Fecha</dt>
                    <dd class="col-sm-8">
                        {{ \Carbon\Carbon::parse($t->fecha)->format('d/m/Y') }}
                        {{ \Carbon\Carbon::parse($t->hora)->format('H:i') }}
                    </dd>

                    <dt class="col-sm-4">{{ $esContra ? 'Centro que responde' : 'Centro de destino' }}</dt>
                    <dd class="col-sm-8">{{ $esContra ? $t->centro_envio : $t->centro_recibido }}</dd>

                    @if($t->diagnostico)
                        <dt class="col-sm-4">Diagnóstico</dt>
                        <dd class="col-sm-8">{{ $t->diagnostico }} ({{ $t->cie10 }})</dd>
                    @endif

                    <dt class="col-sm-4">{{ $esContra ? 'Respuesta' : 'Resumen y motivo' }}</dt>
                    <dd class="col-sm-8 mb-0">{!! nl2br(e($t->detalle)) !!}</dd>
                </dl>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row gap-2 mb-4">
            <a href="{{ route('traslados.pdf', $t->id_traslado) }}" target="_blank" class="btn btn-primary">Ver PDF</a>
            @if($puedeContra)
                <a href="{{ route('traslados.contra', $t->id_traslado) }}" class="btn btn-outline-success">Registrar contra-referencia</a>
            @endif
        </div>

        @if($contras->isNotEmpty())
            <h2 class="h6">Contra-referencias recibidas</h2>
            <div class="list-group">
                @foreach($contras as $c)
                    <a href="{{ route('traslados.show', $c->id_traslado) }}" class="list-group-item list-group-item-action">
                        {{ \Carbon\Carbon::parse($c->fecha)->format('d/m/Y') }} · {{ $c->centro_envio }}
                    </a>
                @endforeach
            </div>
        @endif

    </div>
</div>
@endsection