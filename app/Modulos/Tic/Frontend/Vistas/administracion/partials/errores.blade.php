{{-- Errores de validación (y reabre el diálogo del formulario que los produjo: campo oculto _dlg). --}}
@if ($errors->any())
	<div class="cp-banner cp-banner--closed" @if(old('_dlg')) data-pti-reabrir="{{ old('_dlg') }}" @endif>
		<i class="fas fa-triangle-exclamation"></i>
		<div><strong>Revisa lo siguiente</strong>@foreach ($errors->all() as $e)<span>{{ $e }}</span>@endforeach</div>
	</div>
@endif
