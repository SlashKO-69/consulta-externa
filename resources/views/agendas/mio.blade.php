@extends('layouts.app')

@section('titulo', 'Mi horario')

@section('contenido')
@php
    $mesTxt = $inicio->copy()->locale('es')->translatedFormat('F Y');
@endphp

<h3 class="mb-3">Mi horario</h3>

<div class="d-flex flex-wrap align-items-end gap-2 mb-3">
    <a href="{{ route('horario.mio', ['mes' => $inicio->copy()->subMonth()->format('Y-m')]) }}"
       class="btn btn-outline-secondary" title="Mes anterior">
        <i class="bi bi-chevron-left"></i>
    </a>
    <form method="GET" class="d-flex align-items-end gap-2">
        <div>
            <label class="form-label small text-secondary mb-1">Mes</label>
            <input type="month" name="mes" value="{{ $inicio->format('Y-m') }}" class="form-control">
        </div>
        <button class="btn btn-outline-primary">Ver</button>
    </form>
    <a href="{{ route('horario.mio', ['mes' => $inicio->copy()->addMonth()->format('Y-m')]) }}"
       class="btn btn-outline-secondary" title="Mes siguiente">
        <i class="bi bi-chevron-right"></i>
    </a>
    <h5 class="mb-0 ms-2 text-capitalize">{{ $mesTxt }}</h5>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Horario</th>
                </tr>
            </thead>
            <tbody>
            @forelse($agendas as $a)
                <tr class="{{ $a->fecha->isToday() ? 'table-active' : '' }}">
                    <td class="text-capitalize">{{ $a->fecha->locale('es')->translatedFormat('l d/m/Y') }}</td>
                    <td>
                        {{ substr($a->hora_inicio, 0, 5) }} – {{ substr($a->hora_fin, 0, 5) }}
                        @if($a->cruza_medianoche)
                            <small class="text-secondary">(termina al día siguiente)</small>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-secondary py-4">No tienes horarios asignados en este mes.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection