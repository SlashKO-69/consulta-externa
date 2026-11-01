@extends('layouts.app')

@section('titulo', 'Consulta médica')

@section('contenido')
<div class="mb-3">
    <h1 class="h3 mb-0">Consulta médica</h1>
    <p class="text-body-secondary mb-0">
        {{ $admin ? 'Pacientes de hoy de todos los médicos (solo lectura)' : 'Pacientes de hoy en tu agenda' }}
    </p>
</div>

@if (session('consulta_aviso'))
    <div class="alert alert-warning">{{ session('consulta_aviso') }}</div>
@endif

<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $vista === 'espera' ? 'active' : '' }}" href="{{ route('consulta.index') }}">
            En espera <span class="badge text-bg-secondary">{{ $totalEspera }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $vista === 'atendidos' ? 'active' : '' }}" href="{{ route('consulta.index', ['ver' => 'atendidos']) }}">
            Atendidos <span class="badge text-bg-secondary">{{ $totalAtendidos }}</span>
        </a>
    </li>
</ul>

<div class="card">
    <div class="table-responsive">
        @if ($vista === 'espera')
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ficha</th>
                        <th>Paciente</th>
                        <th>Motivo</th>
                        @if ($admin) <th>Médico</th> @endif
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($filas as $r)
                        <tr>
                            <td>{{ $r->numero }}</td>
                            <td>
                                {{ $r->nombre_completo }}
                                <div class="small text-body-secondary">
                                    CI {{ $r->ci }}@if ($r->edad !== null) · {{ $r->edad }} años @endif
                                </div>
                            </td>
                            <td>{{ $r->motivo_evaluacion ?? '—' }}</td>
                            @if ($admin)
                                <td>{{ $r->medico_nombre }} {{ $r->medico_paterno }}</td>
                            @endif
                            <td class="text-end">
                                @unless ($admin)
                                    <a href="{{ route('consulta.create', $r->id_ficha) }}" class="btn btn-primary btn-sm">Atender</a>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $admin ? 5 : 4 }}" class="text-center text-body-secondary py-4">
                                No hay pacientes en espera de consulta.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ficha</th>
                        <th>Paciente</th>
                        <th>Diagnóstico</th>
                        @if ($admin) <th>Médico</th> @endif
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($filas as $r)
                        <tr>
                            <td>{{ $r->numero }}</td>
                            <td>
                                {{ $r->nombre_completo }}
                                <div class="small text-body-secondary">CI {{ $r->ci }}</div>
                            </td>
                            <td>
                                {{ $r->diagnostico }}
                                <div class="small text-body-secondary">CIE-10 {{ $r->cie10 }}</div>
                            </td>
                            @if ($admin)
                                <td>{{ $r->medico_nombre }} {{ $r->medico_paterno }}</td>
                            @endif
                            <td class="text-end">
                                <a href="{{ route('consulta.show', $r->id_consulta) }}" class="btn btn-outline-secondary btn-sm">Ver</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $admin ? 5 : 4 }}" class="text-center text-body-secondary py-4">
                                {{ $admin ? 'Todavía no se atendió a ningún paciente hoy.' : 'Todavía no atendiste pacientes hoy.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection