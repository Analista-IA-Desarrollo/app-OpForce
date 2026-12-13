/*
 * EcoGestion · Mapa de procesos como ciudad 3D
 *
 * Cada PROCESO es un edificio y cada SUBPROCESO una sala abierta hacia la cámara,
 * con muebles que muestran lo que se hace allí (barcos, camiones, escritorios,
 * servidores…). Los CLIENTES son islas con un holograma; sus pedidos viajan por
 * una cinta que pasa frente a Operaciones y llega a «Cliente satisfecho».
 *   · Atrás (en alto): procesos estratégicos y la plataforma.
 *   · Al centro: procesos misionales (la cadena de valor).
 *   · Al frente: procesos de apoyo.
 * Las salas «pronto» aparecen en construcción. Todo sale del mismo árbol que la
 * vista de cadena de valor (window.EG_ARBOL); al hacer clic se abre el mismo panel.
 */
import * as THREE from './three.module.min.js';
import { MapControls } from './MapControls.js';
import { RoundedBoxGeometry } from './RoundedBoxGeometry.js';

const TAU = Math.PI * 2;
const lerp = (a, b, t) => a + (b - a) * t;
const easeOutBack = (t) => { const c = 1.5; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };
const easeInOut = (t) => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ── Paletas (claro / oscuro) ─────────────────────────────────────────────── */
const PALETAS = {
	claro: { fondo: '#e8f1ee', suelo: '#f4f7f6', borde: '#d9e3df', arq: '#fbfcfd', muro: '#eef2f5', calle: '#dfe8e4', linea: '#ffffff', agua: '#a9dcee', cinta: '#c8d2db', cintaLado: '#9aa8b5', piel: '#f1c7a5', pantalon: '#3b4a5c', texto: '#1d2b36', hemi: 1.55, sol: 2.1, amb: .35 },
	oscuro: { fondo: '#0c141c', suelo: '#16222d', borde: '#1d2b38', arq: '#1f2c39', muro: '#263544', calle: '#1b2833', linea: '#2b3c4c', agua: '#123d55', cinta: '#33424f', cintaLado: '#273440', piel: '#d9ae8c', pantalon: '#1c2631', texto: '#e6edf3', hemi: .85, sol: 1.25, amb: .25 },
};
const esOscuro = () => document.documentElement.classList.contains('sui-dark');

/* ── Íconos de Font Awesome dibujados en lienzos ─────────────────────────── */
const cacheGlifo = {};
function glifo(clase) {
	if (cacheGlifo[clase]) return cacheGlifo[clase];
	const i = document.createElement('i');
	i.className = clase; i.style.cssText = 'position:absolute;visibility:hidden;left:-99px';
	document.body.appendChild(i);
	const st = getComputedStyle(i, '::before');
	const g = { ch: (st.content || '').replace(/^["']|["']$/g, ''), ff: st.fontFamily, fw: st.fontWeight || '900' };
	i.remove();
	return (cacheGlifo[clase] = g);
}
function lienzo(w, h, dibujar) {
	const c = document.createElement('canvas'); c.width = w; c.height = h;
	dibujar(c.getContext('2d'), w, h);
	const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4;
	return t;
}
function rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
function texturaIcono(clase, color) {
	return lienzo(256, 256, (ctx, w, h) => {
		const g = glifo(clase);
		rr(ctx, 8, 8, w - 16, h - 16, 52); ctx.fillStyle = color; ctx.fill();
		const gr = ctx.createLinearGradient(0, 0, 0, h); gr.addColorStop(0, 'rgba(255,255,255,.28)'); gr.addColorStop(1, 'rgba(0,0,0,.12)'); ctx.fillStyle = gr; ctx.fill();
		ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
		ctx.font = `${g.fw} 128px ${g.ff}`; ctx.fillText(g.ch, w / 2, h / 2 + 6);
	});
}
function texturaHolograma(clase, nombre, color) {
	return lienzo(320, 420, (ctx, w, h) => {
		const g = glifo(clase);
		const gr = ctx.createLinearGradient(0, 0, 0, h);
		gr.addColorStop(0, hexA(color, .92)); gr.addColorStop(1, hexA(color, .5));
		rr(ctx, 6, 6, w - 12, h - 12, 34); ctx.fillStyle = gr; ctx.fill();
		ctx.lineWidth = 5; ctx.strokeStyle = hexA('#ffffff', .85); ctx.stroke();
		for (let y = 20; y < h; y += 9) { ctx.fillStyle = 'rgba(255,255,255,.06)'; ctx.fillRect(10, y, w - 20, 2); }
		ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
		ctx.font = `${g.fw} 132px ${g.ff}`; ctx.fillText(g.ch, w / 2, 160);
		ctx.font = '800 34px Inter, system-ui, sans-serif';
		partir(ctx, nombre, w - 50).slice(0, 2).forEach((l, k) => ctx.fillText(l, w / 2, 300 + k * 40));
		ctx.font = '700 22px Inter, system-ui, sans-serif'; ctx.fillStyle = 'rgba(255,255,255,.8)'; ctx.fillText('CLIENTE', w / 2, 380);
	});
}
function texturaGrafico(color) {
	return lienzo(512, 280, (ctx, w, h) => {
		ctx.fillStyle = '#0f1b26'; rr(ctx, 0, 0, w, h, 18); ctx.fill();
		ctx.strokeStyle = 'rgba(255,255,255,.08)'; for (let y = 60; y < h; y += 44) { ctx.beginPath(); ctx.moveTo(30, y); ctx.lineTo(w - 20, y); ctx.stroke(); }
		const v = [.45, .62, .5, .78, .66, .9, .74, .95];
		v.forEach((k, i) => { const x = 40 + i * 56, bh = k * (h - 90); const gr = ctx.createLinearGradient(0, h - 30 - bh, 0, h - 30); gr.addColorStop(0, color); gr.addColorStop(1, hexA(color, .35)); ctx.fillStyle = gr; rr(ctx, x, h - 30 - bh, 34, bh, 6); ctx.fill(); });
		ctx.strokeStyle = '#7ee0b7'; ctx.lineWidth = 5; ctx.beginPath(); v.forEach((k, i) => { const x = 57 + i * 56, y = h - 40 - k * (h - 100); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); }); ctx.stroke();
		ctx.fillStyle = '#fff'; ctx.font = '800 26px Inter, system-ui, sans-serif'; ctx.fillText('Indicadores', 30, 38);
	});
}
function texturaCinta(oscuro) {
	const t = lienzo(128, 64, (ctx, w, h) => {
		ctx.fillStyle = oscuro ? '#2f3d4a' : '#cfd8e0'; ctx.fillRect(0, 0, w, h);
		ctx.fillStyle = oscuro ? '#3d5163' : '#b4c1cc';
		for (let x = 0; x < w; x += 64) { ctx.beginPath(); ctx.moveTo(x + 18, 10); ctx.lineTo(x + 40, 32); ctx.lineTo(x + 18, 54); ctx.lineTo(x + 30, 54); ctx.lineTo(x + 52, 32); ctx.lineTo(x + 30, 10); ctx.closePath(); ctx.fill(); }
		ctx.fillStyle = oscuro ? '#22303c' : '#aab7c3'; ctx.fillRect(0, 0, w, 5); ctx.fillRect(0, h - 5, w, 5);
	});
	t.wrapS = THREE.RepeatWrapping; return t;
}
function partir(ctx, txt, max) { const ps = String(txt).split(/\s+/), ls = []; let l = ''; ps.forEach((p) => { const t = l ? l + ' ' + p : p; if (ctx.measureText(t).width > max && l) { ls.push(l); l = p; } else l = t; }); if (l) ls.push(l); return ls; }
function hexA(hex, a) { const c = new THREE.Color(hex); return `rgba(${Math.round(c.r * 255)},${Math.round(c.g * 255)},${Math.round(c.b * 255)},${a})`; }
function mezcla(a, b, t) { return new THREE.Color(a).lerp(new THREE.Color(b), t); }

/* ── Materiales compartidos ───────────────────────────────────────────────── */
const mats = {};
function mat(color, extra) {
	const k = color + JSON.stringify(extra || {});
	if (!mats[k]) mats[k] = new THREE.MeshStandardMaterial(Object.assign({ color, roughness: .82, metalness: .02 }, extra || {}));
	return mats[k];
}
function malla(geo, material, sombra = true) { const m = new THREE.Mesh(geo, material); m.castShadow = sombra; m.receiveShadow = true; return m; }
const caja = (w, h, d, material, r = 0) => malla(r ? new RoundedBoxGeometry(w, h, d, 2, r) : new THREE.BoxGeometry(w, h, d), material);

/* ── Personas ─────────────────────────────────────────────────────────────── */
const CAMISAS = ['#2f80ed', '#eb5757', '#27ae60', '#f2994a', '#9b51e0', '#00a3a3', '#e0567b', '#f2c94c', '#56ccf2', '#6fcf97'];
function persona(pal, camisa, opciones = {}) {
	const g = new THREE.Group();
	const piel = mat(pal.piel), pant = mat(pal.pantalon), cam = mat(camisa), pelo = mat(opciones.pelo || ['#2b1d16', '#4a3020', '#1b1b1b', '#7a4f2a', '#c9a15b'][Math.floor(Math.random() * 5)]);
	const pierna = () => { const p = new THREE.Group(); const m = malla(new THREE.CapsuleGeometry(.11, .52, 4, 8), pant); m.position.y = -.4; p.add(m); const z = malla(new THREE.BoxGeometry(.2, .1, .3), mat('#2a2f36')); z.position.set(0, -.77, .05); p.add(z); return p; };
	const pi = pierna(), pd = pierna(); pi.position.set(-.12, .86, 0); pd.position.set(.12, .86, 0); g.add(pi, pd);
	const torso = malla(new THREE.CapsuleGeometry(.23, .42, 4, 10), cam); torso.position.y = 1.15; torso.scale.z = .78; g.add(torso);
	const brazo = (s) => { const b = new THREE.Group(); const m = malla(new THREE.CapsuleGeometry(.075, .44, 4, 8), cam); m.position.y = -.26; b.add(m); const mano = malla(new THREE.SphereGeometry(.075, 8, 6), piel); mano.position.y = -.54; b.add(mano); b.position.set(s * .31, 1.38, 0); b.rotation.z = s * .08; return b; };
	const bi = brazo(-1), bd = brazo(1); g.add(bi, bd);
	const cuello = malla(new THREE.CylinderGeometry(.07, .08, .1, 8), piel); cuello.position.y = 1.45; g.add(cuello);
	const cabeza = malla(new THREE.SphereGeometry(.2, 16, 12), piel); cabeza.position.y = 1.64; g.add(cabeza);
	const cab = malla(new THREE.SphereGeometry(.212, 16, 10, 0, TAU, 0, Math.PI * .55), pelo); cab.position.y = 1.66; cab.rotation.x = -.25; g.add(cab);
	if (opciones.casco) { const c = malla(new THREE.SphereGeometry(.23, 14, 8, 0, TAU, 0, Math.PI / 2), mat('#f2c94c')); c.position.y = 1.68; g.add(c); }
	const p = { g, pi, pd, bi, bd, torso, fase: Math.random() * TAU, pose: opciones.pose || 'parado' };
	if (p.pose === 'sentado') sentar(p);
	return p;
}
function sentar(p) { p.pi.rotation.x = p.pd.rotation.x = -1.45; p.pi.position.y = p.pd.position.y = .5; p.torso.position.y = .8; p.bi.position.y = p.bd.position.y = 1.03; p.g.children.forEach((c) => { if (c.position.y > 1.4) c.position.y -= .35; }); p.bi.rotation.x = p.bd.rotation.x = -1.0; }
function animarPersona(p, t, dt) {
	const f = t * 1 + p.fase;
	if (p.pose === 'camina') { const s = Math.sin(f * 7.5) * .62; p.pi.rotation.x = s; p.pd.rotation.x = -s; p.bi.rotation.x = -s * .8; p.bd.rotation.x = s * .8; p.g.children[2].position.y = 1.15 + Math.abs(Math.cos(f * 7.5)) * .04; }
	else if (p.pose === 'sentado') { p.bi.rotation.x = -1.05 + Math.sin(f * 9) * .07; p.bd.rotation.x = -1.05 + Math.cos(f * 8) * .07; }
	else if (p.pose === 'celebra') { const s = Math.abs(Math.sin(f * 3)); p.bi.rotation.z = -2.6 - s * .3; p.bd.rotation.z = 2.6 + s * .3; p.g.position.y = (p.baseY || 0) + s * .22; }
	else if (p.pose === 'habla') { p.bd.rotation.x = -.6 + Math.sin(f * 2.2) * .35; p.bd.rotation.z = .25; p.g.rotation.y = (p.rotY || 0) + Math.sin(f * .7) * .25; }
	else { p.g.children[2].scale.y = 1 + Math.sin(f * 2) * .015; p.bi.rotation.x = Math.sin(f * 1.3) * .08; }
}

/* ── Muebles ──────────────────────────────────────────────────────────────── */
function escritorio(pal, color, conPantalla = true) {
	const g = new THREE.Group();
	const top = caja(1.5, .07, .78, mat(pal.arq === '#fbfcfd' ? '#ffffff' : '#334455'), .03); top.position.y = .76; g.add(top);
	[[-.68, -.33], [.68, -.33], [-.68, .33], [.68, .33]].forEach(([x, z]) => { const l = caja(.05, .74, .05, mat('#8794a1')); l.position.set(x, .37, z); g.add(l); });
	if (conPantalla) {
		const pie = caja(.06, .24, .06, mat('#55606b')); pie.position.set(0, .9, -.2); g.add(pie);
		const mon = caja(.78, .48, .05, mat('#1f2933'), .02); mon.position.set(0, 1.22, -.22); g.add(mon);
		const pan = new THREE.Mesh(new THREE.PlaneGeometry(.7, .4), new THREE.MeshStandardMaterial({ color: mezcla(color, '#ffffff', .35), emissive: color, emissiveIntensity: .55, roughness: .4 }));
		pan.position.set(0, 1.22, -.193); g.add(pan);
		const tec = caja(.46, .03, .16, mat('#cfd6dd')); tec.position.set(0, .81, .12); g.add(tec);
	}
	return g;
}
function silla(color) {
	const g = new THREE.Group();
	const as = caja(.5, .08, .5, mat(color), .03); as.position.y = .46; g.add(as);
	const re = caja(.5, .55, .07, mat(color), .03); re.position.set(0, .76, -.24); g.add(re);
	const pie = malla(new THREE.CylinderGeometry(.04, .04, .42, 8), mat('#6b7782')); pie.position.y = .22; g.add(pie);
	const base = malla(new THREE.CylinderGeometry(.24, .24, .04, 12), mat('#6b7782')); base.position.y = .03; g.add(base);
	return g;
}
function puesto(pal, color, camisa, x, z, mira = 1) {
	// Escritorio con una persona sentada de perfil (mira hacia +x o -x)
	const g = new THREE.Group();
	const e = escritorio(pal, color); e.rotation.y = -mira * Math.PI / 2; g.add(e);
	const s = silla(mezcla(color, '#333', .3).getStyle()); s.position.x = -mira * .85; s.rotation.y = mira * Math.PI / 2; g.add(s);
	const p = persona(pal, camisa, { pose: 'sentado' }); p.g.position.set(-mira * .78, 0, 0); p.g.rotation.y = mira * Math.PI / 2; g.add(p.g);
	g.position.set(x, 0, z);
	return { g, gente: [p] };
}
function estante(colores, ancho = 1.8, alto = 1.9) {
	const g = new THREE.Group();
	const m = mat('#b88a5a');
	[0, 1].forEach((k) => { const l = caja(.06, alto, .5, m); l.position.set((k ? 1 : -1) * ancho / 2, alto / 2, 0); g.add(l); });
	for (let y = .1; y < alto; y += alto / 4) {
		const r = caja(ancho, .05, .5, m); r.position.y = y; g.add(r);
		if (y + .45 < alto) for (let x = -ancho / 2 + .15; x < ancho / 2 - .1; x += .14 + Math.random() * .06) { const b = caja(.1, .28 + Math.random() * .12, .34, mat(colores[Math.floor(Math.random() * colores.length)])); b.position.set(x, y + .18, 0); b.rotation.z = (Math.random() - .5) * .12; g.add(b); }
	}
	return g;
}
function rack(color) {
	const g = new THREE.Group();
	const c = caja(.7, 2, .8, mat('#28323c'), .04); c.position.y = 1; g.add(c);
	const leds = [];
	for (let y = .3; y < 1.9; y += .22) {
		const u = caja(.58, .12, .02, mat('#3a4652')); u.position.set(0, y, .405); g.add(u);
		const led = new THREE.Mesh(new THREE.PlaneGeometry(.06, .04), new THREE.MeshBasicMaterial({ color: Math.random() > .3 ? '#3ee08f' : color }));
		led.position.set(.2, y, .418); g.add(led); leds.push(led);
	}
	return { g, leds };
}
function camion(color, pal) {
	const g = new THREE.Group();
	const carga = caja(2.3, 1.15, 1.05, mat(pal.arq === '#fbfcfd' ? '#ffffff' : '#c9d2da'), .06); carga.position.set(-.35, .95, 0); g.add(carga);
	const franja = caja(2.32, .18, 1.07, mat(color)); franja.position.set(-.35, .7, 0); g.add(franja);
	const cab = caja(.95, .95, 1.0, mat(color), .1); cab.position.set(1.3, .82, 0); g.add(cab);
	const vid = caja(.05, .38, .82, mat('#9ed4f5', { roughness: .2 })); vid.position.set(1.78, 1.02, 0); g.add(vid);
	const chasis = caja(3.4, .16, .9, mat('#3c4650')); chasis.position.set(.05, .38, 0); g.add(chasis);
	[[-1.05, .5], [-1.05, -.5], [1.25, .5], [1.25, -.5], [-.25, .5], [-.25, -.5]].forEach(([x, z]) => { const r = malla(new THREE.CylinderGeometry(.27, .27, .18, 14), mat('#22272d')); r.rotation.x = Math.PI / 2; r.position.set(x, .27, z); g.add(r); });
	return g;
}
function bote(color, pal) {
	const g = new THREE.Group();
	const forma = new THREE.Shape(); forma.moveTo(-1.6, -.55); forma.lineTo(1.1, -.55); forma.quadraticCurveTo(2.0, 0, 1.1, .55); forma.lineTo(-1.6, .55); forma.closePath();
	const casco = malla(new THREE.ExtrudeGeometry(forma, { depth: .55, bevelEnabled: true, bevelSize: .06, bevelThickness: .06, bevelSegments: 2 }), mat('#ffffff'));
	casco.rotation.x = -Math.PI / 2; casco.position.y = .15; g.add(casco);
	const franja = caja(2.7, .12, 1.14, mat(color)); franja.position.set(-.25, .55, 0); g.add(franja);
	const cab = caja(1.1, .7, .85, mat(pal.arq === '#fbfcfd' ? '#f2f5f8' : '#c9d2da'), .08); cab.position.set(-.5, 1.05, 0); g.add(cab);
	const vid = caja(.05, .26, .7, mat('#9ed4f5', { roughness: .2 })); vid.position.set(.07, 1.15, 0); g.add(vid);
	const techo = caja(1.25, .08, 1.0, mat(color), .03); techo.position.set(-.5, 1.44, 0); g.add(techo);
	return g;
}
function palets(colores, n = 3) {
	const g = new THREE.Group();
	for (let k = 0; k < n; k++) {
		const p = new THREE.Group();
		const base = caja(1, .14, 1, mat('#c49a6c')); base.position.y = .07; p.add(base);
		const alto = 1 + Math.floor(Math.random() * 3);
		for (let y = 0; y < alto; y++) for (let i = 0; i < 2; i++) for (let j = 0; j < 2; j++) { const b = caja(.44, .38, .44, mat(colores[(i + j + y + k) % colores.length]), .02); b.position.set(-.23 + i * .46, .34 + y * .4, -.23 + j * .46); p.add(b); }
		p.position.set((k - (n - 1) / 2) * 1.25, 0, 0); g.add(p);
	}
	return g;
}
function montacargas(color) {
	const g = new THREE.Group();
	const cuerpo = caja(1.0, .6, .75, mat(color), .08); cuerpo.position.set(0, .55, 0); g.add(cuerpo);
	const techo = caja(.9, .05, .7, mat('#2d3640')); techo.position.set(-.05, 1.55, 0); g.add(techo);
	[[-.4, .3], [-.4, -.3], [.3, .3], [.3, -.3]].forEach(([x, z]) => { const p = caja(.05, .9, .05, mat('#2d3640')); p.position.set(x, 1.1, z); g.add(p); });
	const mast = caja(.08, 1.5, .5, mat('#4b5560')); mast.position.set(.56, .8, 0); g.add(mast);
	const u1 = caja(.75, .05, .1, mat('#4b5560')); u1.position.set(.95, .2, .18); g.add(u1); const u2 = u1.clone(); u2.position.z = -.18; g.add(u2);
	[[-.3, .4], [-.3, -.4], [.35, .4], [.35, -.4]].forEach(([x, z]) => { const r = malla(new THREE.CylinderGeometry(.18, .18, .14, 12), mat('#22272d')); r.rotation.x = Math.PI / 2; r.position.set(x, .18, z); g.add(r); });
	return g;
}
function cultivo(n = 3) {
	const g = new THREE.Group();
	for (let k = 0; k < n; k++) {
		const cama = caja(.9, .3, 2.6, mat('#9a6b43'), .04); cama.position.set((k - (n - 1) / 2) * 1.25, .15, 0); g.add(cama);
		const tierra = caja(.8, .04, 2.5, mat('#5b3b22')); tierra.position.set(cama.position.x, .31, 0); g.add(tierra);
		for (let z = -1.05; z <= 1.05; z += .42) { const pl = malla(new THREE.SphereGeometry(.17 + Math.random() * .06, 8, 6), mat(['#4caf50', '#43a047', '#66bb6a'][k % 3])); pl.position.set(cama.position.x, .45, z); pl.scale.y = 1.2; g.add(pl); }
	}
	return g;
}
function botellas() {
	const g = new THREE.Group();
	for (let k = 0; k < 4; k++) {
		const c = new THREE.Group();
		const huacal = caja(.9, .35, .6, mat('#d62828'), .03); huacal.position.y = .18; c.add(huacal);
		for (let i = 0; i < 4; i++) for (let j = 0; j < 3; j++) { const b = malla(new THREE.CylinderGeometry(.05, .06, .32, 8), mat('#2a1a12', { roughness: .3 }), false); b.position.set(-.33 + i * .22, .47, -.18 + j * .18); c.add(b); }
		c.position.set((k % 2) * 1.0 - .5, Math.floor(k / 2) * .42, 0); g.add(c);
	}
	return g;
}
function planta(color) {
	const g = new THREE.Group();
	[-.7, .5].forEach((x, k) => { const t = malla(new THREE.CylinderGeometry(.45, .45, 1.6 + k * .4, 18), mat('#dfe5ea', { metalness: .3, roughness: .35 })); t.position.set(x, .8 + k * .2, 0); g.add(t); const tapa = malla(new THREE.SphereGeometry(.45, 18, 8, 0, TAU, 0, Math.PI / 2), mat(color)); tapa.position.set(x, 1.6 + k * .4, 0); g.add(tapa); });
	const tubo = malla(new THREE.CylinderGeometry(.07, .07, 1.3, 8), mat('#8a96a3')); tubo.rotation.z = Math.PI / 2; tubo.position.set(-.1, 1.3, 0); g.add(tubo);
	return g;
}
function mostrador(color) {
	const g = new THREE.Group();
	const m = caja(2.2, .95, .7, mat(color), .06); m.position.y = .48; g.add(m);
	const top = caja(2.3, .06, .8, mat('#ffffff'), .03); top.position.y = .98; g.add(top);
	const reg = caja(.4, .3, .35, mat('#2d3640'), .04); reg.position.set(.6, 1.16, 0); g.add(reg);
	const carro = new THREE.Group();
	const cesta = caja(.7, .45, .5, mat('#9aa6b2', { metalness: .4, roughness: .4 }), .03); cesta.position.y = .65; carro.add(cesta);
	[[-.28, .2], [-.28, -.2], [.28, .2], [.28, -.2]].forEach(([x, z]) => { const r = malla(new THREE.SphereGeometry(.07, 8, 6), mat('#22272d')); r.position.set(x, .08, z); carro.add(r); });
	const pal = caja(.05, .5, .05, mat('#9aa6b2')); pal.position.set(-.38, .65, 0); carro.add(pal);
	for (let i = 0; i < 3; i++) { const b = caja(.2, .2, .2, mat(['#f2994a', '#56ccf2', '#6fcf97'][i])); b.position.set(-.15 + i * .17, .95, 0); carro.add(b); }
	carro.position.set(-1.6, 0, 1.1); g.add(carro);
	return g;
}
function tableroKanban() {
	const g = new THREE.Group();
	const t = caja(2.2, 1.2, .06, mat('#ffffff'), .03); t.position.y = 1.55; g.add(t);
	const cols = ['#f2c94c', '#56ccf2', '#6fcf97'];
	cols.forEach((c, i) => { for (let k = 0; k < 3 - i % 2; k++) { const n = caja(.3, .24, .02, mat(c)); n.position.set(-.7 + i * .7 + (k % 2) * .05, 1.85 - k * .32, .045); n.rotation.z = (Math.random() - .5) * .15; g.add(n); } });
	return g;
}
function bancoTaller(color) {
	const g = new THREE.Group();
	const top = caja(2, .1, .8, mat('#a7774d'), .02); top.position.y = .9; g.add(top);
	[[-.9, -.3], [.9, -.3], [-.9, .3], [.9, .3]].forEach(([x, z]) => { const l = caja(.08, .88, .08, mat('#5b6670')); l.position.set(x, .44, z); g.add(l); });
	const tb = caja(.6, .32, .32, mat(color), .04); tb.position.set(-.5, 1.12, 0); g.add(tb);
	const llave = new THREE.Mesh(new THREE.TorusGeometry(.13, .035, 6, 14, Math.PI * 1.6), mat('#9aa6b2', { metalness: .6, roughness: .3 })); llave.position.set(.4, .97, 0); llave.rotation.x = Math.PI / 2; g.add(llave);
	const panel = caja(2, 1.1, .05, mat('#d9dee3')); panel.position.set(0, 1.7, -.38); g.add(panel);
	return g;
}
function impresora() { const g = new THREE.Group(); const c = caja(.6, .35, .5, mat('#e8ecef'), .05); c.position.y = .95; g.add(c); const p = caja(.4, .02, .3, mat('#ffffff')); p.position.set(0, 1.14, .1); g.add(p); const m = caja(.7, .76, .6, mat('#9aa6b2')); m.position.y = .38; g.add(m); return g; }
function sofa(color) {
	const g = new THREE.Group();
	const b = caja(1.9, .4, .8, mat(color), .1); b.position.y = .3; g.add(b);
	const r = caja(1.9, .6, .22, mat(color), .1); r.position.set(0, .7, -.3); g.add(r);
	[-1, 1].forEach((s) => { const a = caja(.22, .55, .8, mat(color), .08); a.position.set(s * .95, .45, 0); g.add(a); });
	return g;
}
function conos() { const g = new THREE.Group(); for (let k = 0; k < 3; k++) { const c = malla(new THREE.ConeGeometry(.2, .55, 12), mat('#ff8a3d')); c.position.set(-1 + k * .9, .28, .6 + (k % 2) * .4); g.add(c); const f = malla(new THREE.CylinderGeometry(.16, .17, .08, 12), mat('#ffffff')); f.position.set(c.position.x, .3, c.position.z); g.add(f); } return g; }
function andamio() {
	const g = new THREE.Group(), m = mat('#f2b134', { metalness: .3, roughness: .5 });
	for (let i = 0; i < 3; i++) for (let j = 0; j < 2; j++) { const p = caja(.06, 2.2, .06, m); p.position.set(-1.2 + i * 1.2, 1.1, -.9 + j * .9); g.add(p); }
	[.7, 1.5].forEach((y) => { const t = caja(2.6, .06, 1.0, mat('#c7a27a')); t.position.set(0, y, -.45); g.add(t); });
	return g;
}
function arbolito(pal) {
	const g = new THREE.Group();
	const t = malla(new THREE.CylinderGeometry(.12, .16, .9, 8), mat('#8a6143')); t.position.y = .45; g.add(t);
	const c1 = malla(new THREE.SphereGeometry(.75, 12, 10), mat(esOscuro() ? '#2f6b4f' : '#6cc59a')); c1.position.y = 1.4; c1.scale.y = 1.1; g.add(c1);
	const c2 = malla(new THREE.SphereGeometry(.5, 10, 8), mat(esOscuro() ? '#3b7d5c' : '#86d4ad')); c2.position.set(.3, 1.85, .1); g.add(c2);
	return g;
}

/* Qué hay en cada sala según el ícono del subproceso */
function tipoSala(icono) {
	const i = String(icono || '');
	const reglas = [[/ship|anchor|water(?!-)/, 'bote'], [/stopwatch|clock/, 'muelle'], [/truck|bus|route/, 'camion'], [/dolly|boxes|pallet|warehouse/, 'bodega'], [/seedling|leaf|tractor|wheat/, 'cultivo'], [/bottle/, 'bebidas'], [/industry|flask|oil/, 'planta'], [/cart|bag|store/, 'compras'], [/diagram|tasks|list-check|kanban/, 'kanban'], [/book|graduation/, 'biblioteca'], [/server|database|user-shield|shield|network|microchip/, 'servidores'], [/screwdriver|wrench|tools|hammer/, 'taller'], [/gauge|chart|pie/, 'indicadores'], [/file-excel|file-lines|print/, 'reportes'], [/headset/, 'mesa'], [/helmet|hard-hat/, 'obra']];
	for (const [re, t] of reglas) if (re.test(i)) return t;
	return 'oficina';
}

/* ── La ciudad ────────────────────────────────────────────────────────────── */
export function montarCiudad(host, arbol, opciones = {}) {
	const abrir = opciones.abrir || (() => {});
	let pal = esOscuro() ? PALETAS.oscuro : PALETAS.claro;
	const lento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	const lienzoEl = document.createElement('canvas'); lienzoEl.className = 'c3-lienzo';
	host.appendChild(lienzoEl);
	const capa = document.createElement('div'); capa.className = 'c3-capa'; host.appendChild(capa);
	const tip = document.createElement('div'); tip.className = 'c3-tip'; tip.hidden = true; host.appendChild(tip);

	const renderer = new THREE.WebGLRenderer({ canvas: lienzoEl, antialias: true, alpha: false, powerPreference: 'high-performance' });
	renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
	renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;
	const escena = new THREE.Scene();
	escena.background = new THREE.Color(pal.fondo);
	escena.fog = new THREE.Fog(pal.fondo, 140, 260);

	const camara = new THREE.OrthographicCamera(-1, 1, 1, -1, -500, 1000);
	const ANG_AZ = .3, ANG_EL = .66; // ~29° de lado y ~35° de elevación
	const CENTRO = new THREE.Vector3(0, 0, 1.5);
	const dirCam = new THREE.Vector3(Math.sin(ANG_AZ) * Math.cos(ANG_EL), Math.sin(ANG_EL), Math.cos(ANG_AZ) * Math.cos(ANG_EL));
	camara.position.copy(CENTRO).addScaledVector(dirCam, 120);
	camara.lookAt(CENTRO);

	const hemi = new THREE.HemisphereLight('#ffffff', '#b7c4bf', pal.hemi); escena.add(hemi);
	const amb = new THREE.AmbientLight('#ffffff', pal.amb); escena.add(amb);
	const sol = new THREE.DirectionalLight('#fff6ea', pal.sol);
	sol.position.set(28, 55, 32); sol.castShadow = true;
	sol.shadow.mapSize.set(2048, 2048); sol.shadow.bias = -.0006; sol.shadow.normalBias = .03; sol.shadow.radius = 4;
	Object.assign(sol.shadow.camera, { left: -55, right: 55, top: 40, bottom: -40, near: 1, far: 160 });
	escena.add(sol);

	const controles = new MapControls(camara, renderer.domElement);
	controles.target.copy(CENTRO);
	controles.enableDamping = true; controles.dampingFactor = .09;
	controles.screenSpacePanning = false;
	controles.minPolarAngle = .55; controles.maxPolarAngle = 1.12;
	controles.minAzimuthAngle = -1.1; controles.maxAzimuthAngle = 1.4;
	controles.zoomToCursor = true;

	const animables = []; // funciones (t, dt) => void
	const gente = [];
	const pickables = [];
	const etiquetas = [];
	const edificios = [];
	const entrada = [];

	/* Suelo y agua */
	const suelo = new THREE.Group(); escena.add(suelo);
	const agua = new THREE.Mesh(new THREE.PlaneGeometry(400, 400), new THREE.MeshStandardMaterial({ color: pal.agua, roughness: .35, metalness: .05 }));
	agua.rotation.x = -Math.PI / 2; agua.position.y = -.9; agua.receiveShadow = true; suelo.add(agua);
	// La losa, la orilla y las calles se arman al final (construirSuelo) con el tamaño real de lo que hay encima.

	/* Estructura del árbol */
	const macros = {}; (arbol.hijos || []).forEach((m) => { macros[m.id.replace(/^m-/, '')] = m; });
	const doms = (k) => (macros[k] ? macros[k].hijos : []);
	const subs = (d) => (d.hijos || []);
	const nAct = (d) => subs(d).reduce((s, a) => s + (a.hijos || []).length, 0);

	/* Una sala (subproceso) */
	function sala(dom, area, w, d, alto) {
		const g = new THREE.Group();
		const color = area.color || dom.color;
		const piso = new THREE.MeshStandardMaterial({ color: mezcla(color, esOscuro() ? '#1a2633' : '#ffffff', esOscuro() ? .55 : .86), roughness: .9, emissive: color, emissiveIntensity: 0 });
		const pisoM = malla(new RoundedBoxGeometry(w - .1, .22, d - .1, 2, .06), piso); pisoM.position.y = .11; g.add(pisoM);
		const muroMat = mat(pal.muro), tr = .2;
		const fondo = caja(w, alto, tr, muroMat); fondo.position.set(0, alto / 2 + .2, -d / 2 + tr / 2); g.add(fondo);
		const franja = caja(w, .16, tr + .02, mat(color)); franja.position.set(0, alto + .2, -d / 2 + tr / 2); g.add(franja);
		[-1, 1].forEach((s) => {
			const alt = caja(tr, alto, d * .55, muroMat); alt.position.set(s * (w / 2 - tr / 2), alto / 2 + .2, -d / 2 + d * .275); g.add(alt);
			const baja = caja(tr, .55, d * .45, muroMat); baja.position.set(s * (w / 2 - tr / 2), .48, d / 2 - d * .225); g.add(baja);
		});
		// Cuadro con el ícono del subproceso en la pared del fondo
		const cuadro = new THREE.Mesh(new THREE.PlaneGeometry(.9, .9), new THREE.MeshStandardMaterial({ map: texturaIcono(area.icono || dom.icono, color), roughness: .6 }));
		cuadro.position.set(-w / 2 + .85, alto * .62 + .2, -d / 2 + tr + .01); g.add(cuadro);

		const tipo = area.pronto ? 'obra' : tipoSala(area.icono);
		const contenido = new THREE.Group(); g.add(contenido);
		const camisa = () => CAMISAS[Math.floor(Math.random() * CAMISAS.length)];
		const sumar = (obj, x, y, z, ry = 0) => { obj.position.set(x, y, z); obj.rotation.y = ry; contenido.add(obj); return obj; };
		const caminante = (x, z, ry, pose = 'parado', ops = {}) => { const p = persona(pal, camisa(), Object.assign({ pose }, ops)); p.g.position.set(x, .22, z); p.g.rotation.y = ry; p.rotY = ry; contenido.add(p.g); gente.push(p); return p; };
		const nPers = Math.max(1, Math.min(3, Math.ceil((area.hijos || []).length / 4)));
		const desk = (x, z, mira) => { const q = puesto(pal, color, camisa(), x, z, mira); q.g.position.y = .22; contenido.add(q.g); gente.push(...q.gente); };

		switch (tipo) {
			case 'bote': {
				const canal = new THREE.Mesh(new THREE.BoxGeometry(w - .7, .1, d * .5), new THREE.MeshStandardMaterial({ color: pal.agua, roughness: .25, emissive: pal.agua, emissiveIntensity: .1 }));
				canal.position.set(0, .24, -.1); contenido.add(canal);
				const b = bote(color, pal); b.scale.setScalar(.8); sumar(b, -.3, .2, -.1);
				animables.push((t) => { b.position.y = .2 + Math.sin(t * 1.6) * .05; b.rotation.z = Math.sin(t * 1.2) * .03; });
				caminante(w / 2 - .9, d / 2 - .8, -.6, 'habla');
				break;
			}
			case 'camion': { const c = camion(color, pal); c.scale.setScalar(.78); sumar(c, -.2, .22, -.45); caminante(w / 2 - 1, d / 2 - .8, -.4, 'habla'); if (nPers > 1) caminante(-w / 2 + .9, d / 2 - .9, .6); break; }
			case 'muelle': { sumar(palets([color, '#f2994a', '#56ccf2'], 2), -.8, .22, -.9); const m = montacargas('#f2c94c'); m.scale.setScalar(.85); sumar(m, 1.2, .22, .5, -.4); animables.push((t) => { m.position.x = 1.2 + Math.sin(t * .6) * .5; }); caminante(-w / 2 + .9, d / 2 - .7, .4, 'habla', { casco: true }); break; }
			case 'bodega': { sumar(palets([color, '#f2994a', '#56ccf2', '#6fcf97'], 3), 0, .22, -1.1); const m = montacargas('#f2c94c'); m.scale.setScalar(.8); sumar(m, -1.2, .22, .9, .3); caminante(1.3, d / 2 - .8, -.5, 'habla', { casco: true }); if (nPers > 2) caminante(-.2, d / 2 - .6, .2, 'parado', { casco: true }); break; }
			case 'cultivo': { const c = cultivo(w > 5 ? 3 : 2); c.scale.set(1, 1, .7); sumar(c, 0, .22, -.5); caminante(w / 2 - .7, d / 2 - .7, -.5, 'habla', { casco: false }); break; }
			case 'bebidas': { sumar(botellas(), -.8, .22, -1); sumar(estante(['#d62828', '#f77f00', '#2a1a12'], 1.6, 1.7), 1.2, .22, -1.6); caminante(.6, .6, -.4, 'habla'); break; }
			case 'planta': { sumar(planta(color), -.4, .22, -.9); caminante(1.2, .8, -.6, 'parado', { casco: true }); break; }
			case 'compras': { sumar(mostrador(color), .3, .22, -.9); caminante(.3, -1.6 + 1.0, 0, 'parado'); caminante(-1.2, .9, .8, 'habla'); break; }
			case 'kanban': { sumar(tableroKanban(), 0, .22, -d / 2 + .3); const m = escritorio(pal, color, false); sumar(m, 0, .22, .3); caminante(-.9, .3, .9, 'habla'); caminante(.9, .4, -.9, 'parado'); break; }
			case 'biblioteca': { sumar(estante(['#2f80ed', '#eb5757', '#27ae60', '#f2c94c', '#9b51e0']), -.6, .22, -d / 2 + .5); sumar(sofa(mezcla(color, '#ffffff', .2).getStyle()), .9, .22, .5, -Math.PI / 2 + .3); caminante(.4, .3, .4, 'parado'); break; }
			case 'servidores': { [-1, 0, 1].slice(0, w > 4.5 ? 3 : 2).forEach((k) => { const r = rack(color); sumar(r.g, k * .85, .22, -d / 2 + .7); animables.push((t) => r.leds.forEach((l, i) => { l.visible = Math.sin(t * (3 + i) + i * 7 + k) > -.4; })); }); desk(w / 2 - 1.2, .8, -1); break; }
			case 'taller': { sumar(bancoTaller(color), 0, .22, -d / 2 + .8); caminante(.2, .3, Math.PI * .85, 'habla', { casco: true }); break; }
			case 'indicadores': {
				const pan = new THREE.Mesh(new THREE.PlaneGeometry(2.6, 1.42), new THREE.MeshStandardMaterial({ map: texturaGrafico(color), emissive: '#ffffff', emissiveMap: texturaGrafico(color), emissiveIntensity: .45, roughness: .5 }));
				pan.position.set(.3, alto * .58 + .2, -d / 2 + .22); contenido.add(pan);
				sumar(sofa(mezcla(color, '#ffffff', .25).getStyle()), .3, .22, .6, Math.PI); caminante(-1.3, .1, .6, 'habla'); break;
			}
			case 'reportes': { desk(-.7, -.2, 1); sumar(impresora(), 1.3, .22, -1.2); if (nPers > 1) caminante(1.2, .6, -.6, 'parado'); break; }
			case 'mesa': { desk(-.8, -.4, 1); desk(.9, .5, -1); break; }
			case 'obra': {
				sumar(andamio(), 0, .22, -.6); sumar(conos(), 0, .22, 0);
				const cinta = caja(w - .8, .08, .05, mat('#f2c94c')); cinta.position.set(0, .9, d / 2 - .25); contenido.add(cinta);
				caminante(1.1, .9, -.5, 'habla', { casco: true });
				break;
			}
			default: { desk(-.8, -.6, 1); if (nPers > 1) desk(.9, .4, -1); if (w > 5 && nPers > 2) caminante(1.6, -1, -.3, 'habla'); }
		}
		const ref = { proc: dom.id, area: area.id, nombre: area.nombre, tipo: 'Subproceso', color, pronto: area.pronto, desc: area.descripcion, n: (area.hijos || []).length, padre: dom.nombre, icono: area.icono };
		g.traverse((o) => { if (o.isMesh) { o.userData.ref = ref; pickables.push(o); } });
		g.userData = { ref, piso, sala: true };
		return g;
	}

	/* Un edificio (proceso) con sus salas en fila */
	function edificio(dom, x, z, opciones = {}) {
		const w = opciones.ancho || 4.8, d = opciones.fondo || 4.6, alto = opciones.alto || 2.4;
		const lista = subs(dom).length ? subs(dom) : [{ id: dom.id + '-x', nombre: dom.nombre, icono: dom.icono, color: dom.color, hijos: [] }];
		const total = lista.length * w;
		const g = new THREE.Group(); g.position.set(x, 0, z);
		const base = caja(total + 1.0, .5, d + 1.4, mat(pal.arq), .18); base.position.y = .25; g.add(base);
		const borde = caja(total + 1.04, .1, d + 1.44, mat(dom.color)); borde.position.y = .06; g.add(borde);
		const salas = [];
		lista.forEach((a, i) => { const s = sala(dom, a, w, d, alto); s.position.set(-total / 2 + w / 2 + i * w, .5, -.2); g.add(s); salas.push(s); });
		const refE = { proc: dom.id, nombre: dom.nombre, tipo: 'Proceso', color: dom.color, desc: dom.descripcion, n: nAct(dom), subs: subs(dom).filter((a) => !a.pronto).length, icono: dom.icono };
		[base, borde].forEach((m) => { m.userData.ref = refE; pickables.push(m); });
		escena.add(g);
		const e = { dom, g, salas, ancho: total + 1, alto, fondo: d, ref: refE, y0: 0, foco: 0 };
		edificios.push(e);
		etiqueta({ html: `<span class="c3-et__ico" style="--c:${dom.color}"><i class="${esc(dom.icono)}"></i></span><span><b>${esc(dom.corto || dom.nombre)}</b><small>${refE.subs} ${refE.subs === 1 ? 'subproceso' : 'subprocesos'} · ${refE.n} actividades</small></span>`, pos: () => new THREE.Vector3(x, alto + 2.0 + g.position.y, z - d / 2), prioridad: 3, clase: 'c3-et--edif', ref: refE });
		salas.forEach((s) => { const r = s.userData.ref; const wp = new THREE.Vector3(); etiqueta({ html: `<i class="${esc(r.icono)}" style="color:${r.color}"></i> ${esc(r.nombre)}${r.pronto ? ' <em>pronto</em>' : ''}`, pos: () => s.getWorldPosition(wp).add(new THREE.Vector3(0, .9, d / 2 - .2)), prioridad: 1, clase: 'c3-et--sala', ref: r, zoom: 1.35 }); });
		return e;
	}

	/* Islas de clientes con holograma y cinta */
	function islas(dom, x0, zs) {
		const lista = subs(dom).filter((a) => !a.pronto);
		const g = new THREE.Group(); escena.add(g);
		const centros = [];
		lista.forEach((a, i) => {
			const z = zs[0] + i * (zs[1]);
			const isla = new THREE.Group(); isla.position.set(x0, 0, z); g.add(isla);
			const cuerpo = malla(new THREE.CylinderGeometry(2.6, 2.3, 1.2, 40), mat(pal.arq)); cuerpo.position.y = -.35; isla.add(cuerpo);
			const aro = malla(new THREE.TorusGeometry(2.45, .08, 8, 48), mat(a.color)); aro.rotation.x = Math.PI / 2; aro.position.y = .26; isla.add(aro);
			const tapa = malla(new THREE.CylinderGeometry(2.45, 2.45, .06, 40), mat(mezcla(a.color, '#ffffff', esOscuro() ? .6 : .88).getStyle())); tapa.position.y = .27; isla.add(tapa);
			const pedestal = malla(new THREE.CylinderGeometry(.5, .7, .3, 24), mat('#dfe6ec')); pedestal.position.y = .45; isla.add(pedestal);
			const haz = new THREE.Mesh(new THREE.CylinderGeometry(.45, 1.2, 1.4, 24, 1, true), new THREE.MeshBasicMaterial({ color: a.color, transparent: true, opacity: .12, side: THREE.DoubleSide, depthWrite: false }));
			haz.position.y = 1.2; isla.add(haz);
			const holo = new THREE.Mesh(new THREE.PlaneGeometry(3.3, 4.33), new THREE.MeshBasicMaterial({ map: texturaHolograma(a.icono, a.nombre, a.color), transparent: true, opacity: 1, side: THREE.DoubleSide, depthWrite: false, toneMapped: false }));
			holo.position.y = 3.4; isla.add(holo);
			const p1 = persona(pal, CAMISAS[i * 3 % CAMISAS.length], { pose: 'habla' }); p1.g.position.set(1.3, .3, 1.0); p1.rotY = -.8; isla.add(p1.g); gente.push(p1);
			animables.push((t) => { holo.position.y = 3.4 + Math.sin(t * 1.4 + i) * .14; const az = controles.getAzimuthalAngle(); holo.rotation.y = az; haz.material.opacity = .1 + Math.sin(t * 2 + i) * .04; });
			const ref = { proc: dom.id, area: a.id, nombre: a.nombre, tipo: 'Cliente', color: a.color, desc: a.descripcion, n: (a.hijos || []).length, padre: dom.nombre, icono: a.icono };
			isla.traverse((o) => { if (o.isMesh) { o.userData.ref = ref; pickables.push(o); } });
			etiqueta({ html: `<i class="${esc(a.icono)}" style="color:${a.color}"></i> ${esc(a.nombre)}`, pos: () => new THREE.Vector3(x0, -.2, z + 2.7), prioridad: 2, clase: 'c3-et--isla', ref });
			centros.push(new THREE.Vector3(x0, .45, z));
			entrada.push({ isla, ref });
		});
		etiqueta({ html: `<span class="c3-et__ico" style="--c:${dom.color}"><i class="${esc(dom.icono)}"></i></span><span><b>${esc(dom.corto || dom.nombre)}</b><small>${lista.length} ${lista.length === 1 ? 'cliente' : 'clientes'} · necesidades que entran</small></span>`, pos: () => new THREE.Vector3(x0, 7.6, zs[0] - 1.5), prioridad: 3, clase: 'c3-et--edif', ref: { proc: dom.id, nombre: dom.nombre, tipo: 'Proceso', color: dom.color, desc: dom.descripcion } });
		return centros;
	}

	/* Cintas transportadoras */
	const texCinta = texturaCinta(esOscuro());
	const cintas = [];
	function tramo(a, b, ancho = 1.3) {
		const dx = b.x - a.x, dz = b.z - a.z, L = Math.hypot(dx, dz), ang = Math.atan2(-dz, dx);
		const g = new THREE.Group(); g.position.set((a.x + b.x) / 2, 0, (a.z + b.z) / 2); g.rotation.y = ang; escena.add(g);
		const cuerpo = caja(L + ancho, .34, ancho + .24, mat(pal.cintaLado), .08); cuerpo.position.y = .25; g.add(cuerpo);
		const t = texCinta.clone(); t.needsUpdate = true; t.repeat.set((L + ancho) / 1.3, 1);
		const sup = new THREE.Mesh(new THREE.PlaneGeometry(L + ancho, ancho), new THREE.MeshStandardMaterial({ map: t, roughness: .7 }));
		sup.rotation.x = -Math.PI / 2; sup.position.y = .43; sup.receiveShadow = true; g.add(sup);
		cintas.push(t);
		return g;
	}
	function ruta(puntos) { const c = new THREE.CurvePath(); for (let i = 1; i < puntos.length; i++) c.add(new THREE.LineCurve3(puntos[i - 1], puntos[i])); return c; }
	const viajeros = [];
	function viajero(camino, u0, vel, tipo, color) {
		let obj;
		if (tipo === 'persona') { const p = persona(pal, color, { pose: 'parado' }); p.g.scale.setScalar(.9); obj = p.g; gente.push(p); }
		else { obj = new THREE.Group(); const c = caja(.62, .5, .62, mat(color), .06); c.position.y = .25; obj.add(c); const cin = caja(.64, .08, .14, mat('#ffffff')); cin.position.y = .36; obj.add(cin); }
		escena.add(obj);
		viajeros.push({ obj, camino, u: u0, vel: vel / camino.getLength() });
	}

	/* ── Distribución ── */
	const misionales = doms('misionales');
	const domClientes = misionales.find((d) => /clientes/.test(d.id));
	const domsMis = misionales.filter((d) => d !== domClientes);
	const ZMIS = -1.2, ZBELT = 3.6;

	/*
	 * Ancho de la ciudad: el de la fila más larga (frente o atrás en una sola línea, o la fila
	 * central con islas y plaza), entre 66 y 100. Todas las filas se reparten en ese mismo ancho,
	 * así el conjunto queda como un rectángulo parejo y nada sobresale ni queda suelto.
	 */
	const salaDe = (fila) => (fila === 'atras' ? 5 : 4.6);
	const anchoDe = (d, fila) => Math.max(1, subs(d).length) * salaDe(fila) + 1;
	const anchoNatural = (lista, fila) => lista.reduce((s, d) => s + anchoDe(d, fila), 0) + Math.max(0, lista.length - 1) * 2.4;
	const anchoSalaMis = 5.6;
	const anchoMis = domsMis.reduce((s, d) => s + Math.max(1, subs(d).length) * anchoSalaMis + 1, 0) + Math.max(0, domsMis.length - 1) * 2.5;
	const atras = [...doms('estrategicos'), ...doms('plataforma')];
	const apoyo = doms('apoyo');
	const ANCHO = Math.min(100, Math.max(66, anchoMis + (domClientes ? 32 : 20), anchoNatural(apoyo, 'frente') + 4, anchoNatural(atras, 'atras') + 4));
	const X0 = -ANCHO / 2, X1 = ANCHO / 2, CX = 0, ANCHO_UTIL = ANCHO;

	// Fila central: procesos misionales, centrados entre el colector de la cinta y la plaza
	const xCol = X0 + 10.5, xPlaza = X1 - 4.2;
	let xm = (xCol + 4 + xPlaza - 5) / 2 - anchoMis / 2;
	domsMis.forEach((d) => { const n = Math.max(1, subs(d).length); const total = n * anchoSalaMis + 1; edificio(d, xm + total / 2, ZMIS, { ancho: anchoSalaMis, fondo: 4.8 }); xm += total + 2.5; });

	// Clientes: islas a la izquierda
	let centrosIslas = [];
	if (domClientes) {
		const n = subs(domClientes).filter((a) => !a.pronto).length;
		const paso = 6.2, z0 = ZMIS - (n - 1) * paso / 2 - 1.5;
		centrosIslas = islas(domClientes, X0 + 3, [z0, paso]);
	}

	// Cinta: islas → colector → frente de los misionales → cliente satisfecho
	const pBelt = (x, z) => new THREE.Vector3(x, .45, z);
	centrosIslas.forEach((c) => tramo(pBelt(c.x + 2.4, c.z), pBelt(xCol, c.z)));
	if (centrosIslas.length) tramo(pBelt(xCol, Math.min(...centrosIslas.map((c) => c.z))), pBelt(xCol, ZBELT));
	tramo(pBelt(centrosIslas.length ? xCol : X0 + 4, ZBELT), pBelt(xPlaza - 3, ZBELT), 1.5);

	// Calles alrededor de la fila central
	const ZCALLE_FRENTE = 10.2, ZCALLE_ATRAS = -8.6, XCALLE_IZQ = xCol + 6.4, XCALLE_DER = Math.min(xPlaza + 5.9, X1 + 2.2);

	// Plaza «Cliente satisfecho»
	const plaza = new THREE.Group(); plaza.position.set(xPlaza, 0, ZBELT - 1.2); escena.add(plaza);
	const pz = malla(new THREE.CylinderGeometry(3.6, 3.8, .45, 48), mat(pal.arq)); pz.position.y = .22; plaza.add(pz);
	const pzAro = malla(new THREE.TorusGeometry(3.6, .09, 8, 60), mat('#0b8a5a')); pzAro.rotation.x = Math.PI / 2; pzAro.position.y = .46; plaza.add(pzAro);
	const podio = malla(new THREE.CylinderGeometry(.8, .95, .7, 24), mat('#0b8a5a')); podio.position.y = .8; plaza.add(podio);
	const estrella = new THREE.Mesh(new THREE.OctahedronGeometry(.7, 0), new THREE.MeshStandardMaterial({ color: '#f2c94c', emissive: '#f2a900', emissiveIntensity: .5, metalness: .3, roughness: .3 }));
	estrella.position.y = 2.2; estrella.castShadow = true; plaza.add(estrella);
	animables.push((t) => { estrella.rotation.y = t * 1.2; estrella.position.y = 2.2 + Math.sin(t * 2) * .15; });
	[[-1.8, 1.4], [1.9, 1.2], [-.4, 2.4]].forEach(([x, z], i) => { const p = persona(pal, CAMISAS[(i * 4 + 1) % CAMISAS.length], { pose: 'celebra' }); p.g.position.set(x, .45, z); p.baseY = .45; p.g.rotation.y = -.3; plaza.add(p.g); gente.push(p); });
	const refPlaza = { tipo: 'Resultado', nombre: 'Cliente satisfecho', color: '#0b8a5a', desc: 'El servicio entregado y medido: aquí termina la cadena de valor.' };
	plaza.traverse((o) => { if (o.isMesh) { o.userData.ref = refPlaza; pickables.push(o); } });
	etiqueta({ html: '<span class="c3-et__ico" style="--c:#0b8a5a"><i class="fas fa-face-smile"></i></span><span><b>Cliente satisfecho</b><small>Servicio entregado y medido</small></span>', pos: () => new THREE.Vector3(xPlaza, 4.6, ZBELT - 1.2), prioridad: 3, clase: 'c3-et--edif c3-et--meta', ref: refPlaza });

	/*
	 * Filas de atrás (estratégicos y plataforma, en alto) y del frente (apoyo).
	 * Se reparten a lo ancho de la fila central (islas → plaza) con espacios parejos;
	 * si una fila no cabe se parte en dos líneas equilibradas, así ningún edificio
	 * queda colgando fuera de la losa ni aislado en una esquina.
	 */
	function lineas(lista, fila) {
		const ws = lista.map((d) => anchoDe(d, fila));
		const suma = (a, b) => ws.slice(a, b).reduce((s, w) => s + w, 0) + Math.max(0, b - a - 1) * 2.4;
		if (!lista.length) return [];
		if (suma(0, lista.length) <= ANCHO_UTIL || lista.length < 2) return [lista];
		// Corte que deja las dos líneas lo más parejas posible (se conserva el orden)
		let mejor = 1, peor = Infinity;
		for (let k = 1; k < lista.length; k++) { const m = Math.max(suma(0, k), suma(k, lista.length)); if (m < peor) { peor = m; mejor = k; } }
		return [lista.slice(0, mejor), ...lineas(lista.slice(mejor), fila)];
	}
	function ubicarLinea(lista, fila, z, y0, opciones) {
		const ws = lista.map((d) => anchoDe(d, fila)), suma = ws.reduce((s, w) => s + w, 0);
		// Espacio parejo entre edificios: más aire si sobra ancho, nunca menos de 2,4 ni más de 7
		const hueco = lista.length > 1 ? Math.min(9, Math.max(2.4, (ANCHO_UTIL - 4 - suma) / (lista.length - 1))) : 0;
		let x = CX - (suma + hueco * (lista.length - 1)) / 2;
		lista.forEach((d, i) => {
			const e = edificio(d, x + ws[i] / 2, z, Object.assign({ ancho: salaDe(fila) }, opciones(d)));
			if (y0) { e.g.position.y = y0; e.y0 = y0; }
			x += ws[i] + hueco;
		});
		return suma + hueco * (lista.length - 1);
	}
	const PASO_FILA = 10.4;

	// Atrás (en alto, sobre una terraza)
	const lineasAtras = lineas(atras, 'atras');
	const ZATRAS = -16.2;
	let anchoTerraza = 30;
	lineasAtras.forEach((l, i) => { const w = ubicarLinea(l, 'atras', ZATRAS - i * PASO_FILA, 1.0, (d) => ({ fondo: 4.6, alto: /analitica|estrat/.test(d.id) ? 3.2 : 2.6 })); anchoTerraza = Math.max(anchoTerraza, w + 6); });
	const ZATRAS_FIN = ZATRAS - (Math.max(1, lineasAtras.length) - 1) * PASO_FILA;
	if (lineasAtras.length) {
		const fondoT = 9.2 + (lineasAtras.length - 1) * PASO_FILA;
		const terraza = caja(anchoTerraza, 1.0, fondoT, mat(pal.borde), .3); terraza.position.set(CX, .5, (ZATRAS + ZATRAS_FIN) / 2 - .3); terraza.castShadow = false; escena.add(terraza);
		const escalon = caja(8, .5, 1.6, mat(pal.borde), .15); escalon.position.set(CX, .25, ZATRAS + 5.0); escalon.castShadow = false; escena.add(escalon);
	}

	// Frente: procesos de apoyo
	const lineasFrente = lineas(apoyo, 'frente');
	const ZFRENTE = 16.4;
	lineasFrente.forEach((l, i) => ubicarLinea(l, 'frente', ZFRENTE + i * PASO_FILA, 0, () => ({ fondo: 4.4 })));
	const ZFRENTE_FIN = ZFRENTE + (Math.max(1, lineasFrente.length) - 1) * PASO_FILA;

	// Límites reales de lo construido → losa, orilla, calles y árboles a la medida
	const BX0 = Math.min(X0 - 2, CX - anchoTerraza / 2) - 3, BX1 = Math.max(X1 + 2, CX + anchoTerraza / 2) + 3;
	const BZ0 = ZATRAS_FIN - 6.5, BZ1 = ZFRENTE_FIN + 5.5;
	(function construirSuelo() {
		const w = BX1 - BX0, d = BZ1 - BZ0, cx = (BX0 + BX1) / 2, cz = (BZ0 + BZ1) / 2;
		const losa = caja(w, 1.4, d, mat(pal.suelo), .6); losa.position.set(cx, -.7, cz); losa.castShadow = false; suelo.add(losa);
		const orilla = caja(w + .6, .5, d + .6, mat(pal.borde), .25); orilla.position.set(cx, -1.1, cz); orilla.castShadow = false; suelo.add(orilla);
		const calle = (x0, x1, z0, z1) => { const c = caja(x1 - x0, .06, z1 - z0, mat(pal.calle)); c.position.set((x0 + x1) / 2, .03, (z0 + z1) / 2); c.castShadow = false; suelo.add(c); };
		calle(BX0 + 1.5, BX1 - 1.5, ZCALLE_FRENTE - 1.2, ZCALLE_FRENTE + 1.2);                 // avenida del frente
		calle(XCALLE_IZQ - 2, XCALLE_DER + 2, ZCALLE_ATRAS - 1.1, ZCALLE_ATRAS + 1.1);        // calle de atrás
		calle(XCALLE_IZQ - 1.1, XCALLE_IZQ + 1.1, ZCALLE_ATRAS, ZCALLE_FRENTE);               // laterales
		calle(XCALLE_DER - 1.1, XCALLE_DER + 1.1, ZCALLE_ATRAS, ZCALLE_FRENTE);
		for (let x = BX0 + 3; x < BX1 - 2; x += 3.2) { const l = caja(1.4, .02, .14, mat(pal.linea)); l.position.set(x, .07, ZCALLE_FRENTE); l.castShadow = false; suelo.add(l); }
	})();

	// Árboles en las esquinas y bordes libres de la losa
	[[BX0 + 2.5, BZ1 - 2.5], [BX0 + 2.2, ZCALLE_FRENTE + 3], [BX1 - 2.5, BZ1 - 2.5], [BX1 - 2.2, ZCALLE_FRENTE - 4], [BX1 - 2.5, ZMIS - 4],
		[BX0 + 2.5, BZ0 + 2.8], [BX1 - 2.8, BZ0 + 2.8], [XCALLE_IZQ + 2.6, ZCALLE_FRENTE - 3.4], [XCALLE_DER - 4.5, ZCALLE_FRENTE - 3.4]]
		.forEach(([x, z], i) => { const a = arbolito(pal); a.position.set(x, 0, z); a.scale.setScalar(.85 + (i % 3) * .15); escena.add(a); });

	// Pedidos y personas que viajan por la cinta
	const caminos = centrosIslas.map((c) => ruta([pBelt(c.x + 1.8, c.z), pBelt(xCol, c.z), pBelt(xCol, ZBELT), pBelt(xPlaza - 2.6, ZBELT)]));
	if (!caminos.length) caminos.push(ruta([pBelt(-19, ZBELT), pBelt(xPlaza - 2.6, ZBELT)]));
	const coloresPedido = [...domsMis.map((d) => d.color), ...(domClientes ? subs(domClientes).map((a) => a.color) : []), '#f2994a'];
	caminos.forEach((c, i) => { const n = Math.max(5, Math.round(c.getLength() / 6)); for (let k = 0; k < n; k++) viajero(c, k / n + i * .05, 2.2, k % 4 === 2 ? 'persona' : 'caja', coloresPedido[(k + i) % coloresPedido.length]); });

	// Gente que camina por las calles (de apoyo a misionales y atrás)
	const circuito = ruta([new THREE.Vector3(XCALLE_IZQ, .06, ZCALLE_FRENTE), new THREE.Vector3(BX1 - 3, .06, ZCALLE_FRENTE), new THREE.Vector3(XCALLE_DER, .06, ZCALLE_FRENTE), new THREE.Vector3(XCALLE_DER, .06, ZCALLE_ATRAS), new THREE.Vector3(XCALLE_IZQ, .06, ZCALLE_ATRAS), new THREE.Vector3(XCALLE_IZQ, .06, ZCALLE_FRENTE)]);
	const paseantes = [];
	for (let k = 0; k < 12; k++) { const p = persona(pal, CAMISAS[(k * 7) % CAMISAS.length], { pose: 'camina' }); p.g.scale.setScalar(.95); escena.add(p.g); gente.push(p); paseantes.push({ p, u: k / 12 + Math.random() * .03, vel: (1.6 + Math.random() * .6) / circuito.getLength(), lado: (k % 2 ? .5 : -.5) }); }

	/* ── Etiquetas HTML sobre la escena ── */
	function etiqueta(e) {
		const el = document.createElement('button'); el.type = 'button';
		el.className = 'c3-et ' + (e.clase || ''); el.innerHTML = e.html; capa.appendChild(el);
		el.addEventListener('click', () => accion(e.ref));
		el.addEventListener('mouseenter', () => { hoverRef = e.ref; });
		el.addEventListener('mouseleave', () => { hoverRef = null; });
		etiquetas.push(Object.assign(e, { el, x: 0, y: 0, vis: true }));
	}
	const v3 = new THREE.Vector3();
	let ancho = 1, alto = 1;
	function ubicarEtiquetas() {
		const rects = [];
		const ordenadas = etiquetas.slice().sort((a, b) => b.prioridad - a.prioridad);
		for (const e of ordenadas) {
			v3.copy(e.pos()).project(camara);
			const x = (v3.x * .5 + .5) * ancho, y = (-v3.y * .5 + .5) * alto;
			let ok = v3.z < 1 && x > -40 && x < ancho + 40 && y > -20 && y < alto + 40;
			if (ok && e.zoom && camara.zoom < zoomBase * e.zoom) ok = false;
			let fx = x, fy = y;
			if (ok) {
				const w = e.el.offsetWidth || 120, h = e.el.offsetHeight || 26;
				const opciones = e.prioridad >= 3 ? [[0, 0], [0, -(h + 8)], [w * .55, -h * .5], [-w * .55, -h * .5], [0, h + 8]] : [[0, 0]];
				ok = false;
				for (const [dx, dy] of opciones) {
					const r = { l: x + dx - w / 2 - 3, r: x + dx + w / 2 + 3, t: y + dy - h - 2, b: y + dy + 2 };
					if (!rects.some((o) => !(r.r < o.l || r.l > o.r || r.b < o.t || r.t > o.b))) { rects.push(r); fx = x + dx; fy = y + dy; ok = true; break; }
				}
			}
			if (ok !== e.vis) { e.vis = ok; e.el.classList.toggle('is-oculta', !ok); }
			if (ok) e.el.style.transform = `translate(${fx.toFixed(1)}px, ${fy.toFixed(1)}px) translate(-50%, -100%)`;
		}
	}

	/* ── Interacción ── */
	const ray = new THREE.Raycaster(), puntero = new THREE.Vector2();
	let hoverRef = null, ultimoHover = null, px = 0, py = 0, movido = false, pendientePick = false;
	function refEn(cx, cy) {
		const r = renderer.domElement.getBoundingClientRect();
		puntero.set(((cx - r.left) / r.width) * 2 - 1, -((cy - r.top) / r.height) * 2 + 1);
		ray.setFromCamera(puntero, camara);
		const h = ray.intersectObjects(pickables, false)[0];
		return h ? h.object.userData.ref : null;
	}
	renderer.domElement.addEventListener('pointermove', (e) => { px = e.clientX; py = e.clientY; pendientePick = true; if (e.buttons) movido = true; });
	renderer.domElement.addEventListener('pointerdown', () => { movido = false; detenerRecorrido(); });
	renderer.domElement.addEventListener('pointerleave', () => { hoverRef = null; tip.hidden = true; });
	renderer.domElement.addEventListener('click', (e) => { if (movido) return; const r = refEn(e.clientX, e.clientY); if (r) accion(r); });
	function accion(ref) {
		if (!ref) return;
		const e = edificios.find((b) => b.dom.id === ref.proc);
		if (e) enfocar(e, 1.25);
		if (ref.proc) abrir(ref.proc, ref.area && !String(ref.area).endsWith('-x') ? ref.area : null);
	}
	function pintarTip(ref) {
		if (!ref) { tip.hidden = true; return; }
		const sub = ref.tipo === 'Proceso' ? `${ref.subs ?? ''} ${ref.subs === 1 ? 'subproceso' : 'subprocesos'} · ${ref.n ?? 0} actividades` : (ref.pronto ? 'En construcción · pronto' : (ref.n != null ? `${ref.n} ${ref.n === 1 ? 'actividad' : 'actividades'}${ref.padre ? ' · ' + ref.padre : ''}` : ''));
		tip.innerHTML = `<span class="c3-tip__k" style="--c:${ref.color}">${esc(ref.tipo)}</span><b>${esc(ref.nombre)}</b>${sub ? `<small>${esc(sub)}</small>` : ''}${ref.desc ? `<p>${esc(ref.desc)}</p>` : ''}${ref.proc ? '<em><i class="fas fa-hand-pointer"></i> Clic para ver el detalle</em>' : ''}`;
		tip.hidden = false;
	}

	/* ── Cámara: encuadre, foco y recorrido ── */
	let zoomBase = 10, LIMITES = null;
	const caja3 = new THREE.Box3();
	function encuadrar(animado) {
		caja3.copy(LIMITES);
		const pts = []; for (let i = 0; i < 8; i++) pts.push(new THREE.Vector3(i & 1 ? caja3.max.x : caja3.min.x, i & 2 ? caja3.max.y : caja3.min.y, i & 4 ? caja3.max.z : caja3.min.z));
		const cam0 = camara.clone(); cam0.position.copy(CENTRO).addScaledVector(dirCam, 120); cam0.lookAt(CENTRO); cam0.updateMatrixWorld();
		let mnx = Infinity, mxx = -Infinity, mny = Infinity, mxy = -Infinity;
		pts.forEach((p) => { const q = p.clone().applyMatrix4(cam0.matrixWorldInverse); mnx = Math.min(mnx, q.x); mxx = Math.max(mxx, q.x); mny = Math.min(mny, q.y); mxy = Math.max(mxy, q.y); });
		zoomBase = Math.min(ancho * .97 / (mxx - mnx), alto * .95 / (mxy - mny));
		controles.minZoom = zoomBase * .7; controles.maxZoom = zoomBase * 5;
		volar(CENTRO, dirCam, zoomBase, animado ? 1.1 : 0);
	}
	let vuelo = null;
	function volar(destino, dir, zoom, dur) {
		const d0 = camara.position.clone().sub(controles.target).normalize();
		vuelo = { t: 0, dur: Math.max(dur, .001), de: { target: controles.target.clone(), dir: d0, zoom: camara.zoom }, a: { target: destino.clone(), dir: (dir || d0).clone().normalize(), zoom } };
	}
	function enfocar(e, factor = 2) {
		const p = new THREE.Vector3(); e.g.getWorldPosition(p); p.y = 1;
		volar(p, null, Math.min(controles.maxZoom, Math.max(zoomBase * factor, Math.min(ancho * .55 / e.ancho, zoomBase * 2.6))), .9);
	}
	let recorrido = null;
	function iniciarRecorrido() {
		const lista = edificios.slice().sort((a, b) => a.g.position.z - b.g.position.z || a.g.position.x - b.g.position.x);
		let i = 0;
		const paso = () => { if (!recorrido) return; const e = lista[i % lista.length]; enfocar(e, 2.2); e.foco = 1; hoverRef = e.ref; i++; recorrido.timer = setTimeout(paso, 3400); };
		recorrido = { timer: 0 }; paso();
		host.classList.add('is-recorrido');
	}
	function detenerRecorrido() { if (!recorrido) return; clearTimeout(recorrido.timer); recorrido = null; hoverRef = null; host.classList.remove('is-recorrido'); }

	/* ── Tamaño ── */
	function redimensionar() {
		const r = host.getBoundingClientRect(); ancho = Math.max(320, r.width); alto = Math.max(320, r.height);
		renderer.setSize(ancho, alto, false);
		Object.assign(camara, { left: -ancho / 2, right: ancho / 2, top: alto / 2, bottom: -alto / 2 });
		camara.updateProjectionMatrix();
	}
	new ResizeObserver(() => {
		if (!LIMITES) return;
		const z0 = zoomBase, rel = camara.zoom / (z0 || 1);
		redimensionar();
		if (vuelo) { encuadrar(false); return; }
		const v = vuelo; encuadrar(false); vuelo = v; camara.zoom = zoomBase * rel; camara.updateProjectionMatrix();
	}).observe(host);

	/* ── Tema claro / oscuro ── */
	new MutationObserver(() => {
		const nueva = esOscuro() ? PALETAS.oscuro : PALETAS.claro; if (nueva === pal) return;
		const ant = pal; pal = nueva;
		escena.background.set(pal.fondo); escena.fog.color.set(pal.fondo);
		hemi.intensity = pal.hemi; sol.intensity = pal.sol; amb.intensity = pal.amb;
		agua.material.color.set(pal.agua);
		Object.values(mats).forEach((m) => { ['suelo', 'borde', 'arq', 'muro', 'calle', 'linea', 'cintaLado', 'piel', 'pantalon'].forEach((k) => { if (m.color.getHexString() === new THREE.Color(ant[k]).getHexString()) m.color.set(pal[k]); }); });
	}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

	/* ── Entrada animada: los edificios suben ── */
	const nacimiento = performance.now();
	edificios.forEach((e, i) => { e.retraso = .15 + i * .09; e.g.position.y = e.y0 - 6; e.g.scale.setScalar(.001); });

	/* ── Bucle ── */
	const reloj = new THREE.Clock();
	let visible = true, pagina = !document.hidden;
	new IntersectionObserver((en) => { visible = en[0].isIntersecting; }).observe(host);
	document.addEventListener('visibilitychange', () => { pagina = !document.hidden; });
	let cuadro = 0;
	function bucle() {
		requestAnimationFrame(bucle);
		if (!visible || !pagina) { reloj.getDelta(); return; }
		const dt = Math.min(reloj.getDelta(), .05), t = reloj.elapsedTime;
		const vida = (performance.now() - nacimiento) / 1000;

		if (vuelo) {
			vuelo.t += dt; const k = easeInOut(Math.min(1, vuelo.t / vuelo.dur));
			controles.target.lerpVectors(vuelo.de.target, vuelo.a.target, k);
			const dir = vuelo.de.dir.clone().lerp(vuelo.a.dir, k).normalize();
			camara.position.copy(controles.target).addScaledVector(dir, 120);
			camara.zoom = lerp(vuelo.de.zoom, vuelo.a.zoom, k); camara.updateProjectionMatrix();
			if (k >= 1) vuelo = null;
		}
		controles.update();

		if (!lento) {
			animables.forEach((f) => f(t, dt));
			gente.forEach((p) => animarPersona(p, t, dt));
			cintas.forEach((tx) => { tx.offset.x -= dt * 1.4 / 1.3; });
			viajeros.forEach((v) => { v.u = (v.u + v.vel * dt) % 1; const p = v.camino.getPointAt(v.u); const q = v.camino.getTangentAt(v.u); v.obj.position.copy(p); v.obj.rotation.y = Math.atan2(q.x, q.z); const fin = v.u > .97 || v.u < .02; v.obj.scale.setScalar(fin ? Math.max(.05, v.u < .02 ? v.u / .02 : (1 - v.u) / .03) : (v.obj.userData.s || 1)); });
			paseantes.forEach((w) => { w.u = (w.u + w.vel * dt) % 1; const p = circuito.getPointAt(w.u), q = circuito.getTangentAt(w.u); w.p.g.position.set(p.x + q.z * w.lado, .06, p.z - q.x * w.lado); w.p.g.rotation.y = Math.atan2(q.x, q.z); });
		}
		// Edificios: nacer, resaltar al pasar el mouse
		const hRef = hoverRef;
		edificios.forEach((e) => {
			const a = Math.min(1, Math.max(0, (vida - e.retraso) / .8)), s = lento ? 1 : easeOutBack(a);
			const activo = hRef && hRef.proc === e.dom.id;
			e.foco = lerp(e.foco, activo ? 1 : 0, .12);
			e.g.scale.setScalar(Math.max(.001, s));
			e.g.position.y = e.y0 - (1 - Math.min(1, a * 1.4)) * 6 + e.foco * .25;
			e.salas.forEach((sv) => { const on = hRef && hRef.area === sv.userData.ref.area ? 1 : (activo ? .35 : 0); sv.userData.piso.emissiveIntensity = lerp(sv.userData.piso.emissiveIntensity, on * .35, .15); sv.position.y = lerp(sv.position.y, .5 + (hRef && hRef.area === sv.userData.ref.area ? .25 : 0), .15); });
		});
		entrada.forEach(({ isla, ref }) => { const on = hRef && hRef.area === ref.area; isla.position.y = lerp(isla.position.y, on ? .3 : Math.sin(t * .9 + isla.position.z) * .08, .1); });

		if (pendientePick && !recorrido && !movido) { pendientePick = false; const r = refEn(px, py); hoverRef = r; renderer.domElement.style.cursor = r && r.proc ? 'pointer' : 'grab'; }
		if (hoverRef !== ultimoHover) { ultimoHover = hoverRef; pintarTip(hoverRef); capa.querySelectorAll('.c3-et.is-activa').forEach((x) => x.classList.remove('is-activa')); etiquetas.forEach((e) => { if (hoverRef && e.ref && e.ref.proc === hoverRef.proc && e.prioridad >= 3) e.el.classList.add('is-activa'); }); }
		if (!tip.hidden) { const r = host.getBoundingClientRect(); if (recorrido) { tip.style.transform = 'translate(16px, 16px)'; } else { const tx = Math.min(px - r.left + 18, r.width - tip.offsetWidth - 10), ty = Math.min(py - r.top + 18, r.height - tip.offsetHeight - 10); tip.style.transform = `translate(${tx}px, ${ty}px)`; } }

		renderer.render(escena, camara);
		if ((cuadro++ & 1) === 0 || vuelo) ubicarEtiquetas();
	}

	LIMITES = new THREE.Box3(new THREE.Vector3(BX0 + 1, 0, BZ0 + 1), new THREE.Vector3(BX1 - 1, 4.5, BZ1 - 2));
	LIMITES.getCenter(CENTRO); CENTRO.y = 0;
	redimensionar(); encuadrar(false);
	bucle();
	host.classList.add('is-lista');

	return {
		reencuadrar: () => { detenerRecorrido(); encuadrar(true); },
		acercar: (f) => { detenerRecorrido(); volar(controles.target, null, Math.min(controles.maxZoom, Math.max(controles.minZoom, camara.zoom * f)), .35); },
		recorrido: () => (recorrido ? detenerRecorrido() : iniciarRecorrido()),
		enRecorrido: () => !!recorrido,
		enfocarProceso: (id) => { const e = edificios.find((b) => b.dom.id === id); if (e) enfocar(e, 1.25); },
		resaltar: (id) => { hoverRef = id ? { proc: id } : null; },
	};
}
