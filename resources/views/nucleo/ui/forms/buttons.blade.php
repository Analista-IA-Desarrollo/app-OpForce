@php
	$hrefBack = '#';
	if (!($isModalShow ?? false)) {
		$hrefBack = isset($url) ? url()->to($url) : (url()->previous() == url()->current() ? './' : url()->previous());
	}
@endphp

<div class="form-group">
	<div class="col-xs-12 text-right">

		@yield('nucleo.ui.forms.buttons.prepend')

		@if (isset($url) && $url != false)
			<a class="btn btn-warning" role="button" href="{{ $hrefBack }}" data-dismiss="modal" data-tooltip="tooltip"
				title="Regresar">
				<i class="fas fa-arrow-left" aria-hidden="true"></i>
			</a>
		@endif

		@if (isset($reset) and $reset == false)
		@else
			<button type="reset" class="btn btn-warning">
				<i class="fas fa-undo" aria-hidden="true"></i> Reset
			</button>

		@endif

		<button type="submit" 
		        class="btn btn-{{ isset($btnClass) ? $btnClass : 'primary' }} btn-save" 
		        name="submit" 
		        data-tooltip="{{ isset($text) ? $text : 'tooltip' }}" 
		        title="{{ !isset($text) ? '' : $text }}"
		>
		    <i class="fas fa-{{ isset($icon) ? $icon : 'save' }}" aria-hidden="true"></i> {{ isset($text) ? $text : 'Guardar' }}
		</button>

		@yield('nucleo.ui.forms.buttons.append')
	</div>
</div>
