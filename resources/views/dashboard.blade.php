@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    @php
        $rol = auth()->user()->rol;
        $modulos = collect(config('menu'))
            ->where('route', '!=', 'dashboard')
            ->filter(fn ($i) => $rol === 'administrador' || $i['roles'] === null || in_array($rol, $i['roles']));
    @endphp

    <h3>Bienvenido, {{ auth()->user()->nombre }}</h3>
    <p class="text-secondary mb-4">Elige a dónde quieres ir.</p>

    <div class="row g-3">
        @foreach($modulos as $m)
            @php $existe = Route::has($m['route']); @endphp
            <div class="col-sm-6 col-xl-3">
                <a href="{{ $existe ? route($m['route']) : '#' }}"
                   class="ce-acceso {{ $existe ? '' : 'pronto' }}">
                    <div class="card h-100">
                        <div class="card-body text-center py-4">
                            <i class="bi {{ $m['icon'] }}"></i>
                            <div class="mt-2 fw-semibold">{{ $m['label'] }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection