/*
 * INDEGA nativo · QR de familias (port de mod-qr.tsx y qr/qr-glyph.tsx). Cada familia tiene un QR
 * fijo y permanente que codifica solo su identificador (TRZ://zona/<código>): el pedido, el armador
 * y el recorrido cambian cada día sin reimprimir nada. El QR se dibuja como SVG con la librería
 * `qrcode` (public/assets/scripts/qrcode).
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, I = IDG.I;

	/** QR real y escaneable, en SVG (zona de silencio de 2 módulos). */
	function qr(texto, size) {
		var q = window.QRCode.create(texto, { errorCorrectionLevel: 'M' }), n = q.modules.size, d = q.modules.data, quiet = 2, cell = size / (n + quiet * 2), r = [];
		for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) if (d[y * n + x]) r.push('<rect x="' + ((x + quiet) * cell).toFixed(2) + '" y="' + ((y + quiet) * cell).toFixed(2) + '" width="' + (cell + 0.4).toFixed(2) + '" height="' + (cell + 0.4).toFixed(2) + '"/>');
		return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 ' + size + ' ' + size + '" style="background:#fff;border-radius:8px"><g fill="#111">' + r.join('') + '</g></svg>';
	}
	IDG.qr = qr;

	function pintar(e) {
		var fams = (e.familias || []).slice().sort(function (a, b) { return a.code.localeCompare(b.code, 'es', { numeric: true }); });
		var tarjeta = function (clase, size) {
			return function (z) { var t = 'TRZ://zona/' + z.code; return '<div class="' + clase + '">' + qr(t, size) + '<div class="code mono">' + esc(z.code) + '</div><div class="pl mono">' + esc(t) + '</div></div>'; };
		};
		P.vista.innerHTML = '<div style="display:grid;gap:16px">' +
			P.caja('Configuración de QR', '<div class="alert warn" style="margin:16px"><div class="at" style="color:var(--accent)">' + I.qr + ' El QR identifica la familia, no el trabajo</div><div class="ab">Cada familia tiene un QR <b style="color:var(--tx)">fijo y permanente</b>. Codifica solo el identificador de la familia (ej. <span class="mono">TRZ://zona/Z07</span>). El pedido, el armador y el recorrido cambian cada día sin reimprimir nada.</div></div>' +
				'<div style="padding:0 16px 14px;display:flex;gap:9px"><button class="btn primary" data-qr="imprimir" ' + (fams.length ? '' : 'disabled') + '>' + I.file + ' Descargar hoja de impresión (' + fams.length + ')</button><button class="btn" data-qr="actualizar">' + I.qr + ' Actualizar lista</button></div>') +
			'<div class="qr-print-sheet">' + fams.map(tarjeta('qr-print-card', 140)).join('') + '</div>' +
			P.caja('QR de familias', !fams.length ? '<div style="padding:40px;text-align:center;color:var(--faint)">No hay familias configuradas. Créalas en Familias o importa datos desde SAP en Carga.</div>' : '<div class="qr-grid">' + fams.map(tarjeta('qr-card', 116)).join('') + '</div>', fams.length + ' familias · escaneables') + '</div>';
	}

	P.raiz.addEventListener('click', function (ev) {
		var el = ev.target.closest('[data-qr]'); if (!el) return;
		if (el.dataset.qr === 'imprimir') window.print(); else P.refrescar();
	});
	P.pintar(pintar);
})();
