{{-- Valor en pesos: los puntos de mil y el signo $ los pone resources/js/plataforma/numeros.js --}}
{{ html()->number($name, old($name, $value))->id($name)
	->class('form-control '. (isset($class) ? $class : '' ))
	->isReadonly(!empty($readonly))
	->attributes(['data-medida' => 'dinero', 'step' => '0.01'] + (isset($options) ? $options : []))
}}

@once
	@push('scripts')
		<script type='text/javascript'>
			// Compatibilidad: las vistas anteriores llamaban a esta función; ahora el formato es global.
			window.setCurrencyFormatInput = window.setCurrencyFormatInput || function () {};
		</script>
	@endpush
@endonce
