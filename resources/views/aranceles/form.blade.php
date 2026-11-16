@extends('layouts.app')

@section('titulo', $arancel ? 'Editar servicio' : 'Nuevo servicio')

@section('contenido')
<h1 class="h3 mb-3">{{ $arancel ? 'Editar servicio' : 'Nuevo servicio' }}</h1>

<form method="POST"
      action="{{ $arancel ? route('aranceles.update', $arancel->id_arancel) : route('aranceles.store') }}"
      class="card card-body col-lg-6">
    @csrf
    @if ($arancel)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="nombre" class="form-label">Nombre del servicio</label>
        <input type="text" id="nombre" name="nombre" maxlength="150" required
               value="{{ old('nombre', $arancel->nombre ?? '') }}"
               class="form-control @error('nombre') is-invalid @enderror">
        @error('nombre')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="precio" class="form-label">Precio</label>
        <div class="input-group">
            <span class="input-group-text">Bs</span>
            <input type="number" id="precio" name="precio" min="0" step="0.01" required
                   value="{{ old('precio', $arancel->precio ?? '') }}"
                   class="form-control @error('precio') is-invalid @enderror">
            @error('precio')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text">Los cobros ya hechos conservan el precio que tenían.</div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('aranceles.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection