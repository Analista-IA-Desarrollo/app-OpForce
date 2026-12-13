@include('nucleo.ui.lib.select-color')

{{ html()->text($name, old($name, $value))->id($name)
	->class('form-control select-color '. (isset($class) ? $class : '' ))
	->isReadonly(!empty($readonly))
	->attributes((isset($options) ? $options : []))
}}