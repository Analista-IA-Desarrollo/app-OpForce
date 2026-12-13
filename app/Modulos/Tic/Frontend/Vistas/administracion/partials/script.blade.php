{{-- Plataforma TI · JS común: abrir y cerrar diálogos, llenar formularios desde data-*, filas con enlace, confirmar. --}}
@once
@push('scripts')
<script>
(function () {
	function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	function llenar(f, datos) {
		Object.keys(datos || {}).forEach(function (k) {
			var el = f.elements[k];
			if (!el) return;
			var v = datos[k] == null ? '' : datos[k];
			if (el.type === 'checkbox') el.checked = !!v && v !== '0' && v !== 'NO';
			else el.value = v;
		});
	}
	document.addEventListener('click', function (e) {
		var abrir = e.target.closest('[data-pti-abrir]');
		if (abrir) {
			var dlg = document.getElementById(abrir.getAttribute('data-pti-abrir'));
			if (!dlg) return;
			var f = dlg.querySelector('form');
			if (f && abrir.hasAttribute('data-pti-reset')) f.reset();
			if (f && abrir.getAttribute('data-pti-datos')) { try { llenar(f, JSON.parse(abrir.getAttribute('data-pti-datos'))); } catch (x) {} }
			if (f && abrir.getAttribute('data-pti-accion')) f.action = abrir.getAttribute('data-pti-accion');
			var t = dlg.querySelector('[data-pti-titulo]');
			if (t && abrir.getAttribute('data-pti-titulo')) t.textContent = abrir.getAttribute('data-pti-titulo');
			dlg.showModal();
			e.preventDefault();
			return;
		}
		var cerrar = e.target.closest('[data-pti-cerrar]');
		if (cerrar) { cerrar.closest('dialog').close(); return; }
		var fila = e.target.closest('tr[data-href]');
		if (fila && !e.target.closest('a,button,input,select,form,label')) { window.location = fila.getAttribute('data-href'); }
	});
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (f.hasAttribute('data-pti-confirmar') && !window.confirm(f.getAttribute('data-pti-confirmar'))) { e.preventDefault(); return; }
		var b = f.querySelector('button[type=submit],button:not([type])');
		if (b && !f.hasAttribute('data-pti-sin-bloqueo')) { setTimeout(function () { b.disabled = true; }, 0); }
	});
	// Si el servidor devolvió errores de validación, reabrir el diálogo que los produjo.
	var reabrir = document.querySelector('[data-pti-reabrir]');
	if (reabrir) { var d = document.getElementById(reabrir.getAttribute('data-pti-reabrir')); if (d && d.showModal) d.showModal(); }
})();
</script>
@endpush
@endonce
