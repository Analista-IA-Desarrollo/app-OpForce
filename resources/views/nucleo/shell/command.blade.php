{{-- Buscador rápido (Ctrl + K): encuentra cualquier opción del sistema por su nombre. --}}
<div class="sui-overlay sui-overlay--top" id="suiCommand" role="dialog" aria-modal="true" aria-label="Buscar opción" hidden>
	<div class="sui-overlay__panel sui-cmdk">
		<div class="sui-cmdk__input">
			<i class="fas fa-magnifying-glass"></i>
			<input type="text" placeholder="Escribe lo que buscas: viajes, compras, usuarios…" autocomplete="off" spellcheck="false" data-sui-cmd-input>
			<kbd>Esc</kbd>
		</div>
		<div class="sui-cmdk__list" data-sui-cmd-list role="listbox"></div>
		<div class="sui-cmdk__foot">
			<span><kbd>↑</kbd><kbd>↓</kbd> moverse</span>
			<span><kbd>Enter</kbd> abrir</span>
			<span><kbd>Esc</kbd> cerrar</span>
		</div>
	</div>
</div>
