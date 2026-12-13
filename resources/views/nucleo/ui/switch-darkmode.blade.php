{{-- Interruptor de tema (menú del usuario): cielo de día con sol y nubes ↔ cielo de noche con luna y estrellas.
     El cambio se expande en círculo desde el interruptor (View Transitions); sin animación si el sistema pide movimiento reducido.
     Conserva #darkModeToggle y la cookie darkMode que usan sb-admin-2.js y el diseño. Estilos en resources/css/plataforma/proservis.css (.px-tema). --}}
@php($pxOscuro = ($_COOKIE['darkMode'] ?? '0') === '1')
<div class="px-tema" data-oscuro="{{ $pxOscuro ? '1' : '0' }}">
	<span class="px-tema__txt" aria-hidden="true">
		<span class="px-tema__dia"><i class="fas fa-sun fa-fw"></i> Modo claro</span>
		<span class="px-tema__noche"><i class="fas fa-moon fa-fw"></i> Modo nocturno</span>
	</span>
	<button type="button" class="px-tema__sw" role="switch" aria-checked="{{ $pxOscuro ? 'true' : 'false' }}" aria-label="Modo nocturno" title="Cambiar entre modo claro y nocturno">
		<span class="px-tema__cielo" aria-hidden="true">
			<i class="px-tema__estrellas"></i>
			<i class="px-tema__nubes"></i>
		</span>
		<span class="px-tema__astro" aria-hidden="true"><i></i><i></i><i></i></span>
	</button>
	<input type="checkbox" id="darkModeToggle" hidden {{ $pxOscuro ? 'checked' : '' }}>
</div>
<script>
	(function () {
		if (window.__pxTema) return;
		window.__pxTema = true;
		document.addEventListener('click', function (e) {
			var sw = e.target.closest && e.target.closest('.px-tema__sw');
			if (!sw) return;
			// Que el menú del usuario no se cierre: así se ve la animación.
			e.preventDefault();
			e.stopPropagation();
			var html = document.documentElement;
			var enlace = document.getElementById('darkColor');
			var oscuro = sw.getAttribute('aria-checked') !== 'true';
			function aplicar() {
				document.querySelectorAll('.px-tema').forEach(function (c) { c.setAttribute('data-oscuro', oscuro ? '1' : '0'); });
				document.querySelectorAll('.px-tema__sw').forEach(function (b) { b.setAttribute('aria-checked', oscuro ? 'true' : 'false'); });
				var cb = document.getElementById('darkModeToggle');
				if (cb) cb.checked = oscuro;
				if (enlace) enlace.disabled = !oscuro;
				html.classList.toggle('sui-dark', oscuro);
				document.cookie = 'darkMode=' + (oscuro ? 1 : 0) + ';path=/;max-age=31536000';
			}
			var r = sw.getBoundingClientRect();
			html.style.setProperty('--px-vt-x', Math.round(r.left + r.width / 2) + 'px');
			html.style.setProperty('--px-vt-y', Math.round(r.top + r.height / 2) + 'px');
			sw.classList.remove('is-girando');
			void sw.offsetWidth;
			sw.classList.add('is-girando');
			var quieto = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			if (document.startViewTransition && !quieto) {
				html.classList.add('px-vt');
				var t = document.startViewTransition(aplicar);
				t.finished.then(function () { html.classList.remove('px-vt'); }, function () { html.classList.remove('px-vt'); });
			} else {
				aplicar();
			}
		}, true);
	})();
</script>
