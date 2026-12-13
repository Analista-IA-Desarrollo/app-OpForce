@include('nucleo.ui.lib.iconpicker')

<div class="input-group">
	{{ html()->text($name, old($name, $value))->id($name)
		->class('form-control icp'. (isset($class) ? $class : '' ))
		->isReadonly(!empty($readonly))
		->attributes((isset($options) ? $options : []))
	}}
	<span class="input-group-addon"></span>
</div>

