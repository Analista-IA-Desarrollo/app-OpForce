@php
	$required = isset($options) && (in_array('required', $options) || in_array('req', $options)) ? ' <span class="required" title="Requerido">*</span>' : '';
	$textHelp = isset($textHelp) ? ' <i class="fas fa-question-circle" aria-hidden="true" data-tooltip="tooltip" data-container="body" title="' . $textHelp . '"></i>' : '';
@endphp

<div class="input-{{ $type }} col-xs-{{ isset($column) ? $column : 12 }} {{ isset($hidden) ? 'hide' : '' }}">
	<div class="form-group{{ $errors->has($name) ? ' has-error' : '' }}">

		@if(isset($addon))
		<div class="input-group">
			@if(!isset($addon['pos']) || $addon['pos']=='left')
				<span class="input-group-addon addon-left">
					<i class="{{ $addon['icon'] }}"></i>
				</span>
			@endif
		@endif

		{{-- Un solo juego de campos para las dos formas (nucleo.ui.forms.input y <x-forms.input>): components/forms/inputs --}}
		@include('components.forms.inputs.' . (in_array($type, ['datetime', 'time', 'month'], true) ? 'date' : $type), [
			'type' => $type,
			'name' => isset($name) ? $name : null,
			'value' => isset($value) ? $value : null,
			'options' => isset($options) ? (array) $options : [],
			'data' => isset($data) ? $data : null,
			'ajax' => isset($ajax) ? $ajax : null,
			'multiple' => isset($multiple) ? $multiple : null,
			'class' => isset($class) ? $class : null,
			'allowNew' => isset($allowNew) ? $allowNew : null,
			'dependiente' => isset($dependiente) ? $dependiente : null,
		])

		@if(isset($addon))
			@if(isset($addon['pos']) && $addon['pos']=='right')
				<span class="input-group-addon addon-right">
					<i class="{{ $addon['icon'] }}"></i>
				</span>
			@endif
		</div>
		@endif

		<label for="{{ $name }}" class="control-label">
		    {{ $label }}{!! $required !!}
		</label>

		<span class="info">{!! $textHelp !!}</span>

		@yield('input_label_' . $name)

		@include('nucleo.ui.forms.alerta', compact('name'))
	</div>
</div>