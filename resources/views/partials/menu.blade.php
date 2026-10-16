@php
    $rol = auth()->user()->rol;
    $items = collect(config('menu'))->filter(
        fn ($i) => $rol === 'administrador' || $i['roles'] === null || in_array($rol, $i['roles'])
    );
@endphp

<nav class="ce-menu">
    @foreach($items as $i)
        @php
            $existe = Route::has($i['route']);
            $activo = $existe && request()->routeIs($i['route'], Str::before($i['route'], '.') . '.*');
        @endphp
        <a href="{{ $existe ? route($i['route']) : '#' }}"
           class="{{ $activo ? 'activo' : '' }} {{ $existe ? '' : 'pronto' }}">
            <i class="bi {{ $i['icon'] }}"></i> {{ $i['label'] }}
        </a>
    @endforeach
</nav>