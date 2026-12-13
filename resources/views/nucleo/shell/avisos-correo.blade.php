{{--
	Campana de avisos de «Mi asistente de correo» (en la barra superior de {{ config('areas.brand.name', 'OpForce') }}, en cualquier pantalla).
	Muestra primero las solicitudes que le toca atender según su rol (mesa de TI, compras, trámites…: ver
	App\Nucleo\Backend\Contratos\FuenteAvisos), luego urgentes, correos nuevos importantes, tareas que vencen,
	recordatorios y reuniones próximas. Si la persona lo permite, los avisa también como notificación de escritorio.
	Las solicitudes salen aunque no haya conectado Gmail.
--}}
@auth
@if (Route::has('correo.api.avisos'))
<div class="eco-av" id="eco-avisos" data-url="{{ route('correo.api.avisos') }}" data-app="{{ route('correo.index') }}" data-u="{{ auth()->id() }}">
	<button type="button" class="sui-iconbtn eco-av__btn" aria-haspopup="true" aria-expanded="false" title="Avisos de tu asistente" aria-label="Avisos">
		<i class="fas fa-bell"></i><span class="eco-av__n" hidden>0</span>
	</button>
	<div class="eco-av__panel" hidden role="dialog" aria-label="Avisos de tu asistente">
		<header><strong><i class="fas fa-wand-magic-sparkles"></i> Tu asistente te avisa</strong><button type="button" class="eco-av__vistos" data-vistos>Marcar como vistos</button></header>
		<div class="eco-av__lista"><div class="eco-av__vacio"><i class="fas fa-circle-notch fa-spin"></i> Revisando…</div></div>
		<footer>
			<a href="{{ route('correo.index') }}"><i class="fas fa-inbox"></i> Abrir mi asistente</a>
			<button type="button" data-permiso hidden><i class="fas fa-desktop"></i> Activar avisos de escritorio</button>
		</footer>
	</div>
</div>
<style>
.eco-av { position: relative; }
.eco-av__btn { position: relative; }
.eco-av__btn.is-sonando i { animation: ecoAvSuena 1s ease 2; transform-origin: 50% 0; }
@keyframes ecoAvSuena { 0%, 100% { transform: rotate(0); } 20% { transform: rotate(14deg); } 40% { transform: rotate(-12deg); } 60% { transform: rotate(8deg); } 80% { transform: rotate(-4deg); } }
.eco-av__n { position: absolute; top: -5px; right: -5px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px; background: var(--danger, #c8343a); color: #fff; font-size: 10.5px; font-weight: 700; line-height: 18px; text-align: center; box-shadow: 0 0 0 2px var(--surface, #fff); }
.eco-av__panel { position: absolute; right: 0; top: calc(100% + 8px); z-index: 1080; width: 380px; max-width: calc(100vw - 24px); background: var(--surface, #fff); color: var(--text, #141b26); border: 1px solid var(--border, #e3e8ee); border-radius: 16px; box-shadow: var(--shadow-lg, 0 24px 60px -20px rgba(0,0,0,.35)); overflow: hidden; }
.eco-av__panel header { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 14px; border-bottom: 1px solid var(--border, #e3e8ee); }
.eco-av__panel header i { color: #0b7fab; margin-right: 4px; }
.eco-av__vistos, .eco-av__panel footer button { border: 0; background: none; color: var(--primary, #107460); font-size: 12px; font-weight: 600; cursor: pointer; padding: 0; }
.eco-av__lista { max-height: min(460px, 65vh); overflow-y: auto; }
.eco-av__item { display: flex; gap: 10px; padding: 11px 14px; border-bottom: 1px solid var(--border, #e3e8ee); color: inherit !important; text-decoration: none !important; }
.eco-av__item:hover { background: var(--hover, #eff3f7); }
.eco-av__item.is-nuevo { background: color-mix(in srgb, #0b7fab 6%, var(--surface, #fff)); }
.eco-av__ico { --c: #0b7fab; width: 32px; height: 32px; border-radius: 10px; flex: none; display: grid; place-items: center; color: var(--c); background: color-mix(in srgb, var(--c) 13%, transparent); font-size: 13px; }
.eco-av__ico--urgente, .eco-av__ico--tarea.is-alto { --c: #c8343a; } .eco-av__ico--recordatorio { --c: #c2477f; } .eco-av__ico--reunion { --c: #1f8a6a; }
.eco-av__ico--vuelve, .eco-av__ico--seguimiento, .eco-av__ico--tarea { --c: #b7791f; }
.eco-av__ico--solicitud { --c: #6b4fbb; } .eco-av__ico--solicitud.is-alto { --c: #c8343a; }
.eco-av__conectar { padding: 10px 14px; font-size: 12px; color: var(--muted, #6d7580); border-bottom: 1px solid var(--border, #e3e8ee); }
.eco-av__txt { flex: 1; min-width: 0; display: grid; gap: 1px; }
.eco-av__txt b { font-size: 13px; }
.eco-av__txt span { font-size: 12.5px; color: var(--text-2, #404855); overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.eco-av__txt small { font-size: 11px; color: var(--muted, #6d7580); }
.eco-av__vacio { padding: 28px 16px; text-align: center; color: var(--muted, #6d7580); font-size: 13px; }
.eco-av__vacio i.fa-mug-hot { display: block; font-size: 24px; margin-bottom: 8px; color: #1f8a4c; }
.eco-av__panel footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 14px; background: var(--subtle, #f6f8fb); font-size: 12.5px; }
.eco-av__panel footer a { font-weight: 600; }
@media (max-width: 560px) { .eco-av__panel { position: fixed; left: 12px; right: 12px; top: 64px; width: auto; } }
@media (prefers-reduced-motion: reduce) { .eco-av__btn.is-sonando i { animation: none; } }
</style>
<script>
(function () {
	var raiz = document.getElementById('eco-avisos');
	if (!raiz || raiz.dataset.listo) return;
	raiz.dataset.listo = '1';
	var btn = raiz.querySelector('.eco-av__btn'), panel = raiz.querySelector('.eco-av__panel'), lista = raiz.querySelector('.eco-av__lista');
	var badge = raiz.querySelector('.eco-av__n'), permiso = raiz.querySelector('[data-permiso]');
	var KV = 'ecoAvisosVistos:' + raiz.dataset.u, KN = 'ecoAvisosNotificados:' + raiz.dataset.u;
	var avisos = [], conectado = true, ultima = 0, cargando = false;

	var leer = function (k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } };
	var escribir = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v.slice(-400))); } catch (e) {} };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var vistos = function () { return leer(KV) || []; };
	var hace = function (iso) {
		if (!iso) return '';
		var d = new Date(iso.length === 10 ? iso + 'T12:00' : iso), m = Math.round((Date.now() - d) / 60000);
		if (isNaN(m)) return '';
		if (m < -1) return 'en ' + (-m < 60 ? -m + ' min' : Math.round(-m / 60) + ' h');
		if (m < 1) return 'ahora';
		if (m < 60) return 'hace ' + m + ' min';
		if (m < 1440) return 'hace ' + Math.round(m / 60) + ' h';
		return d.toLocaleDateString('es-CO', { day: 'numeric', month: 'short' });
	};
	var externo = function (u) { try { return new URL(u, location.href).origin !== location.origin; } catch (e) { return false; } };

	function pintar() {
		var v = vistos(), nuevos = avisos.filter(function (a) { return v.indexOf(a.id) < 0; }).length;
		badge.hidden = !nuevos; badge.textContent = nuevos > 9 ? '9+' : nuevos;
		btn.title = nuevos ? nuevos + ' aviso' + (nuevos === 1 ? '' : 's') + ' de tu asistente' : 'Avisos de tu asistente';
		if (!conectado && !avisos.length) {
			lista.innerHTML = '<div class="eco-av__vacio">Conecta tu Gmail y tu asistente te avisará aquí de lo importante.<br><br><a href="' + esc(raiz.dataset.app) + '">Conectar mi Gmail</a></div>';
		} else if (!avisos.length) {
			lista.innerHTML = '<div class="eco-av__vacio"><i class="fas fa-mug-hot"></i>Nada pendiente por ahora. Te aviso si llega algo importante.</div>';
		} else {
			lista.innerHTML = avisos.map(function (a) {
				return '<a class="eco-av__item ' + (v.indexOf(a.id) < 0 ? 'is-nuevo' : '') + '" href="' + esc(a.url) + '"' + (externo(a.url) ? ' target="_blank" rel="noopener"' : '') + ' data-id="' + esc(a.id) + '">' +
					'<span class="eco-av__ico eco-av__ico--' + esc(a.tipo) + (a.nivel === 'alto' ? ' is-alto' : '') + '"><i class="fas ' + esc(a.icono || 'fa-bell') + '"></i></span>' +
					'<span class="eco-av__txt"><b>' + esc(a.titulo) + '</b><span>' + esc(a.texto) + '</span><small>' + esc(hace(a.fecha)) + '</small></span></a>';
			}).join('') + (conectado ? '' : '<div class="eco-av__conectar"><a href="' + esc(raiz.dataset.app) + '">Conecta tu Gmail</a> y aquí también te aviso de tus correos y reuniones.</div>');
		}
		permiso.hidden = !('Notification' in window) || Notification.permission !== 'default' || (!conectado && !avisos.length);
	}

	// Notificación de escritorio de lo nuevo (una sola vez por aviso)
	function notificar() {
		var ya = leer(KN), primera = !ya;
		ya = ya || [];
		var nuevos = avisos.filter(function (a) { return ya.indexOf(a.id) < 0; });
		if (!nuevos.length) return;
		escribir(KN, ya.concat(nuevos.map(function (a) { return a.id; })));
		// La primera vez en este navegador solo se avisa lo urgente (para no llenar la pantalla).
		if (primera) nuevos = nuevos.filter(function (a) { return a.nivel === 'alto'; }).slice(0, 2);
		if (!nuevos.length) return;
		btn.classList.remove('is-sonando'); void btn.offsetWidth; btn.classList.add('is-sonando');
		if (!('Notification' in window) || Notification.permission !== 'granted') return;
		var mostrar = nuevos.length > 3
			? [{ id: 'resumen-' + Date.now(), titulo: 'Tu asistente: ' + nuevos.length + ' avisos nuevos', texto: nuevos.slice(0, 3).map(function (a) { return '• ' + a.titulo; }).join('\n'), url: raiz.dataset.app }]
			: nuevos;
		mostrar.forEach(function (a) {
			try {
				var n = new Notification(a.titulo, { body: a.texto || '', tag: 'eco-' + a.id, icon: '{{ asset('favicon.ico') }}' });
				n.onclick = function () { window.focus(); if (externo(a.url)) window.open(a.url, '_blank', 'noopener'); else location.href = a.url; n.close(); };
			} catch (e) {}
		});
	}

	function cargar(forzar) {
		if (cargando || (!forzar && Date.now() - ultima < 50000)) return;
		cargando = true;
		fetch(raiz.dataset.url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (j) {
				if (!j) return;
				conectado = !!j.conectado; avisos = j.avisos || []; ultima = Date.now();
				pintar(); notificar();
			})
			.catch(function () {})
			.then(function () { cargando = false; });
	}

	function marcarVistos() { escribir(KV, vistos().concat(avisos.map(function (a) { return a.id; }))); pintar(); }
	function abrir(si) {
		panel.hidden = !si; btn.setAttribute('aria-expanded', si ? 'true' : 'false');
		if (si) { pintar(); cargar(); setTimeout(marcarVistos, 1500); }
	}

	btn.addEventListener('click', function (e) { e.stopPropagation(); abrir(panel.hidden); });
	document.addEventListener('click', function (e) { if (!panel.hidden && !raiz.contains(e.target)) abrir(false); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) abrir(false); });
	raiz.querySelector('[data-vistos]').addEventListener('click', marcarVistos);
	lista.addEventListener('click', function (e) {
		var a = e.target.closest('.eco-av__item');
		if (a) { escribir(KV, vistos().concat([a.dataset.id])); abrir(false); }
	});
	permiso.addEventListener('click', function () {
		Notification.requestPermission().then(function (p) {
			if (p === 'granted') { try { new Notification('Mi asistente de correo', { body: 'Listo: te avisaré aquí de lo importante.', tag: 'eco-prueba' }); } catch (e) {} }
			pintar();
		});
	});
	window.addEventListener('eco:avisos-refrescar', function () { clearTimeout(raiz._t); raiz._t = setTimeout(function () { cargar(true); }, 1500); });
	document.addEventListener('visibilitychange', function () { if (!document.hidden) cargar(); });
	// También con la pestaña en segundo plano: así llegan los avisos de escritorio mientras trabajas en otra cosa.
	setInterval(function () { cargar(true); }, 120000);
	setTimeout(function () { cargar(true); }, 1200);
})();
</script>
@endif
@endauth
