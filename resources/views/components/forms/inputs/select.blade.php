@include('nucleo.ui.lib.select2')

{{ 
	(!empty($multiple)
		? html()->multiselect(
			$name,
			['' => ''] + (isset($data) ? $data : []),
			isset($value) ? $value : old($name)
		)
		: html()->select(
			$name,
			['' => ''] + (isset($data) ? $data : []),
			old($name, $value)
		)
	)
	->id($name)
	->class('form-control ' . (isset($ajax) ? 'selectpickerAjax' : 'selectpicker') . (isset($class) ? ' ' . $class : '') . (!empty($readonly) ? ' readonly' : ''))
	->isReadonly(!empty($readonly))
	->attributes([
		  'data-allow-clear' => 'true',
		  'data-placeholder' => isset($placeholder) ? $placeholder : 'Seleccione una opción',
	  ] + (isset($options) ? $options : [])
		+ (isset($ajax) && is_array($ajax)
			? (isset($ajax)
				? [
					'data-ajax--url' => isset($ajax['url'])
						? $ajax['url']
						: url('getArrModel') .
							'?model='.$ajax['model'] .
							'&column='.(is_array($ajax['column']) ? implode(',', $ajax['column']) : $ajax['column']) .
							(isset($ajax['key']) ? '&key=' . $ajax['key'] : '').
							(isset($ajax['where']) ? '&w=' . urlencode(json_encode($ajax['where'])) : '').
							(isset($ajax['order']) ? '&order=' . $ajax['order'] : ''),
				]
				: ['data-ajax--url' => $ajax['url']])
			: [])
		+ ((!empty($dependiente) || (isset($ajax) && is_array($ajax))) ? ['ajax' => true] : [])
		+ (!empty($dependiente) && isset($dependiente['url']) && !is_array($dependiente['selectPadre'] ?? null)
			? [
				'data-sanimax-dependiente-url' => url($dependiente['url']),
				'data-sanimax-dependiente-padre' => $dependiente['selectPadre'],
			]
			: [])
		+ (!empty($multiple) ? ['multiple' => true] : [])
		+ (!empty($allowNew) ? ['data-tags' => 'true', 'data-select-on-close' => 'true'] : [])
		+ (isset($modal) ? ['data-dropdown-parent' => $modal] : []))
}}

@if (is_array($value) or isset(${$name}))
	@push('scripts')
		<script type="text/javascript">
			$('#{{ $options['id'] ?? $name }}')
				.val(
					{{ (($value != null or $value != '') and is_array($value))
						? Js::from(array_map('intval', $value))
						: (isset(${$name})
							? '' . ${$name}
							: '') }}
				);
		</script>
	@endpush
@endif

@if (isset($tags) and is_array($tags))
	@push('scripts')
		<script type="text/javascript">
			const tags = {{ Js::from($tags) }};
			$('#{{$name}} option').each(function () {
				let opt = $(this);
				$.each( tags[opt.text()], function( tagName, tagValue ) {
					opt.attr('data-'+tagName, tagValue);
				})
			})
		</script>
	@endpush
@endif

@if (isset($dependiente))
	@include('nucleo.ui.lib.select2-dependiente')
	@push('scripts')
		<script type='text/javascript'>
			 window.runSelect2Ajax{{$name}}  = function(){
				if (($('#{{ $name }}').val() == '' || $('#{{ $name }}').val() == null) && {{count($data ?? [])}} === 0){
					$('#{{ $name }}').prop('disabled', true);
				}

				let idBusqueda = '{{ isset($dependiente['idBusqueda']) ? $dependiente['idBusqueda'] : $name }}';

				@if(isset($dependiente['url']))
					let url = '{!! URL::to($dependiente['url']) !!}';
				@else
					let url = '{{ route('app.getArrModel') }}?model={{$dependiente['model']}}&aliasKey='+idBusqueda+'&father={{$dependiente['selectPadre']}}&q=all';
				@endif

				fillDropDownAjax(
    				@json($dependiente['selectPadre']),
					$('#{{ $name }}'),
					url,
					idBusqueda,
					'{{ $dependiente['nombreBusqueda'] }}',
					'{{ $dependiente['msgModel'] ?? $label }}',
					'{{ $dependiente['optgroup'] ?? null}}'
				)
			}

			$(document).ready(function() {
				window.runSelect2Ajax{{$name}}();
			});
		</script>
	@endpush
@endif
