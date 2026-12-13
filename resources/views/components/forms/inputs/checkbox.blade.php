{{-- Cuando el checkbox no se selecciona, envía el valor false al controller --}}
<input type="hidden" name="{{ $name }}" value="0">
{{ html()->checkbox($name)->id($name)
    ->class('form-control '. (isset($class) ? $class : '' ))
    ->isReadonly(!empty($readonly))
    ->attributes((isset($options) ? $options : []))
}}