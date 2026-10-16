<div class="{{ $col ?? 'col-md-6' }}">
    <label class="form-label">{{ $label }}</label>
    <input type="{{ $tipo ?? 'text' }}" name="{{ $name }}"
           value="{{ ($tipo ?? 'text') === 'password' ? '' : old($name, $valor ?? '') }}"
           class="form-control @error($name) is-invalid @enderror"
           @if(isset($min)) min="{{ $min }}" @endif
           @if(!empty($max)) max="{{ $max }}" @endif
           @if(!empty($requerido)) required @endif
           @if(!empty($soloLectura)) readonly @endif>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    @if(!empty($ayuda))
        <div class="form-text">{{ $ayuda }}</div>
    @endif
</div>