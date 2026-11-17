@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-6">
        <h1 class="h4 mb-1">{{ $titulo }}</h1>
        <p class="text-body-secondary">Paciente: {{ $paciente }}</p>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ $accion }}"
                      data-confirm="{{ $modo === 'referencia' ? '¿Registrar la referencia?' : '¿Registrar la contra-referencia?' }}">
                    @csrf

                    @if($modo === 'referencia')
                        <div class="mb-3">
                            <label for="centro_recibido" class="form-label">Centro de destino</label>
                            <input type="text" id="centro_recibido" name="centro_recibido"
                                   value="{{ old('centro_recibido') }}" maxlength="150"
                                   class="form-control @error('centro_recibido') is-invalid @enderror" required>
                            @error('centro_recibido') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="detalle" class="form-label">Resumen clínico y motivo del traslado</label>
                            <textarea id="detalle" name="detalle" rows="5" maxlength="3000"
                                      class="form-control @error('detalle') is-invalid @enderror" required>{{ old('detalle') }}</textarea>
                            @error('detalle') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @else
                        <div class="mb-3">
                            <label for="centro_envio" class="form-label">Centro que responde</label>
                            <input type="text" id="centro_envio" name="centro_envio"
                                   value="{{ $centro }}" maxlength="150"
                                   class="form-control @error('centro_envio') is-invalid @enderror" required>
                            @error('centro_envio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="detalle" class="form-label">Respuesta recibida y seguimiento indicado</label>
                            <textarea id="detalle" name="detalle" rows="5" maxlength="3000"
                                      class="form-control @error('detalle') is-invalid @enderror" required>{{ old('detalle') }}</textarea>
                            @error('detalle') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endif

                    <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end">
                        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Cancelar</a>
                        <button class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection