{{ html()->file($name, old($name, $value))->id($name)
	->class('form-control '. (isset($class) ? $class : '' ))
	->attributes((isset($options) ? $options : []))
}}
