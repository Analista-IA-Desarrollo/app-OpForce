@php
	$options = $attributes->getAttributes();
	$required = array_key_exists('required', $options) || array_key_exists('req', $options) ? ' <span class="required" title="Requerido">*</span>' : '';
	$textHelp = isset($textHelp) ? ' <i class="fas fa-question-circle" aria-hidden="true" data-tooltip="tooltip" data-container="body" title="' . $textHelp . '"></i>' : '';
@endphp

<div class="input-{{ $type }} col-xs-{{ isset($column) ? $column : 12 }} {{ isset($hidden) ? 'hide' : '' }}">
	<div class="form-group{{ $errors->has($name) ? ' has-error' : '' }}">

		@if(isset($addon))
		<div class="input-group">
			@if(!isset($addon['pos']) || $addon['pos']=='left')
				<span class="input-group-addon addon-left">
					<i class="{{ $addon['icon'] ?? '' }}">{{ $addon['text'] ?? '' }}</i>
				</span>
			@endif
		@endif

		@include('components.forms.inputs.' . (in_array($type, ['datetime', 'time', 'month'], true) ? 'date' : $type), [
			'type' => $type,
			'name' => $name,
			'value' => $value ?? null,
			'options' => $options,
			'data' => $dataArray,
			'ajax' => $ajax,
			'multiple' => $multiple,
			'class' => $class,
			'allowNew' => $allowNew,
			'dependiente' => $dependiente,
		])

		@if(isset($addon))
			@if(isset($addon['pos']) && $addon['pos']=='right')
				<span class="input-group-addon addon-right">
					<i class="{{ $addon['icon'] ?? '' }}">{{ $addon['text'] ?? '' }}</i>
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