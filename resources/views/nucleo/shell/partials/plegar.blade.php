{{-- Botón «Contraer / Expandir menú» de la cabecera del panel lateral (uno por panel; el JS actualiza todos). --}}
@php($t = ($compacto ?? false) ? 'Expandir menú' : 'Contraer menú')
<button type="button" class="px-panel__plegar" data-px-compacto aria-label="{{ $t }}" title="{{ $t }}">
	<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 5h16v14H4zM9 5v14M16 10l-2 2 2 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
</button>
