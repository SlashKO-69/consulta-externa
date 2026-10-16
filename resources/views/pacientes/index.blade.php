@extends('layouts.app')

@section('titulo', 'Pacientes')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Pacientes</h3>
    <a href="{{ route('pacientes.verificar') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Nuevo paciente
    </a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-8">
        <input type="search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Buscar por cédula, nombre o apellido">
    </div>
    <div class="col-md-4">
        <button class="btn btn-outline-primary">Buscar</button>
        <a href="{{ route('pacientes.index') }}" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Cédula / código</th>
                    <th>Nombre</th>
                    <th>Edad</th>
                    <th>Sexo</th>
                    <th>Celular</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($pacientes as $p)
                <tr>
                    <td>
                        {{ $p->ci }}
                        @if($p->sin_cedula)
                            <span class="badge text-bg-secondary ms-1">Sin cédula</span>
                        @endif
                    </td>
                    <td>{{ $p->paterno }} {{ $p->materno }}, {{ $p->nombre }}</td>
                    <td>{{ $p->edad_texto }}</td>
                    <td>{{ \App\Models\Paciente::SEXOS[$p->sexo] ?? '—' }}</td>
                    <td>{{ $p->celular ?: '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('fichas.create', ['ci' => $p->ci]) }}"
                           class="btn btn-sm btn-outline-success" title="Nueva ficha">
                            <i class="bi bi-ticket-detailed"></i>
                        </a>
                        <a href="{{ route('pacientes.edit', $p) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-secondary py-4">No se encontraron pacientes.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $pacientes->links() }}</div>
@endsection