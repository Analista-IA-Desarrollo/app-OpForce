/*
 * INDEGA nativo · intérprete de los comandos de voz del armador (port fiel de
 * src/frontend/services/voz-comandos.ts de la app Indega). Lógica PURA, sin DOM:
 * la usan el celular (window.IDG.VozComandos) y las pruebas con Node
 * (app/Modulos/Indega/Pruebas/js/voz-comandos.test.js).
 *
 * Entra lo que reconoció el micrófono (una o varias alternativas) y sale un comando.
 * Tolera lo típico del reconocimiento en bodega: tildes que faltan, palabras parecidas
 * («lista» por «listo»), la palabra de activación al inicio («Siamo, listo») y números
 * dichos en palabras («uno tres cinco…» o «ciento treinta y cinco mil…»).
 * También arma las frases que se leen en voz alta.
 */
(function (raiz, fabrica) {
	'use strict';
	var V = fabrica();
	if (typeof module === 'object' && module.exports) module.exports = V;
	else { raiz.IDG = raiz.IDG || {}; raiz.IDG.VozComandos = V; }
})(typeof window !== 'undefined' ? window : this, function () {
	'use strict';

	var MOTIVO_INCIDENCIA_TEXTO = {
		faltante: 'Faltante (no hay en el rack)',
		danado: 'Producto dañado',
		etiqueta: 'Etiqueta o código ilegible',
		ubicacion: 'Ubicación equivocada',
		cantidad: 'Cantidad incompleta',
		otro: 'Otro',
	};

	// ─── Normalización ───────────────────────────────────────────────────────
	function normalizar(t) {
		return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
			.replace(/[^a-z0-9ñ ]+/g, ' ').replace(/\s+/g, ' ').trim();
	}

	/**
	 * Palabra de activación «Siamo» (con o sin «hola», «oye»…). El reconocimiento escribe lo que
	 * oye («si amo», «siam», «samo», «ya amo»…): se aceptan todas, en las primeras palabras.
	 */
	var VARIANTES_SIAMO = ['siamo', 'siamos', 'siam', 'si amo', 'sia mo', 'samo', 'ciamo', 'chiamo', 'chamo', 'ya amo', 'y amo', 'si ama', 'sea mo', 'simo', 'asistente'];
	var SALUDOS = ['hola', 'ola', 'oye', 'oiga', 'hey', 'ey', 'ok', 'okey', 'buenas', 'eh', 'ah', 'buenos', 'buen', 'dias', 'dia'];

	function distancia(a, b) {
		if (a === b) return 0;
		var m = a.length, n = b.length;
		if (!m) return n;
		if (!n) return m;
		var prev = [], j, i;
		for (j = 0; j <= n; j++) prev[j] = j;
		for (i = 1; i <= m; i++) {
			var cur = [i];
			for (j = 1; j <= n; j++) cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
			prev = cur;
		}
		return prev[n];
	}

	function separarActivacion(t) {
		var ws = t.split(' ').filter(Boolean), i = 0;
		while (i < ws.length && i < 3 && SALUDOS.indexOf(ws[i]) >= 0) i++;
		var ks = [2, 1];
		for (var x = 0; x < ks.length; x++) {
			var k = ks[x];
			if (i + k > ws.length) continue;
			var trozo = ws.slice(i, i + k).join(' '), pegado = ws.slice(i, i + k).join('');
			if (VARIANTES_SIAMO.indexOf(trozo) >= 0 || (pegado.length >= 4 && pegado.length <= 7 && distancia(pegado, 'siamo') <= 1)) {
				return { activa: true, resto: ws.slice(i + k).join(' ') };
			}
		}
		return { activa: false, resto: t };
	}
	function tieneActivacion(t) { return separarActivacion(t).activa; }
	function sinActivacion(t) { return separarActivacion(t).resto.trim(); }

	/** ¿La palabra se parece a alguna? (1 error en palabras de 5+ letras). */
	function parecida(w, opciones) {
		return opciones.some(function (o) { return o === w || (o.length >= 5 && w.length >= 4 && distancia(w, o) <= 1); });
	}
	function tiene(palabras, opciones) { return palabras.some(function (w) { return parecida(w, opciones); }); }

	// ─── Números dichos en palabras ──────────────────────────────────────────
	var UNIDADES = {
		cero: 0, uno: 1, una: 1, un: 1, dos: 2, tres: 3, cuatro: 4, cinco: 5, seis: 6, siete: 7, ocho: 8, nueve: 9,
		diez: 10, once: 11, doce: 12, trece: 13, catorce: 14, quince: 15, dieciseis: 16, diecisiete: 17, dieciocho: 18, diecinueve: 19,
		veinte: 20, veintiuno: 21, veintiun: 21, veintidos: 22, veintitres: 23, veinticuatro: 24, veinticinco: 25, veintiseis: 26, veintisiete: 27, veintiocho: 28, veintinueve: 29,
	};
	var DECENAS = { treinta: 30, cuarenta: 40, cincuenta: 50, sesenta: 60, setenta: 70, ochenta: 80, noventa: 90 };
	var CENTENAS = {
		cien: 100, ciento: 100, doscientos: 200, doscientas: 200, trescientos: 300, trescientas: 300, cuatrocientos: 400, cuatrocientas: 400,
		quinientos: 500, quinientas: 500, seiscientos: 600, seiscientas: 600, setecientos: 700, setecientas: 700, ochocientos: 800, ochocientas: 800, novecientos: 900, novecientas: 900,
	};
	var en = function (o, w) { return Object.prototype.hasOwnProperty.call(o, w); };
	var esPalabraNumero = function (w) { return en(UNIDADES, w) || en(DECENAS, w) || en(CENTENAS, w) || w === 'mil' || w === 'y' || /^\d+$/.test(w); };

	function cardinal(ws) {
		var total = 0, grupo = 0, alguno = false;
		for (var i = 0; i < ws.length; i++) {
			var w = ws[i];
			if (w === 'y') continue;
			if (/^\d+$/.test(w)) { grupo += Number(w); alguno = true; }
			else if (en(UNIDADES, w)) { grupo += UNIDADES[w]; alguno = true; }
			else if (en(DECENAS, w)) { grupo += DECENAS[w]; alguno = true; }
			else if (en(CENTENAS, w)) { grupo += CENTENAS[w]; alguno = true; }
			else if (w === 'mil') { total += (grupo || 1) * 1000; grupo = 0; alguno = true; }
			else return null;
		}
		return alguno ? total + grupo : null;
	}

	/** Números hablados → dígitos: cifra por cifra se pegan («uno tres cinco» → 135); completos se calculan. */
	function numerosEnTexto(t) {
		var ws = t.split(' '), out = [], tramo = [];
		var cerrar = function () {
			var limpio = tramo.filter(function (w, i) { return !(w === 'y' && (i === 0 || i === tramo.length - 1)); });
			if (limpio.length) {
				var completo = limpio.some(function (w) { return w === 'mil' || en(CENTENAS, w) || en(DECENAS, w); });
				if (completo) { var v = cardinal(limpio); if (v !== null) out.push(String(v)); }
				else out.push(limpio.filter(function (w) { return w !== 'y'; }).map(function (w) { return /^\d+$/.test(w) ? w : String(UNIDADES[w]); }).join(''));
			}
			tramo = [];
		};
		ws.forEach(function (w) { if (esPalabraNumero(w)) tramo.push(w); else cerrar(); });
		cerrar();
		return out.filter(function (x) { return x && x !== 'NaN'; });
	}

	// ─── Motivos ─────────────────────────────────────────────────────────────
	var SINONIMOS_INCIDENCIA = {
		faltante: ['faltante', 'falta', 'faltan', 'no hay', 'no esta', 'agotado', 'vacio'],
		danado: ['danado', 'danada', 'dano', 'roto', 'rota', 'averiado', 'golpeado', 'mojado', 'vencido'],
		etiqueta: ['etiqueta', 'ilegible', 'codigo', 'no se lee', 'borrosa'],
		ubicacion: ['ubicacion', 'equivocada', 'lugar', 'otra parte', 'mal ubicado', 'posicion'],
		cantidad: ['cantidad', 'incompleta', 'incompleto', 'menos', 'no alcanza', 'faltan unidades'],
		otro: ['otro', 'otra cosa'],
	};
	function parecida2(ws, s) { return ws.some(function (w) { return w === s || (s.length >= 6 && w.length >= 5 && distancia(w, s) <= 1); }); }

	/** Motivo de incidencia mencionado (o null). «cantidad incompleta» y «faltan unidades» antes que «falta». */
	function motivoIncidencia(t) {
		var ws = t.split(' '), orden = ['cantidad', 'etiqueta', 'ubicacion', 'danado', 'faltante', 'otro'];
		for (var i = 0; i < orden.length; i++) {
			var k = orden[i];
			if (SINONIMOS_INCIDENCIA[k].some(function (s) { return s.indexOf(' ') >= 0 ? t.indexOf(s) >= 0 : parecida2(ws, s); })) return k;
		}
		return null;
	}

	var SINONIMOS_PAUSA = {
		bano: ['bano', 'banio', 'sanitario', 'necesidad', 'orinar'],
		hidratacion: ['hidratacion', 'hidratarme', 'agua', 'tomar agua', 'beber'],
		supervisor: ['supervisor', 'jefe', 'me llamaron', 'llamado'],
		'pausa-activa': ['activa', 'estiramiento', 'estirar', 'ejercicio'],
		equipo: ['equipo', 'montacargas', 'estibador', 'falla', 'danado', 'maquina', 'escaner', 'celular'],
		almuerzo: ['almuerzo', 'almorzar', 'comer'],
	};

	/** Motivo de pausa: por el nombre configurado (+2 por palabra) o por sinónimos conocidos (+1). */
	function motivoPausa(t, motivos) {
		if (!motivos || !motivos.length) return null;
		var vacias = ['pausa', 'pausar', 'de', 'del', 'la', 'el', 'por', 'para', 'voy', 'al', 'a', 'me'];
		var ws = t.split(' ').filter(function (w) { return vacias.indexOf(w) < 0; });
		if (!ws.length) return null;
		var mejor = null;
		motivos.forEach(function (m) {
			var nm = normalizar(m.nombre);
			var nombre = nm.split(' ').filter(function (w) { return w.length >= 3 && ['del', 'por', 'para'].indexOf(w) < 0; });
			var sin = (SINONIMOS_PAUSA[m.id] || []).slice();
			Object.keys(SINONIMOS_PAUSA).forEach(function (k) { if (nm.indexOf(k) >= 0) sin = sin.concat(SINONIMOS_PAUSA[k]); });
			var p = 0;
			ws.forEach(function (w) {
				if (nombre.some(function (n) { return n === w || (n.length >= 5 && distancia(n, w) <= 1); })) p += 2;
				if (sin.some(function (s) { return s.indexOf(' ') >= 0 ? t.indexOf(s) >= 0 : s === w || (s.length >= 5 && distancia(s, w) <= 1); })) p += 1;
			});
			if (p > 0 && (!mejor || p > mejor.p)) mejor = { id: m.id, p: p };
		});
		return mejor ? mejor.id : null;
	}

	// ─── Intérprete ──────────────────────────────────────────────────────────
	var FRASES_TIPO = [
		['terminar', ['ya termine', 'termine', 'ya acabe', 'acabe', 'termine todo', 'todo listo', 'ya esta todo', 'marbete listo', 'ya quedo', 'terminar marbete']],
		['listo', ['listo', 'producto listo', 'siguiente producto', 'ya esta', 'hecho']],
		['que_sigue', ['que sigue', 'cual sigue', 'cual es el siguiente', 'que mas', 'que me toca']],
		['tomar', ['tomar siguiente', 'dame otro', 'siguiente marbete', 'dame el siguiente']],
		['reanudar', ['ya volvi', 'reanudar', 'continuar']],
		['cuanto_llevo', ['cuanto llevo', 'como voy']],
		['repetir', ['repite', 'repetir', 'otra vez']],
		['ayuda', ['ayuda']],
	];

	/** Compara toda la frase con las típicas; acepta si se parecen ≥ 78 % («ya te mine» → terminar). */
	function porParecido(t) {
		if (!t || t.length < 2 || t.length > 40) return null;
		var pegado = t.replace(/ /g, ''), mejor = null;
		FRASES_TIPO.forEach(function (x) {
			x[1].forEach(function (f) {
				var g = f.replace(/ /g, ''), sim = 1 - distancia(pegado, g) / Math.max(pegado.length, g.length);
				if (!mejor || sim > mejor.sim) mejor = { tipo: x[0], sim: sim };
			});
		});
		return mejor && mejor.sim >= 0.78 ? { tipo: mejor.tipo } : null;
	}

	function interpretarUno(texto, o) {
		var n = normalizar(texto), t = sinActivacion(n), ws = t.split(' ').filter(Boolean);
		if (!ws.length) return tieneActivacion(n) ? { tipo: 'activacion' } : { tipo: 'no_entendido', texto: texto };
		var frase = function () {
			var ps = Array.prototype.slice.call(arguments);
			return ps.some(function (p) { return t === p || t.indexOf(p + ' ') === 0 || (t.length > p.length && t.slice(-(p.length + 1)) === ' ' + p) || t.indexOf(' ' + p + ' ') >= 0; });
		};
		var quiereTerminar = (tiene(ws, ['terminar', 'termine', 'terminado', 'finalizar', 'finalice', 'acabe', 'acabado', 'complete'])
			|| frase('ya quedo', 'marbete listo', 'marbete terminado', 'marbete completo', 'ya esta el marbete', 'todo listo', 'listo todo', 'ya esta todo', 'esta todo', 'todo esta listo', 'ya todo', 'todo armado', 'todo completo', 'ya lo termine', 'ya lo acabe', 'de todo'))
			&& !frase('terminar pausa', 'termine la pausa', 'termine pausa', 'termine el descanso');
		var pideTomar = frase('tomar siguiente', 'tomar el siguiente', 'siguiente marbete', 'tomar marbete', 'nuevo marbete', 'dame el siguiente', 'dame otro', 'otro marbete', 'tomar otro', 'toma el siguiente', 'voy por el siguiente', 'voy por otro', 'dame uno', 'el otro marbete');
		var preguntaSiguiente = frase('que sigue', 'cual sigue', 'cual es el siguiente', 'cual es el que sigue', 'que mas', 'y ahora que', 'ahora que', 'que hago', 'que me toca', 'el siguiente cual es', 'que viene');
		if (quiereTerminar && (pideTomar || preguntaSiguiente)) return { tipo: 'terminar', luego: pideTomar ? 'tomar' : 'que_sigue' };

		if (frase('ayuda', 'que puedo decir', 'comandos', 'que digo')) return { tipo: 'ayuda' };
		if (frase('repite', 'repetir', 'repitelo', 'otra vez', 'que dijiste', 'no escuche')) return { tipo: 'repetir' };
		if (frase('cancelar', 'cancela', 'olvidalo', 'nada', 'no nada')) return { tipo: 'cancelar' };
		if (frase('cuanto llevo', 'como voy', 'como vamos', 'mis numeros', 'estadisticas', 'cuantos llevo', 'cuanto me falta', 'cuanto falta', 'mi puntaje', 'mis puntos')) return { tipo: 'cuanto_llevo' };
		if (preguntaSiguiente || frase('que producto', 'cual producto', 'donde voy', 'que hay que armar', 'que me falta')) return { tipo: 'que_sigue' };

		// Terminar el marbete (antes que «listo»: «ya terminé el marbete»).
		if (quiereTerminar || tiene(ws, ['cerrar'])) return { tipo: 'terminar' };
		if (pideTomar) return { tipo: 'tomar' };

		// Reanudar (antes que pausa: «fin de pausa», «terminé la pausa»).
		if (frase('reanudar', 'reanuda', 'continuar', 'continua', 'ya volvi', 'volvi', 'fin de pausa', 'termine la pausa', 'termine pausa', 'terminar pausa', 'sigo', 'seguir trabajando', 'de vuelta')) return { tipo: 'reanudar' };

		if (tiene(ws, ['pausa', 'pausar', 'descanso']) || frase('voy al bano', 'voy a tomar agua', 'me llama el supervisor', 'me llamo el supervisor')) {
			return { tipo: 'pausa', motivoId: motivoPausa(t, (o && o.motivosPausa) || []), dicho: t };
		}

		if (tiene(ws, ['incidencia', 'incidente', 'novedad', 'problema', 'reportar', 'reporte'])) return { tipo: 'incidencia', motivo: motivoIncidencia(t), detalle: t };
		var directo = motivoIncidencia(t);
		if (directo && directo !== 'otro' && !tiene(ws, ['listo', 'lista', 'hecho'])) return { tipo: 'incidencia', motivo: directo, detalle: t };

		if (tiene(ws, ['listo', 'lista', 'listos', 'hecho', 'hecha', 'check', 'siguiente', 'ok', 'okey', 'confirmo', 'confirmar', 'armado', 'completo', 'dale']) || t === 'ya' || t === 'va' || t === 'ya esta' || t === 'bueno ya' || t === 'bueno listo') {
			var nums = numerosEnTexto(t);
			return nums.length ? { tipo: 'listo', codigo: nums[0] } : { tipo: 'listo' };
		}

		return porParecido(t) || { tipo: 'no_entendido', texto: texto };
	}

	/** Interpreta lo reconocido: con varias alternativas, la primera que se entiende. */
	function interpretar(entrada, o) {
		var alts = (Array.isArray(entrada) ? entrada : [entrada]).filter(function (x) { return x && String(x).trim(); });
		if (!alts.length) return { tipo: 'no_entendido', texto: '' };
		var activacion = false;
		for (var i = 0; i < alts.length; i++) {
			var c = interpretarUno(alts[i], o || {});
			if (c.tipo === 'activacion') { activacion = true; continue; }
			if (c.tipo !== 'no_entendido') return c;
		}
		return activacion ? { tipo: 'activacion' } : { tipo: 'no_entendido', texto: alts[0] };
	}

	/** ¿El código dicho corresponde al producto? (basta con los últimos 3+ dígitos). */
	function codigoCoincide(dicho, codigo) {
		var d = String(dicho || '').replace(/\D/g, ''), c = String(codigo || '').replace(/\D/g, '');
		if (!d || !c) return false;
		return c === d || (d.length >= 3 && c.slice(-d.length) === d);
	}

	// ─── Frases para leer en voz alta ────────────────────────────────────────
	/** Palabras TODO EN MAYÚSCULAS («JORGE PEÑA», «CRÍTICO») se leerían letra por letra: «Jorge Peña». */
	var MAYUSCULAS = null;
	try { MAYUSCULAS = new RegExp('(?<![\\p{L}\\d])\\p{Lu}{2,}(?![\\p{L}\\d])', 'gu'); } catch (e) { MAYUSCULAS = /\b[A-ZÁÉÍÓÚÑ]{2,}\b/g; }
	function paraVoz(t) { return String(t || '').replace(MAYUSCULAS, function (w) { return w.charAt(0) + w.slice(1).toLowerCase(); }); }

	/** Lee un código cifra por cifra en grupos («135759» → «1 3 5, 7 5 9»). */
	function deletrearCodigo(codigo) {
		var s = String(codigo).replace(/\s+/g, '');
		if (!/^\d+$/.test(s)) return s.replace(/-/g, ' ');
		return (s.match(/.{1,3}/g) || [s]).map(function (g) { return g.split('').join(' '); }).join(', ');
	}

	/** Descripción corta: hasta 4 palabras, sin lo que va entre paréntesis («COCA COLA S/AZ 20Oz PET(15)KZ» → «COCA COLA S/AZ 20Oz»). */
	function descripcionCorta(d) {
		var ws = String(d || '').replace(/\(.*$/, '').split(/\s+/).filter(Boolean), out = [];
		for (var i = 0; i < ws.length; i++) { if (/[()]/.test(ws[i])) break; out.push(ws[i]); if (out.length >= 4) break; }
		return out.join(' ');
	}

	var min = function (m) {
		var r = Math.round(m);
		return m < 1 ? 'menos de un minuto' : m < 60 ? r + ' minuto' + (r === 1 ? '' : 's') : Math.floor(m / 60) + ' hora' + (Math.floor(m / 60) === 1 ? '' : 's') + ' y ' + Math.round(m % 60) + ' minutos';
	};
	var plural = function (n, s, p) { return n + ' ' + (n === 1 ? s : (p || s + 's')); };
	var quedan = function (n) { return n === 1 ? 'Queda 1.' : 'Quedan ' + n + '.'; };

	// Abreviaturas de la bodega → cómo se dicen. Lo más largo primero.
	var ABREVIATURAS = [
		[/\bCCSO\b/g, 'Coca-Cola sabor original'], [/\bCC\b/g, 'Coca-Cola'], [/\bS\/AZ(?:UCAR)?\b/g, 'sin azúcar'], [/\bSA\b/g, 'sin azúcar'],
		[/\bSO\b/g, 'sabor original'], [/\bLAT\b|\bLATA\b/g, 'lata'], [/\bVIR\b|\bVNR\b/g, 'vidrio'], [/\bRGB\b|\bRP\b|\bRET\b/g, 'retornable'],
		[/\bBIB\b/g, 'bolsa'], [/\bLL\b/g, ''], [/FNT\b/g, ''], [/\b(?:NVO|NUEVO|KZ|NR|FNT|SIN PRECIO|TAPA VALVULA|MAS VENDID[OA]?)\b/g, ''],
	];
	var decimal = function (n) { return n.replace('.', ','); };

	/** «COCA-COLA 400ML PET (12)» → «Coca-Cola 400 mililitros pet» (sin código, siglas ni unidades por caja). */
	function nombreHablado(desc) {
		var t = ' ' + String(desc || '').replace(/\s*\(\+\d+\s*und\)\s*$/i, '').replace(/\(en unidades\)/i, '').toUpperCase() + ' ';
		t = t.replace(/([A-Z])(\d)/g, '$1 $2').replace(/(\d(?:[.,]\d+)?\s?(?:ML|LTS?|OZ|GL))(?=[A-Z])/g, '$1 ').replace(/\bCOCA\s+COLA\b/g, 'COCA-COLA');
		t = t.replace(/\(\s*\d+\s*\)/g, ' ').replace(/\bX\s?\d+\b/g, ' ').replace(/\bKIT\s?\d+\b/g, ' ');
		t = t.replace(/(\d+(?:[.,]\d+)?)\s?(ML|LTS?|LITROS?|LIT|L|OZ|GL|GALON(?:ES)?|GR?|KGS?|KL|K)\b/g, function (_m, n, u) {
			var uni = { ML: 'mililitros', OZ: 'onzas', GL: 'galones', G: 'gramos', GR: 'gramos', KG: 'kilos', KGS: 'kilos', KL: 'kilos', K: 'kilos' };
			var palabra = uni[u] || (/^GALON/.test(u) ? 'galones' : Number(n.replace(',', '.')) === 1 ? 'litro' : 'litros');
			return ' ' + decimal(n) + ' ' + palabra + ' ';
		});
		ABREVIATURAS.forEach(function (x) { t = t.replace(x[0], ' ' + x[1] + ' '); });
		t = t.replace(/\bBOTELLON\b/g, 'botellón').replace(/[()]/g, ' ').replace(/\s+/g, ' ').trim();
		var out = t.toLowerCase().replace(/coca-cola/g, 'Coca-Cola');
		return out.charAt(0).toUpperCase() + out.slice(1);
	}

	/** «51 cajas», «1 caja», «4 unidades» (+ sueltas: «2 cajas y 4 unidades»). */
	function cantidadHablada(cantidad, descripcion) {
		descripcion = descripcion || '';
		if (/\(en unidades\)/i.test(descripcion)) return plural(cantidad, 'unidad', 'unidades');
		var m = String(descripcion).match(/\(\+(\d+)\s*und\)/i), cajas = plural(cantidad, 'caja');
		return m ? cajas + ' y ' + plural(Number(m[1]), 'unidad', 'unidades') : cajas;
	}

	var FRASES = {
		noTeEntendi: 'No te entendí. Repite, por favor.',
		ayuda: 'Puedes decir: tomar siguiente, listo, incidencia faltante, pausa baño, reanudar, terminar marbete, qué sigue, o cuánto llevo.',
		noEntendi: 'No entendí. Di por ejemplo: listo, pausa baño, o terminar marbete.',
		cancelado: 'Listo, cancelado.',
		sinSenal: 'Sin señal. Lo que marques se guarda en el celular y se envía cuando vuelva la señal.',
		sinSenalTomar: 'Sin señal no puedes tomar un marbete nuevo. Termina el que tienes o busca un punto con señal.',
		sinMarbete: 'No tienes un marbete en curso. Di: tomar siguiente.',
		yaTienesMarbete: 'Ya tienes un marbete en curso. Termínalo primero.',
		enPausa: 'Estás en pausa. Di reanudar para seguir.',
		noEnPausa: 'No estás en pausa.',
		colaVacia: 'Tu familia está al día: no quedan marbetes en cola.',
		todosMarcados: 'Todos los productos están marcados. Di: ya terminé.',
		dime: 'Dime.',
		sinFamilia: 'No tienes familia asignada. Pide a tu supervisor que te asigne una.',
		faltanAntesDeTerminar: function (n) { return 'Todavía ' + (n === 1 ? 'falta 1 producto' : 'faltan ' + n + ' productos') + ' por marcar.'; },
		siguienteEnCola: function (code, prods) { return 'Siguiente en tu cola: marbete ' + String(code).replace(/-/g, ' ') + ', ' + plural(prods, 'producto') + '.'; },
		marbeteTomado: function (code, und, prods, esperadoMin) {
			return 'Marbete ' + String(code).replace(/-/g, ' ') + ' tomado. ' + plural(und, 'unidad', 'unidades') + ', ' + plural(prods, 'producto') + '.' + (esperadoMin ? ' Tiempo esperado: ' + min(esperadoMin) + '.' : '');
		},
		/** Producto y cantidad, sin el código (el código no le sirve al oído). */
		producto: function (_codigo, descripcion, cantidad, ubicacion) { return nombreHablado(descripcion) + ': ' + cantidadHablada(cantidad, descripcion) + '.' + (ubicacion ? ' ' + ubicacion + '.' : ''); },
		productoListo: function (_codigo, n) { return 'Listo. ' + (n ? quedan(n) : 'Todos marcados. Di: ya terminé.'); },
		codigoNoCoincide: function (codigo, descripcion) { return 'Ese no es el producto actual. El actual es ' + (descripcion ? nombreHablado(descripcion) : deletrearCodigo(codigo)) + '.'; },
		incidencia: function (_codigo, motivo, n) { return 'Incidencia: ' + motivo + '. ' + (n ? quedan(n) : 'Di: ya terminé.'); },
		incidenciaQueMotivo: '¿Qué pasó? Di: faltante, dañado, etiqueta, ubicación, o cantidad.',
		terminado: function (minutos, rendimiento) { return 'Marbete terminado en ' + min(minutos) + '.' + (rendimiento !== null && minutos >= 1 && rendimiento <= 400 ? ' Rendimiento ' + rendimiento + ' por ciento.' : ''); },
		pausa: function (nombre, minutos) { return 'Pausa ' + nombre + '.' + (minutos ? ' Tienes ' + min(minutos) + '.' : '') + ' Di reanudar al volver.'; },
		pausaQueMotivo: function (motivos) { return '¿Qué pausa? ' + motivos.join(', ') + '.'; },
		reanudado: 'Seguimos. Cronómetro en marcha.',
		llevo: function (marbetes, undHora, puntos, puesto) {
			return 'Llevas ' + plural(marbetes, 'marbete') + ' hoy' + (undHora ? ', ' + Math.round(undHora) + ' unidades por hora' : '') + ', y ' + plural(puntos, 'punto') + '.' + (puesto ? ' Vas de ' + puesto + ' en la bodega.' : '');
		},
	};

	/** Frases cerradas para un reconocedor sin internet (app Android con Vosk). */
	function gramaticaVosk(motivos) {
		var base = [
			'listo', 'ya', 'ya está', 'ya esta', 'producto listo', 'siguiente producto', 'hecho', 'dale', 'listo el producto',
			'ya terminé', 'ya termine', 'terminé', 'termine', 'terminar marbete', 'terminar', 'ya acabé', 'ya acabe', 'acabé', 'acabe',
			'todo listo', 'ya está todo', 'ya esta todo', 'listo todo', 'ya terminé el marbete', 'ya termine el marbete', 'ya quedó', 'ya quedo',
			'ya terminé cuál sigue', 'ya termine cual sigue', 'ya terminé qué sigue', 'ya termine que sigue', 'ya terminé dame otro', 'ya termine dame otro',
			'ya terminé cuál es el siguiente', 'ya termine cual es el siguiente', 'terminé dame otro', 'termine dame otro',
			'qué sigue', 'que sigue', 'cuál sigue', 'cual sigue', 'cuál es el siguiente', 'cual es el siguiente', 'qué más', 'que mas', 'qué me toca', 'que me toca',
			'tomar siguiente', 'tomar el siguiente', 'siguiente marbete', 'dame otro', 'dame el siguiente', 'otro marbete',
			'pausa', 'voy al baño', 'voy al bano', 'voy a tomar agua', 'reanudar', 'ya volví', 'ya volvi', 'continuar', 'fin de pausa',
			'reportar incidencia', 'incidencia', 'incidencia faltante', 'incidencia dañado', 'incidencia etiqueta', 'incidencia ubicación', 'incidencia cantidad',
			'faltante', 'falta', 'no hay', 'dañado', 'danado', 'roto', 'etiqueta ilegible', 'ubicación equivocada', 'cantidad incompleta',
			'cuánto llevo', 'cuanto llevo', 'cómo voy', 'como voy', 'repite', 'repetir', 'ayuda', 'cancelar',
			'cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
		];
		var pausas = [];
		(motivos || []).forEach(function (m) {
			var n = String(m.nombre).toLowerCase().split('/')[0].trim();
			pausas.push('pausa ' + n, 'pausa ' + n.normalize('NFD').replace(/[̀-ͯ]/g, ''));
		});
		return base.concat(pausas).filter(function (x, i, a) { return a.indexOf(x) === i; });
	}

	return {
		MOTIVO_INCIDENCIA_TEXTO: MOTIVO_INCIDENCIA_TEXTO, FRASES: FRASES,
		normalizar: normalizar, separarActivacion: separarActivacion, tieneActivacion: tieneActivacion, sinActivacion: sinActivacion,
		distancia: distancia, numerosEnTexto: numerosEnTexto, motivoIncidencia: motivoIncidencia, motivoPausa: motivoPausa,
		porParecido: porParecido, interpretar: interpretar, codigoCoincide: codigoCoincide, paraVoz: paraVoz, deletrearCodigo: deletrearCodigo,
		nombreHablado: nombreHablado, cantidadHablada: cantidadHablada, gramaticaVosk: gramaticaVosk, descripcionCorta: descripcionCorta,
	};
});
