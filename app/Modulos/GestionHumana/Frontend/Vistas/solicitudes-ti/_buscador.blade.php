{{-- Buscador de personas (TERCEROS) por nombre o cédula para los formularios de ingreso y retiro. --}}
@once
<script>
window.ghsPersonas = {
	url: @json(route('gesthum.solicitudes-ti.personas')),
	porCedula: function (cedula) {
		return fetch(this.url + '?cedula=' + encodeURIComponent(cedula), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.json() : { persona: null }; }).then(function (j) { return j.persona; }).catch(function () { return null; });
	},
	/** input de texto + caja de resultados; onElegir(persona) al escoger. */
	buscador: function (input, caja, onElegir) {
		var t = null, ultima = '', pedido = null, cache = {};
		var cerrar = function () { if (pedido) { pedido.abort(); pedido = null; } caja.innerHTML = ''; caja.classList.add('ghs-oculto'); };
		var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
		input.addEventListener('input', function () {
			clearTimeout(t);
			var q = input.value.trim();
			if (q.length < 3) { cerrar(); return; }
			caja.innerHTML = '<div class="ghs-buscando" role="status"><i class="fas fa-spinner fa-spin"></i> Buscando…</div>';
			caja.classList.remove('ghs-oculto');
			t = setTimeout(function () {
				ultima = q;
				if (pedido) { pedido.abort(); } // la búsqueda anterior ya no sirve
				pedido = window.AbortController ? new AbortController() : null;
				var traer = cache[q.toUpperCase()] ? Promise.resolve(cache[q.toUpperCase()])
					: fetch(ghsPersonas.url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', signal: pedido ? pedido.signal : undefined })
						.then(function (r) { return r.ok ? r.json() : { personas: [] }; })
						.then(function (j) { cache[q.toUpperCase()] = j; return j; });
				traer
					.then(function (j) {
						if (q !== ultima) { return; }
						pedido = null;
						var ps = j.personas || [];
						caja.innerHTML = ps.length ? '' : '<button type="button" disabled>No encontré a nadie con «' + esc(q) + '».</button>';
						ps.forEach(function (p) {
							var b = document.createElement('button');
							b.type = 'button';
							b.innerHTML = '<b>' + esc(p.nombre) + '</b>' + (p.activo ? '' : ' <span class="ghs-chip" style="--c:#566577">inactivo</span>')
								+ '<small>C.C. ' + esc(p.cedula) + (p.cargo ? ' · ' + esc(p.cargo) : '') + (p.correo ? ' · ' + esc(p.correo) : '') + '</small>';
							b.addEventListener('click', function () { cerrar(); onElegir(p); });
							caja.appendChild(b);
						});
						caja.classList.remove('ghs-oculto');
					}).catch(function (e) { if (!e || e.name !== 'AbortError') { cerrar(); } });
			}, 200);
		});
		input.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrar(); } });
		document.addEventListener('click', function (e) { if (!caja.contains(e.target) && e.target !== input) { cerrar(); } });
	}
};
</script>
@endonce
