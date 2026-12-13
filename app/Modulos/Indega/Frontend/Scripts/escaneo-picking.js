/*
 * INDEGA nativo · escaneo del producto en el picking (función 1 del WMS). Lógica PURA, sin DOM: la usan la app
 * del armador (window.IDG.Escaneo) y las pruebas con Node (Pruebas/js/escaneo-picking.test.cjs). Es la misma
 * regla que Backend/Servicios/Operacion/ReglasEscaneo.php: el celular decide al instante (también sin señal)
 * y el servidor lo vuelve a revisar.
 *
 * Un código leído coincide con el producto de la línea si es:
 *   - su SKU (sin ceros a la izquierda), o
 *   - uno de sus EAN del maestro (EAN-8, UPC-A, EAN-13 o GTIN-14: se comparan sin ceros a la izquierda), o
 *   - el código de la caja (DUN-14 / GTIN-14) de uno de sus EAN: indicador (1-8) + los 12 primeros dígitos
 *     del EAN-13 + otro dígito de control.
 * Un QR «UBI:…» es una ubicación, no un producto.
 */
(function (raiz, fabrica) {
	'use strict';
	var E = fabrica();
	if (typeof module === 'object' && module.exports) module.exports = E;
	else { raiz.IDG = raiz.IDG || {}; raiz.IDG.Escaneo = E; }
})(typeof window !== 'undefined' ? window : this, function () {
	'use strict';

	var MODOS = ['no', 'opcional', 'obligatorio'];

	/** Lo que entrega el lector: sin espacios ni caracteres de control, en mayúsculas. */
	function limpiar(c) { return String(c === null || c === undefined ? '' : c).replace(/[\s\u0000-\u001f]+/g, '').toUpperCase(); }
	function normSku(s) { return String(s === null || s === undefined ? '' : s).trim().replace(/^0+(?=\d)/, '').toUpperCase(); }
	function esUbicacion(c) { return /^UBI:/.test(limpiar(c)); }
	/** GTIN comparable: solo dígitos, de 8 a 14; sin ceros a la izquierda. */
	function gtin(c) { var d = limpiar(c); return /^\d{8,14}$/.test(d) ? d.replace(/^0+(?=\d)/, '') : null; }

	/** ¿El código leído es este producto? */
	function coincide(leido, sku, eans) {
		var c = limpiar(leido);
		if (!c || esUbicacion(c)) return false;
		if (normSku(sku) && normSku(c) === normSku(sku)) return true;
		var g = gtin(c);
		if (!g) return false;
		var caja = /^[1-8]\d{13}$/.test(c) ? c.slice(1, 13) : null;
		return (eans || []).some(function (e) {
			var x = gtin(e);
			if (!x) return false;
			if (x === g) return true;
			return caja !== null && x.length <= 13 && ('0000000000000' + x).slice(-13).slice(0, 12) === caja;
		});
	}

	/** Modo de la bodega (no | opcional | obligatorio). */
	function modo(m) { return MODOS.indexOf(m) >= 0 ? m : 'no'; }

	/** ¿Hay que escanear este producto antes de marcarlo? Sin EAN en el maestro no se puede exigir. */
	function exige(modoBodega, p) { return modo(modoBodega) === 'obligatorio' && !!(p && p.ean && p.ean.length) && !p.escaneadoAt; }

	/** De los productos de la lista, el que coincide con el código (primero los pendientes). */
	function buscar(leido, productos, pendiente) {
		var l = productos || [], ok = function (p) { return coincide(leido, p.codigo, p.ean); };
		var pend = l.filter(function (p) { return !pendiente || pendiente(p); });
		return pend.find(ok) || l.find(ok) || null;
	}

	return { MODOS: MODOS, limpiar: limpiar, normSku: normSku, esUbicacion: esUbicacion, gtin: gtin, coincide: coincide, modo: modo, exige: exige, buscar: buscar };
});
