{{ html()->text($name, old($name, $value))->id($name)
	->class('form-control autocomplete '. (isset($class) ? $class : '' ))
	->isReadonly(!empty($readonly))
	->attributes((isset($options) ? $options : []))
}}