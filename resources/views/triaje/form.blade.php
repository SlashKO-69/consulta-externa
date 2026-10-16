@extends('layouts.app')

@php
    $editar = $triaje->exists;

    $numericos = [
        ['name' => 'peso',                'label' => 'Peso',                'unidad' => 'kg',   'step' => '0.01', 'min' => '0.3', 'max' => '400', 'requerido' => true],
        ['name' => 'altura',              'label' => 'Talla',               'unidad' => 'cm',   'step' => '0.1',  'min' => '30',  'max' => '250', 'requerido' => true],
        ['name' => 'temperatura',         'label' => 'Temperatura',         'unidad' => '°C',   'step' => '0.1',  'min' => '30',  'max' => '45',  'requerido' => true],
        ['name' => 'frecuencia_cardiaca', 'label' => 'Frecuencia cardíaca', 'unidad' => 'lpm',  'step' => '1',    'min' => '20',  'max' => '250', 'requerido' => false],
    ];
@endphp

@section('titulo', $editar ? 'Corregir triaje' : 'Tomar signos vitales')

@section('contenido')
<h3 class="mb-3">{{ $editar ? 'Corregir triaje' : 'Tomar signos vitales' }}</h3>

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between gap-3">
        <div>
            <div class="fw-semibold fs-5">
                {{ $ficha->paciente->paterno }} {{ $ficha->paciente->materno }}, {{ $ficha->paciente->nombre }}
            </div>
            <small class="text-secondary">
                {{ $ficha->paciente->ci }} · {{ $ficha->paciente->edad_texto }}
                · {{ \App\Models\Paciente::SEXOS[$ficha->paciente->sexo] ?? 'Sexo sin especificar' }}
            </small>
        </div>
        <div class="text-md-end">
            <div>Ficha N.º <strong>{{ $ficha->numero ?? '—' }}</strong> · {{ substr($ficha->hora, 0, 5) }}</div>
            @if($ficha->agenda?->medico)
                <small class="text-secondary">
                    {{ $ficha->agenda->medico->paterno }}, {{ $ficha->agenda->medico->nombre }}
                    @if($ficha->agenda->medico->especialidad) · {{ $ficha->agenda->medico->especialidad }} @endif
                </small>
            @endif
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $editar ? route('triaje.update', $triaje) : route('triaje.store') }}">
            @csrf
            @if($editar) @method('PUT') @else <input type="hidden" name="id_ficha" value="{{ $ficha->id_ficha }}"> @endif

            @error('id_ficha')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            <div class="row g-3">
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label" for="presion_arterial">Presión arterial</label>
                    <div class="input-group has-validation">
                        <input type="text" id="presion_arterial" name="presion_arterial" placeholder="120/80"
                               inputmode="numeric" maxlength="7"
                               value="{{ old('presion_arterial', $triaje->presion_arterial) }}"
                               class="form-control @error('presion_arterial') is-invalid @enderror">
                        <span class="input-group-text">mmHg</span>
                        @error('presion_arterial')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                @foreach($numericos as $c)
                    <div class="col-6 col-md-4 col-lg-3">
                        <label class="form-label" for="{{ $c['name'] }}">{{ $c['label'] }}</label>
                        <div class="input-group has-validation">
                            <input type="number" id="{{ $c['name'] }}" name="{{ $c['name'] }}"
                                   step="{{ $c['step'] }}" min="{{ $c['min'] }}" max="{{ $c['max'] }}"
                                   value="{{ old($c['name'], $triaje->{$c['name']}) }}"
                                   class="form-control @error($c['name']) is-invalid @enderror"
                                   @if($c['requerido']) required @endif>
                            <span class="input-group-text">{{ $c['unidad'] }}</span>
                            @error($c['name'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endforeach

                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label" for="imc">IMC (calculado)</label>
                    <div class="input-group">
                        <input type="text" id="imc" class="form-control" readonly tabindex="-1">
                        <span class="input-group-text">kg/m²</span>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label" for="motivo_evaluacion">Motivo de evaluación</label>
                    <textarea id="motivo_evaluacion" name="motivo_evaluacion" rows="3" required
                              class="form-control @error('motivo_evaluacion') is-invalid @enderror"
                              placeholder="¿Por qué viene el paciente a consulta?">{{ old('motivo_evaluacion', $triaje->motivo_evaluacion) }}</textarea>
                    @error('motivo_evaluacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i>
                    {{ $editar ? 'Guardar cambios' : 'Guardar y pasar a consulta' }}
                </button>
                <a href="{{ route('triaje.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var peso = document.getElementById('peso');
        var altura = document.getElementById('altura');
        var imc = document.getElementById('imc');

        function calcular() {
            var p = parseFloat(peso.value);
            var a = parseFloat(altura.value) / 100;
            imc.value = (p > 0 && a > 0) ? (p / (a * a)).toFixed(2) : '';
        }

        peso.addEventListener('input', calcular);
        altura.addEventListener('input', calcular);
        calcular();
    })();
</script>
@endsection