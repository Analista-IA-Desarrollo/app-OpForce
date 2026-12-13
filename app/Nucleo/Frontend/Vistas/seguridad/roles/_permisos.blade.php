@php
	$selPerm = collect(old('permissions', isset($rol) ? $rol->permissions->pluck('id')->all() : []))->filter()->map(fn ($v) => (int) $v)->flip();
	$totalPerm = collect($permGrupos)->flatten(1)->sum(fn ($g) => count($g['permisos']));
@endphp
<div class="form-group col-xs-12 pmx" id="pmx">
	<label class="control-label">Permisos</label>
	<div class="pmx__barra">
		<label class="pmx__buscar"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Buscar módulo, área o permiso… (ej. descargue, usuarios)" data-pmx-q autocomplete="off"></label>
		<span class="pmx__cont"><b data-pmx-n>0</b> de {{ $totalPerm }} seleccionados</span>
		<div class="pmx__acc">
			<button type="button" class="btn btn-default btn-sm" data-pmx="todo"><i class="fas fa-check-double"></i> <span data-pmx-lbl-todo>Marcar todo</span></button>
			<button type="button" class="btn btn-default btn-sm" data-pmx="nada"><i class="fas fa-eraser"></i> <span data-pmx-lbl-nada>Quitar todo</span></button>
			<button type="button" class="btn btn-default btn-sm" data-pmx="solo" aria-pressed="false"><i class="fas fa-filter"></i> Solo marcados</button>
			<button type="button" class="btn btn-default btn-sm" data-pmx="abrir"><i class="fas fa-up-right-and-down-left-from-center"></i> <span data-pmx-lbl-abrir>Expandir</span></button>
		</div>
	</div>

	<div class="pmx__areas">
		@foreach ($permGrupos as $area => $grupos)
			<section class="pmx__area" data-area>
				<header class="pmx__areacab">
					<label class="pmx__chk" title="Marcar o quitar toda el área"><input type="checkbox" data-chk-area></label>
					<button type="button" class="pmx__areatit" data-toggle-area>
						<i class="fas fa-chevron-right pmx__flecha"></i>
						<strong>{{ $area }}</strong>
						<small>{{ count($grupos) }} {{ count($grupos) === 1 ? 'módulo' : 'módulos' }}</small>
						<span class="pmx__badge" data-cont-area></span>
					</button>
				</header>
				<div class="pmx__mods">
					@foreach ($grupos as $g)
						<div class="pmx__mod" data-mod data-q="{{ mb_strtolower($area.' '.$g['titulo'].' '.$g['clave'].' '.collect($g['permisos'])->pluck('nombre')->implode(' ')) }}">
							<div class="pmx__modcab">
								<label class="pmx__chk"><input type="checkbox" data-chk-mod>
									<span><strong>{{ $g['titulo'] }}</strong> <code>{{ $g['clave'] }}</code></span>
								</label>
								<span class="pmx__badge" data-cont-mod></span>
							</div>
							<div class="pmx__perms">
								@foreach ($g['permisos'] as $p)
									<label class="pmx__perm" title="{{ $p['codigo'] }}" data-q="{{ mb_strtolower($p['nombre'].' '.$p['codigo']) }}">
										<input type="checkbox" name="permissions[]" value="{{ $p['id'] }}" @checked($selPerm->has((int) $p['id']))>
										<span>{{ $p['nombre'] }}</span>
									</label>
								@endforeach
							</div>
						</div>
					@endforeach
				</div>
			</section>
		@endforeach
	</div>
	<p class="pmx__vacio" data-pmx-vacio hidden><i class="fas fa-magnifying-glass"></i> Nada coincide con la búsqueda.</p>
</div>

<style>
.pmx { --pmx-c: var(--primary, #107460); }
.pmx__barra { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; margin-bottom: 10px; }
.pmx__buscar { flex: 1 1 280px; position: relative; margin: 0; font-weight: 400; }
.pmx__buscar i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--muted, #6d7580); font-size: 12px; }
.pmx__buscar input { width: 100%; height: 36px; padding: 0 12px 0 32px; border: 1px solid var(--border-2, #cfd6de); border-radius: 10px; background: var(--input, #fff); color: var(--text, #141b26); }
.pmx__buscar input:focus { outline: none; border-color: var(--pmx-c); box-shadow: 0 0 0 3px var(--ring, rgba(16,116,96,.2)); }
.pmx__cont { font-size: 12.5px; color: var(--muted, #6d7580); white-space: nowrap; }
.pmx__cont b { color: var(--pmx-c); font-size: 14px; }
.pmx__acc { display: flex; flex-wrap: wrap; gap: 6px; }
.pmx__acc [aria-pressed="true"] { border-color: var(--pmx-c); color: var(--pmx-c); background: color-mix(in srgb, var(--pmx-c) 8%, transparent); }
.pmx__areas { border: 1px solid var(--border, #e3e8ee); border-radius: 12px; background: var(--surface, #fff); max-height: 560px; overflow-y: auto; }
.pmx__area + .pmx__area { border-top: 1px solid var(--border, #e3e8ee); }
.pmx__areacab { display: flex; align-items: center; gap: 4px; padding: 0 12px; background: var(--subtle, #f6f8fb); position: sticky; top: 0; z-index: 1; }
.pmx__areatit { flex: 1; display: flex; align-items: center; gap: 9px; border: 0; background: none; padding: 11px 4px; text-align: left; color: var(--text, #141b26); cursor: pointer; }
.pmx__areatit small { color: var(--muted, #6d7580); }
.pmx__flecha { font-size: 11px; color: var(--muted, #6d7580); transition: transform .15s; width: 12px; }
.pmx__area.is-abierta .pmx__flecha { transform: rotate(90deg); }
.pmx__mods { display: none; padding: 10px 12px 14px; gap: 10px; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
.pmx__area.is-abierta .pmx__mods { display: grid; }
.pmx__mod { border: 1px solid var(--border, #e3e8ee); border-radius: 10px; padding: 10px 12px; background: var(--surface, #fff); }
.pmx__mod.is-todo { border-color: color-mix(in srgb, var(--pmx-c) 45%, transparent); background: color-mix(in srgb, var(--pmx-c) 4%, var(--surface, #fff)); }
.pmx__modcab { display: flex; align-items: flex-start; gap: 8px; justify-content: space-between; margin-bottom: 6px; }
.pmx__modcab code { font-size: 10.5px; color: var(--muted, #6d7580); background: var(--subtle, #f6f8fb); padding: 1px 5px; border-radius: 5px; }
.pmx__chk { display: flex; gap: 8px; align-items: flex-start; margin: 0; cursor: pointer; font-weight: 400; }
.pmx__chk input, .pmx__perm input { margin: 2px 0 0; width: 15px; height: 15px; flex: none; accent-color: var(--pmx-c); cursor: pointer; }
.pmx__perms { display: grid; gap: 2px; padding-left: 23px; }
.pmx__perm { display: flex; gap: 8px; align-items: flex-start; margin: 0; padding: 3px 4px; border-radius: 6px; font-weight: 400; color: var(--text-2, #404855); cursor: pointer; }
.pmx__perm:hover { background: var(--hover, #eff3f7); }
.pmx__perm:has(input:checked) { color: var(--text, #141b26); }
.pmx__badge { font-size: 11px; font-weight: 700; padding: 1px 8px; border-radius: 999px; background: var(--subtle, #f6f8fb); color: var(--muted, #6d7580); white-space: nowrap; }
.pmx__badge.is-algo { background: color-mix(in srgb, var(--pmx-c) 12%, transparent); color: var(--pmx-c); }
.pmx__areacab .pmx__badge { margin-left: auto; }
.pmx__vacio { margin: 10px 0 0; color: var(--muted, #6d7580); }
.pmx [hidden], .pmx .is-oculto { display: none !important; }
</style>

<script>
(function () {
	var raiz = document.getElementById('pmx'); if (!raiz) return;
	var q = raiz.querySelector('[data-pmx-q]'), solo = false, abiertas = false;
	var $$ = function (s, el) { return Array.prototype.slice.call((el || raiz).querySelectorAll(s)); };
	var permsDe = function (el) { return $$('.pmx__perm input', el); };
	var visibles = function (el) { return permsDe(el).filter(function (i) { return !i.closest('.is-oculto'); }); };
	var filtrando = function () { return q.value.trim() !== '' || solo; };

	function marcar(lista, v) {
		lista.forEach(function (i) { i.checked = v; });
		contar();
		if (lista[0]) lista[0].dispatchEvent(new Event('change', { bubbles: true }));
	}
	function estadoChk(chk, lista) {
		var n = lista.filter(function (i) { return i.checked; }).length;
		chk.checked = lista.length > 0 && n === lista.length; chk.indeterminate = n > 0 && n < lista.length;
		return n;
	}
	function contar() {
		var total = 0;
		$$('[data-mod]').forEach(function (m) {
			var l = permsDe(m), n = estadoChk(m.querySelector('[data-chk-mod]'), l), b = m.querySelector('[data-cont-mod]');
			b.textContent = n + '/' + l.length; b.classList.toggle('is-algo', n > 0);
			m.classList.toggle('is-todo', n === l.length);
		});
		$$('[data-area]').forEach(function (a) {
			var l = permsDe(a), n = estadoChk(a.querySelector('[data-chk-area]'), l), b = a.querySelector('[data-cont-area]');
			b.textContent = n ? n + ' de ' + l.length : 'ninguno'; b.classList.toggle('is-algo', n > 0); total += n;
		});
		raiz.querySelector('[data-pmx-n]').textContent = total;
	}
	function filtrar() {
		var t = q.value.trim().toLowerCase(), hay = 0;
		$$('[data-area]').forEach(function (a) {
			var area = 0, enArea = t && a.querySelector('.pmx__areatit strong').textContent.toLowerCase().indexOf(t) >= 0;
			$$('[data-mod]', a).forEach(function (m) {
				var mq = !t || m.dataset.q.indexOf(t) >= 0, mn = 0;
				var porNombre = enArea || (t && m.querySelector('.pmx__modcab').textContent.toLowerCase().indexOf(t) >= 0);
				$$('.pmx__perm', m).forEach(function (p) {
					var ok = (!t || porNombre || p.dataset.q.indexOf(t) >= 0) && (!solo || p.querySelector('input').checked);
					p.classList.toggle('is-oculto', !ok); if (ok) mn++;
				});
				m.classList.toggle('is-oculto', !mq || !mn); if (mq && mn) area++;
			});
			a.classList.toggle('is-oculto', !area); hay += area;
			a.classList.toggle('is-abierta', filtrando() ? area > 0 : abiertas || a.classList.contains('is-abierta-manual'));
		});
		raiz.querySelector('[data-pmx-vacio]').hidden = hay > 0;
		raiz.querySelector('[data-pmx-lbl-todo]').textContent = filtrando() ? 'Marcar lo filtrado' : 'Marcar todo';
		raiz.querySelector('[data-pmx-lbl-nada]').textContent = filtrando() ? 'Quitar lo filtrado' : 'Quitar todo';
	}

	raiz.addEventListener('change', function (e) {
		var t = e.target;
		if (t.hasAttribute('data-chk-mod')) return marcar(filtrando() ? visibles(t.closest('[data-mod]')) : permsDe(t.closest('[data-mod]')), t.checked);
		if (t.hasAttribute('data-chk-area')) return marcar(filtrando() ? visibles(t.closest('[data-area]')) : permsDe(t.closest('[data-area]')), t.checked);
		if (t.name === 'permissions[]') contar();
	});
	raiz.addEventListener('click', function (e) {
		var b = e.target.closest('button'); if (!b) return;
		if (b.hasAttribute('data-toggle-area')) { var a0 = b.closest('[data-area]'); a0.classList.toggle('is-abierta'); a0.classList.toggle('is-abierta-manual', a0.classList.contains('is-abierta')); return; }
		var a = b.dataset.pmx;
		if (a === 'todo') marcar(visibles(), true);
		if (a === 'nada') marcar(visibles(), false);
		if (a === 'solo') { solo = !solo; b.setAttribute('aria-pressed', solo); filtrar(); }
		if (a === 'abrir') { abiertas = !abiertas; $$('[data-area]').forEach(function (x) { x.classList.remove('is-abierta-manual'); }); raiz.querySelector('[data-pmx-lbl-abrir]').textContent = abiertas ? 'Contraer' : 'Expandir'; filtrar(); }
	});
	var tq; q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(filtrar, 120); });
	q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
	// Abre de entrada las áreas que ya tienen permisos marcados
	$$('[data-area]').forEach(function (a) { if (permsDe(a).some(function (i) { return i.checked; })) a.classList.add('is-abierta', 'is-abierta-manual'); });
	contar();
})();
</script>
