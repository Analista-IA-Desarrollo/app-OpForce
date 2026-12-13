/*
 * INDEGA nativo · app de los roles de apoyo del piso. Cada uno ve solo sus pestañas (Personal::FUNCIONES):
 *
 *  Contador de inventario   Contar (conteos cíclicos ciegos), Reubicar (reportar producto fuera de su lugar y ver
 *                           si ya lo llevaron) y Existencias.
 *  Auditor de cargue        Despacho (patio, puertas, portería, auditoría de pallets, manifiestos) y Cargue.
 *  Auxiliar de retornos     Retornos (registrar lo que vuelve en el camión y clasificar devoluciones).
 *  Montacarguista           Mover (tareas de reubicar y reabastecer) y Cargue.
 *
 * Todo lo pinta piso-operacion.js (IDG.PisoOp); los datos salen de indega/piso/operacion/estado según el rol.
 */
(function () {
	'use strict';
	var IDG = window.IDG, K = IDG.K, CFG = window.IDG_CFG, I = IDG.I;
	var raiz = document.getElementById('app');
	var S = CFG.estado;
	IDG.desfase = S.ahora - Date.now();
	var TABS = {
		contador: [['conteo', 'Contar', I.qr], ['tareas', 'Reubicar', I.route], ['existencias', 'Existencias', I.box]],
		auditor: [['despacho', 'Despacho', I.route], ['cargue', 'Cargue', I.box]],
		retornos: [['retornos', 'Retornos', I.history]],
		montacarga: [['mover', 'Mover', I.box], ['cargue', 'Cargue', I.route]],
	};
	var lista = TABS[S.yo.rol] || [];
	var ui = { tab: lista.length ? lista[0][0] : '' };

	function tabs() {
		return lista.length > 1 ? lista.map(function (t) { return { id: t[0], label: t[1], icon: t[2], badge: IDG.PisoOp.badge(t[0]) }; }) : [];
	}
	function pintar() {
		var keep = IDG.PisoOp.leerKeep(raiz), sc = window.scrollY;
		raiz.innerHTML = K.shell({ nombre: S.yo.name, color: S.yo.color, rol: S.yo.cargo, empresa: S.bodega.name, tabs: tabs(), tab: ui.tab, cuerpo: K.estilos + IDG.PisoOp.html(ui.tab) }) + IDG.PisoOp.hoja();
		IDG.PisoOp.ponerKeep(raiz, keep);
		window.scrollTo(0, sc);
		IDG.PisoOp.despues();
	}

	K.eventos(raiz, function () { if (IDG.PisoOp.cerrarHoja()) pintar(); }, pintar);
	raiz.addEventListener('click', function (ev) {
		var el = ev.target.closest('[data-tab]');
		if (el) { ui.tab = el.dataset.tab; pintar(); window.scrollTo(0, 0); }
	});
	IDG.PisoOp.iniciar(raiz, CFG.rutas.operacion, pintar);
	pintar();
	IDG.vivo(S.bodega.id, function () { IDG.PisoOp.refrescar(); }, 15000);
})();
