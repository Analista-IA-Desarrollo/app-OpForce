/* Plataforma TI · Mesa de ayuda: ayudas de los formularios de casos (sin dependencias). */
(function () {
	'use strict';

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function ahoraLocal() { var d = new Date(); d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); return d.toISOString().slice(0, 16); }

	document.querySelectorAll('[data-pti-caso]').forEach(function (form) {
		// Caída desde / hasta: solo si el tipo es «Caída de servicio»
		var tipo = form.querySelector('[data-pti-tipo]'), caida = form.querySelector('[data-pti-caida]');
		function verCaida() {
			if (!caida) return;
			var tiene = Array.prototype.some.call(caida.querySelectorAll('input'), function (i) { return i.value; });
			caida.classList.toggle('pti-oculto', !(tipo && tipo.value === 'Caída de servicio') && !tiene);
		}
		if (tipo) tipo.addEventListener('change', verCaida);
		verCaida();

		// Admin: al pasar a Resuelto o Cerrado se propone la fecha de cierre con la hora actual
		var estado = form.querySelector('[data-pti-estado]'), cierre = form.querySelector('[data-pti-cierre]');
		if (estado && cierre) {
			estado.addEventListener('change', function () {
				if ((estado.value === 'Resuelto' || estado.value === 'Cerrado') && !cierre.value) cierre.value = ahoraLocal();
			});
		}
	});

	// Archivos: máximo 3 por envío y 4 MB cada uno
	document.querySelectorAll('[data-pti-archivos]').forEach(function (inp) {
		inp.addEventListener('change', function () {
			var msg = '';
			if (inp.files.length > 3) msg = 'Máximo 3 archivos por envío.';
			Array.prototype.forEach.call(inp.files, function (f) { if (!msg && f.size > 4 * 1024 * 1024) msg = 'El archivo ' + f.name + ' supera 4 MB.'; });
			inp.setCustomValidity(msg);
			if (msg) inp.reportValidity();
		});
	});

	// Diálogos (reabrir)
	document.querySelectorAll('[data-pti-abrir]').forEach(function (b) {
		b.addEventListener('click', function () {
			var d = document.getElementById(b.getAttribute('data-pti-abrir'));
			if (d && d.showModal) { d.showModal(); var t = d.querySelector('textarea'); if (t) t.focus(); }
		});
	});
	document.querySelectorAll('[data-pti-cerrar]').forEach(function (b) {
		b.addEventListener('click', function () { var d = b.closest('dialog'); if (d) d.close(); });
	});

	// Casos parecidos ya resueltos (solo el equipo)
	var par = document.querySelector('[data-pti-parecidos]');
	if (par) {
		var lista = par.querySelector('[data-pti-parecidos-lista]');
		fetch(par.getAttribute('data-pti-parecidos'), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
			.then(function (j) {
				var xs = (j && j.parecidos) || [];
				if (!xs.length) { lista.innerHTML = '<p class="pti-nota">No encontramos casos parecidos resueltos en los últimos 24 meses.</p>'; return; }
				lista.innerHTML = '<div class="pti-wrap" style="gap:10px">' + xs.map(function (x) {
					var url = x._id ? par.getAttribute('data-pti-parecidos').replace(/\/\d+\/parecidos$/, '/' + x._id) : null;
					return '<div class="pti-parecido"><div><b>' + (url ? '<a href="' + esc(url) + '">' + esc(x.ID) + '</a>' : esc(x.ID)) + '</b> · ' + esc(x.asunto) + '</div>' +
						'<small class="pti-nota">' + esc([x.empresa, 'resuelto ' + x.resuelto, x.tecnico, x.similitud + ' % parecido'].filter(Boolean).join(' · ')) + '</small>' +
						'<p>' + esc(x.solucion) + '</p></div>';
				}).join('') + '</div>';
			})
			.catch(function () { lista.innerHTML = '<p class="pti-nota">No se pudieron cargar los casos parecidos.</p>'; });
	}
})();
