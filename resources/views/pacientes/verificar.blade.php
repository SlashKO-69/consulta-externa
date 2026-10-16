@extends('layouts.app')

@section('titulo', 'Nuevo paciente')

@section('contenido')
<h3 class="mb-1">Nuevo paciente</h3>
<p class="text-secondary">Primero verificamos que el paciente no esté ya registrado.</p>

<div class="row">
    <div class="col-md-8 col-lg-5">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('pacientes.comprobar') }}">
                    @csrf

                    <label class="form-label">Cédula de Identidad</label>
                    <input type="text" name="ci" id="ci" value="{{ old('ci') }}"
                           class="form-control @error('ci') is-invalid @enderror" autofocus>
                    @error('ci')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" name="sin_cedula" id="sin_cedula" value="1">
                        <label class="form-check-label" for="sin_cedula">
                            El paciente no tiene cédula (por ejemplo, un niño)
                        </label>
                        <div class="form-text">Se le asignará un código provisional.</div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button class="btn btn-primary"><i class="bi bi-search"></i> Continuar</button>
                        <a href="{{ route('pacientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('sin_cedula').addEventListener('change', function (e) {
        var ci = document.getElementById('ci');
        ci.disabled = e.target.checked;
        if (e.target.checked) { ci.value = ''; }
    });
</script>
@endsection