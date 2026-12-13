{{ html()->number($name, old($name, $value))->id($name)
    ->class('form-control '. (isset($class) ? $class : '' ))
    ->isReadonly(!empty($readonly))
    ->attributes((isset($options) ? $options : []))
}}
