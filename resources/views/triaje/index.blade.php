@extends('layouts.app')

@section('titulo', 'Triaje')

@section('contenido')
<div class="mb-3">
    <h3 class="mb-0">{{ $esMedico ? 'Triaje de mis pacientes' : 'Triaje' }}</h3>
    <small class="text-secondary">{{ now()->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}</small>
</div>

@unless($esMedico)
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-hourglass-split"></i> Pacientes esperando triaje</span>
        <span class="badge text-bg-primary">{{ $pendientes->count() }}</span>
    </div>

    {{-- Celular: una tarjeta por paciente --}}
    <div class="list-group list-group-flush d-md-none">
        @forelse($pendientes as $f)
            <div class="list-group-item">
                <div class="fw-semibold">{{ $f->paciente->paterno }} {{ $f->paciente->materno }}, {{ $f->paciente->nombre }}</div>
                <div class="small text-body-secondary">
                    {{ $f->ci_paciente }} · {{ $f->paciente->edad_texto }}
                </div>
                <div class="small text-body-secondary">
                    Ficha N.º {{ $f->numero ?? '—' }} · {{ substr($f->hora, 0, 5) }}
                    @if($f->agenda?->medico)
                        · {{ $f->agenda->medico->paterno }}, {{ $f->agenda->medico->nombre }}@if($f->agenda->medico->especialidad) ({{ $f->agenda->medico->especialidad }})@endif
                    @endif
                </div>
                <a href="{{ route('triaje.create', ['ficha' => $f->id_ficha]) }}" class="btn btn-primary w-100 mt-2">
                    <i class="bi bi-heart-pulse"></i> Tomar signos
                </a>
            </div>
        @empty
            <div class="list-group-item text-center text-secondary py-4">No hay pacientes esperando triaje.</div>
        @endforelse
    </div>

    {{-- Pantalla ancha: tabla --}}
    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>N.º</th>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                    <th class="text-end">Acción</th>
                </tr>
            </thead>
            <tbody>
            @forelse($pendientes as $f)
                <tr>
                    <td class="fw-bold">{{ $f->numero ?? '—' }}</td>
                    <td>{{ substr($f->hora, 0, 5) }}</td>
                    <td>
                        {{ $f->paciente->paterno }} {{ $f->paciente->materno }}, {{ $f->paciente->nombre }}
                        <br><small class="text-secondary">{{ $f->ci_paciente }} · {{ $f->paciente->edad_texto }}</small>
                    </td>
                    <td>
                        @if($f->agenda?->medico)
                            {{ $f->agenda->medico->paterno }}, {{ $f->agenda->medico->nombre }}
                            <br><small class="text-secondary">
                                {{ $f->agenda->medico->ci }}@if($f->agenda->medico->especialidad) · {{ $f->agenda->medico->especialidad }}@endif
                            </small>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('triaje.create', ['ficha' => $f->id_ficha]) }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-heart-pulse"></i> Tomar signos
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">
                        No hay pacientes esperando triaje.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endunless

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-check2-circle"></i> Triajes realizados hoy</span>
        <span class="badge text-bg-secondary">{{ $realizados->count() }}</span>
    </div>

    {{-- Celular: una tarjeta por triaje --}}
    <div class="list-group list-group-flush d-md-none">
        @forelse($realizados as $t)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $t->ficha->paciente->paterno }} {{ $t->ficha->paciente->materno }}, {{ $t->ficha->paciente->nombre }}</div>
                        <div class="small text-body-secondary">{{ $t->ficha->ci_paciente }} · {{ substr($t->hora, 0, 5) }}</div>
                    </div>
                    <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$t->ficha->estado] ?? 'secondary' }} flex-shrink-0">
                        {{ \App\Models\Ficha::ESTADOS[$t->ficha->estado] ?? $t->ficha->estado }}
                    </span>
                </div>
                <div class="small mt-1">
                    PA {{ $t->presion_arterial ?: '—' }} ·
                    FC {{ $t->frecuencia_cardiaca ?? '—' }} ·
                    T° {{ $t->temperatura }} °C<br>
                    {{ $t->peso }} kg · {{ $t->altura }} cm · IMC {{ $t->imc }}
                </div>
                @if($t->enfermero)
                    <div class="small text-body-secondary">Registró: {{ $t->enfermero->nombre }} {{ $t->enfermero->paterno }}</div>
                @endif
                <div class="d-flex gap-2 mt-2">
                    <a href="{{ route('triaje.show', $t) }}" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bi bi-eye"></i> Ver detalle
                    </a>
                    @if(!$esMedico && $t->ficha->estado === 'en_espera')
                        <a href="{{ route('triaje.edit', $t) }}" class="btn btn-sm btn-outline-primary flex-fill">
                            <i class="bi bi-pencil"></i> Corregir
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-center text-secondary py-4">
                {{ $esMedico ? 'Todavía no hay triajes de tus pacientes hoy.' : 'Todavía no hay triajes registrados hoy.' }}
            </div>
        @endforelse
    </div>

    {{-- Pantalla ancha: tabla --}}
    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Signos vitales</th>
                    <th>Registró</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($realizados as $t)
                <tr>
                    <td>{{ substr($t->hora, 0, 5) }}</td>
                    <td>
                        {{ $t->ficha->paciente->paterno }} {{ $t->ficha->paciente->materno }}, {{ $t->ficha->paciente->nombre }}
                        <br><small class="text-secondary">{{ $t->ficha->ci_paciente }}</small>
                    </td>
                    <td>
                        <small>
                            PA {{ $t->presion_arterial ?: '—' }} ·
                            FC {{ $t->frecuencia_cardiaca ?? '—' }} ·
                            T° {{ $t->temperatura }} °C<br>
                            {{ $t->peso }} kg · {{ $t->altura }} cm · IMC {{ $t->imc }}
                        </small>
                    </td>
                    <td>
                        {{ $t->enfermero?->nombre }} {{ $t->enfermero?->paterno }}
                        @if($t->enfermero)
                            <br><small class="text-secondary">{{ $t->enfermero->ci }}</small>
                        @endif
                    </td>
                    <td>
                        <span class="badge text-bg-{{ \App\Models\Ficha::COLORES[$t->ficha->estado] ?? 'secondary' }}">
                            {{ \App\Models\Ficha::ESTADOS[$t->ficha->estado] ?? $t->ficha->estado }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('triaje.show', $t) }}" class="btn btn-sm btn-outline-secondary" title="Ver detalle">
                            <i class="bi bi-eye"></i>
                        </a>
                        @if(!$esMedico && $t->ficha->estado === 'en_espera')
                            <a href="{{ route('triaje.edit', $t) }}" class="btn btn-sm btn-outline-primary" title="Corregir">
                                <i class="bi bi-pencil"></i>
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-secondary py-4">
                        {{ $esMedico ? 'Todavía no hay triajes de tus pacientes hoy.' : 'Todavía no hay triajes registrados hoy.' }}
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection