@php
	$format   = Arr::pull($options, 'format');
	$viewMode = Arr::pull($options, 'view-mode');
	$linkDate = Arr::pull($options, 'linkDate');
@endphp

<div class="input-group dttmpicker" data-type="{{ $type }}" id="dttmpicker_{{ $name }}"
	@if (isset($options) && in_array('req', $options)) req @endif
	@if (isset($format)) data-format="{{ $format }}" @endif
	@if (isset($viewMode)) data-view-mode="{{ $viewMode }}" @endif
	@if (isset($step)) data-stepping="{{ $step }}" @endif
	@if (isset($minDate)) data-min-date="{{ $minDate }}" @endif
	@if (isset($maxDate)) data-max-date="{{ $maxDate }}" @endif
	data-showClose="true"
>
	{{ html()->text($name, old($name, $value))->id($name)
		->class('form-control autocomplete '. (isset($class) ? $class : '' ))
		->isReadonly(!empty($readonly))
		->attributes((isset($options) ? $options : []))
	}}
	<span class="input-group-addon"><i class="fas fa-calendar"></i></span>
</div>

@once
	@push('scripts')
		<script type="text/javascript">
			// date Momento
			window.setLimitDate = function (linkDate, dtpicker, dom, name){
				let method = linkDate.min ? 'minDate' : 'maxDate';
				let dateEmpty = dtpicker.date === undefined;

				let domDTPicker = $(dom).data('DateTimePicker');
				if(domDTPicker){
					let valDate = domDTPicker.date();

					let fechaLimite = dateEmpty ? valDate : dtpicker.date;
					if (linkDate.addDays && fechaLimite){
						fechaLimite.add(linkDate.addDays, 'days');
					}

					// Si el input no tiene valor asignado, cuando se actualice el valor de fechaLimite, se asignará un valor que cumpla con el criterio, por lo cual es necesario volver a limpiar.
					const dtLink = $('#dttmpicker_'+name).data('DateTimePicker');
					let currentDate = dtLink.date();
					dtLink[method](fechaLimite);
					if(currentDate===null){
						dtLink.date(null);
					}
				}
			}
		</script>
	@endpush
@endonce

@pushIf(isset($linkDate), 'scripts')
	<script type="text/javascript">
		$(function() {
			var linkDate = {{ Js::from($linkDate) }};
			let nameLinkInput = linkDate.min ?? linkDate.max;
			let idInput = '#dttmpicker_'+nameLinkInput;

			$(document).on('dp.change', idInput, function(e) {
				window.setLimitDate(linkDate, e, this, '{{ $name }}');
			});
		});
	</script>
@endPushIf

@include('nucleo.ui.lib.datetimepicker')
