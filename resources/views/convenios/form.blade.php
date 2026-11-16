@extends('layouts.app')

@section('titulo', $convenio ? 'Editar seguro' : 'Nuevo seguro')

@section('contenido')
<h1 class="h3 mb-3">{{ $convenio ? 'Editar seguro' : 'Nuevo seguro' }}</h1>

<form method="POST"
      action="{{ $convenio ? route('convenios.update', $convenio->id_convenio) : route('convenios.store') }}"
      class="card card-body col-lg-6">
    @csrf
    @if ($convenio)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="nombre_ins_seg" class="form-label">Nombre del seguro</label>
        <input type="text" id="nombre_ins_seg" name="nombre_ins_seg" maxlength="150" required
               value="{{ old('nombre_ins_seg', $convenio->nombre_ins_seg ?? '') }}"
               class="form-control @error('nombre_ins_seg') is-invalid @enderror">
        @error('nombre_ins_seg')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="porcentaje" class="form-label">Porcentaje que cubre</label>
        <div class="input-group">
            <input type="number" id="porcentaje" name="porcentaje" min="1" max="100" required
                   value="{{ old('porcentaje', $convenio->porcentaje ?? '') }}"
                   class="form-control @error('porcentaje') is-invalid @enderror">
            <span class="input-group-text">%</span>
            @error('porcentaje')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text">El paciente paga el resto. Los cobros ya hechos no cambian si luego modificas este valor.</div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('convenios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection