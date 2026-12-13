{{ html()->email($name, old($name, $value))->id($name)
    ->class('form-control '. (isset($class) ? $class : '' ))
    ->maxlength(320)
    ->isReadonly(!empty($readonly))
    ->attributes((isset($options) ? $options : []))
}}
