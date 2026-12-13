{{-- Selector de equipo con autocompletar. Variables: $name (campo), $inicial (array|null), $medidor (bool: solo con horómetro/odómetro), $requerido --}}
<div class="mt-ac" data-mt-equipo data-url="{{ route('mtto.buscar') }}" @if (! empty($medidor)) data-medidor="1" @endif @if (! empty($inicial)) data-inicial="{{ json_encode($inicial) }}" @endif>
	<input type="hidden" name="{{ $name ?? 'ACFI_ID' }}" value="{{ $inicial['id'] ?? '' }}" @if (! empty($requerido)) required @endif>
	<input type="search" class="mt-in" placeholder="Código, nombre o placa del equipo…" aria-label="Equipo">
	<div class="mt-ac__list"></div>
</div>
