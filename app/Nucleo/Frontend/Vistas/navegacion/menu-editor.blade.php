@extends('nucleo.layouts.menu')
@section('title', '/ Sistema / Menú')

@push('head')
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link rel="stylesheet" href="{{ asset('assets/stylesheets/nestable.css') }}" media="all">
	<style>
		.nv-wrap { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 20px; align-items: start; }
		@media (max-width: 1100px) { .nv-wrap { grid-template-columns: 1fr; } }
		.nv-barra { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 12px; }
		.nv-barra input[type=search] { flex: 1 1 220px; min-width: 180px; }
		.nv-aviso { padding: 10px 14px; border-radius: 8px; background: #fff7e6; border: 1px solid #f0d9a8; margin-bottom: 12px; }
		.dd { max-width: none; }
		.dd3-content { display: flex; align-items: center; gap: 8px; min-height: 38px; height: auto; padding: 6px 8px 6px 44px; }
		.dd3-content .nv-nombre { font-weight: 600; }
		.dd3-content .nv-meta { color: #6b7780; font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 40ch; }
		.dd3-content .nv-acc { margin-left: auto; display: flex; gap: 4px; flex-shrink: 0; }
		.nv-tipo { font-size: 10px; text-transform: uppercase; letter-spacing: .05em; padding: 2px 6px; border-radius: 4px; background: #eef1f3; color: #4f5e64; }
		.nv-tipo-macro { background: #e6edf7; } .nv-tipo-proceso { background: #f4ecdc; } .nv-tipo-area { background: #e7f2ef; }
		.nv-oculto > .dd3-content { opacity: .55; }
		.nv-oculto > .dd3-content .nv-nombre::after { content: ' (oculta)'; font-weight: 400; }
		.nv-punto { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
		/* Columna derecha: queda fija DEBAJO de la barra superior y, si no cabe, se desplaza sola
		   (antes cada panel era sticky a 16 px: la barra lo tapaba y lo de abajo no se alcanzaba). */
		.nv-lateral {
			--nv-top: calc(var(--hbar-h, 64px) + var(--subnav-h, 0px) + 16px);
			position: sticky; top: var(--nv-top); max-height: calc(100vh - var(--nv-top) - 16px);
			overflow-y: auto; overscroll-behavior: contain; display: flex; flex-direction: column; gap: 16px;
			padding-right: 4px; scrollbar-width: thin;
		}
		@media (max-width: 1100px) { .nv-lateral { position: static; max-height: none; overflow: visible; padding-right: 0; } }
		.nv-panel { background: var(--surface, #fff); border: 1px solid var(--border, #e3e8ee); border-radius: var(--radius-lg, 18px); padding: 18px 20px; box-shadow: var(--shadow-sm, none); }
		.nv-panel h4 { margin-top: 0; font-weight: 800; letter-spacing: -.01em; }
		.nv-panel .form-control { border-radius: var(--radius, 12px); }
		/* Guardar / Cancelar / Eliminar siempre a la vista, aunque el formulario sea largo */
		.nv-botones { position: sticky; bottom: 0; z-index: 2; display: flex; gap: 8px; flex-wrap: wrap; margin: 16px -20px -18px; padding: 12px 20px 16px; background: var(--surface, #fff); border-top: 1px solid var(--border, #e3e8ee); border-radius: 0 0 var(--radius-lg, 18px) var(--radius-lg, 18px); }
		@media (max-width: 1100px) { .nv-botones { position: static; } }
		/* Color: muestra + selector + paleta de los colores que ya usa el menú */
		.nv-color { display: flex; gap: 8px; align-items: center; }
		.nv-color input[type=color] { flex: 0 0 44px; width: 44px; height: 38px; padding: 3px; border: 1px solid var(--border, #e3e8ee); border-radius: var(--radius, 12px); background: var(--surface, #fff); cursor: pointer; }
		.nv-color input[type=color]::-webkit-color-swatch-wrapper { padding: 0; }
		.nv-color input[type=color]::-webkit-color-swatch { border: 0; border-radius: 8px; }
		.nv-color input[type=color]::-moz-color-swatch { border: 0; border-radius: 8px; }
		.nv-paleta { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
		.nv-paleta button { width: 24px; height: 24px; padding: 0; border-radius: 7px; border: 2px solid transparent; box-shadow: inset 0 0 0 1px rgba(0,0,0,.12); cursor: pointer; }
		.nv-paleta button:hover { transform: scale(1.12); }
		.nv-paleta button.is-on { border-color: var(--text, #141b26); }
		.nv-panel label { font-weight: 600; font-size: 12px; margin: 10px 0 4px; display: block; }
		.nv-panel .form-control { width: 100%; }
		.nv-ayuda { color: #6b7780; font-size: 12px; margin-top: 2px; }
		.nv-oculta { display: none !important; }
		.nv-secciones li { display: flex; justify-content: space-between; align-items: center; padding: 4px 0; border-bottom: 1px dashed #e3e7ea; }
	</style>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">Menú</span>
	</div>
@endsection

@section('section')
	@php($tipos = ['macro' => 'Macroproceso', 'proceso' => 'Proceso', 'area' => 'Área', 'opcion' => 'Opción'])

	@unless ($activo)
		<div class="nv-aviso"><i class="fas fa-circle-info"></i> El menú todavía se toma de <code>config/areas.php</code>. Use «Restaurar desde archivo» para cargarlo aquí y poder editarlo.</div>
	@endunless

	<div class="nv-barra">
		<input type="search" id="nv-buscar" class="form-control" placeholder="Buscar opción, área o dirección…">
		<button type="button" class="btn btn-default" id="nv-expandir"><i class="fas fa-up-right-and-down-left-from-center"></i> Expandir</button>
		<button type="button" class="btn btn-default" id="nv-contraer"><i class="fas fa-down-left-and-up-right-to-center"></i> Contraer</button>
		<button type="button" class="btn btn-primary" data-nuevo="macro" data-padre=""><i class="fas fa-plus"></i> Macroproceso</button>
		<button type="button" class="btn btn-default" data-nuevo="area" data-padre=""><i class="fas fa-plus"></i> Área sin proceso</button>
		<button type="button" class="btn btn-warning" id="nv-restaurar" title="Vuelve a cargar el menú desde config/areas.php"><i class="fas fa-rotate-left"></i> Restaurar desde archivo</button>
		<a class="btn btn-link" href="{{ url('app/menu') }}" title="Árbol de la tabla «menus» de OpForce (ya no decide qué se ve)">Editor anterior</a>
	</div>

	<div class="nv-wrap">
		<div>
			<p class="nv-ayuda">Arrastre desde el asa de la izquierda para ordenar o mover. Un proceso va dentro de un macroproceso, un área dentro de un proceso y una opción dentro de un área. Las opciones las ve quien tenga su permiso (sin permiso: todos los usuarios).</p>
			<div class="dd" id="nv-arbol">
				<ol class="dd-list">
					@foreach ($arbol as $n)
						@include('nucleo::navegacion.menu-editor-nodo', ['n' => $n])
					@endforeach
				</ol>
			</div>
		</div>

		<div class="nv-lateral">
			<form class="nv-panel" id="nv-form" autocomplete="off">
				<h4 id="nv-form-titulo">Seleccione un elemento para editarlo</h4>
				<input type="hidden" name="id">
				<input type="hidden" name="tipo">
				<input type="hidden" name="padre">
				<div id="nv-campos" class="nv-oculta">
					<label>Nombre</label>
					<input class="form-control" name="nombre" required maxlength="150">

					<div data-para="macro proceso area seccion">
						<label>Clave</label>
						<input class="form-control" name="clave" maxlength="60" pattern="[a-z0-9][a-z0-9\-]*">
						<div class="nv-ayuda">Minúsculas, números y guiones. Identifica el elemento (espacio/<b>clave</b>, permisos de roles por área).</div>
					</div>

					<div data-para="opcion">
						<label>Dirección (URL)</label>
						<input class="form-control" name="url" maxlength="255" placeholder="cnfg-dotacion/inventarios">
						<label>Sección</label>
						<select class="form-control" name="seccion">
							@foreach ($secciones as $s)
								<option value="{{ $s->NAVE_CLAVE }}">{{ $s->NAVE_NOMBRE }}</option>
							@endforeach
						</select>
						<label>Permiso para verla</label>
						<select class="form-control" name="perm_id">
							<option value="">— Todos los usuarios —</option>
							@foreach ($permisos as $p)
								<option value="{{ $p->id }}">{{ $p->name }}{{ $p->display_name ? ' · '.$p->display_name : '' }}</option>
							@endforeach
						</select>
						<label><input type="checkbox" name="principal" value="1"> Acción principal del área</label>
					</div>

					<div data-para="macro proceso area opcion">
						<label>Ícono <i id="nv-icono-vista" class="fas fa-circle"></i></label>
						<input class="form-control" name="icono" maxlength="80" placeholder="fas fa-warehouse">
						<div class="nv-ayuda">Clase de Font Awesome.</div>
					</div>

					<div data-para="macro proceso area">
						<label>Color</label>
						<div class="nv-color">
							<input type="color" id="nv-color-selector" value="#4e5e8a" title="Elegir color">
							<input class="form-control" name="color" maxlength="20" placeholder="#4E5E8A">
						</div>
						<div class="nv-paleta" id="nv-paleta" aria-label="Colores usados en el menú"></div>
						<div class="nv-ayuda">Toque el cuadro para elegir cualquier color, o uno de los que ya usa el menú.</div>
					</div>

					<div data-para="proceso">
						<label>Nombre corto (barra superior)</label>
						<input class="form-control" name="corto" maxlength="60">
					</div>

					<div data-para="area">
						<label>Prefijos de URL</label>
						<textarea class="form-control" name="prefijos" rows="2" placeholder="cnfg-dotacion, otra/ruta"></textarea>
						<div class="nv-ayuda">Páginas internas (detalle, edición) que se marcan dentro de esta área.</div>
					</div>

					<div data-para="macro proceso area opcion">
						<label>Descripción</label>
						<textarea class="form-control" name="descripcion" rows="2" maxlength="2000"></textarea>
					</div>

					<label><input type="checkbox" name="activo" value="1" checked> Visible en el menú</label>

					<div class="nv-botones">
						<button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar</button>
						<button type="button" class="btn btn-default" id="nv-cancelar">Cancelar</button>
						<button type="button" class="btn btn-danger" id="nv-eliminar" style="margin-left:auto"><i class="far fa-trash-can"></i> Eliminar</button>
					</div>
				</div>
			</form>

			<div class="nv-panel">
				<h4>Secciones <small>(grupos dentro de cada área)</small></h4>
				<ul class="list-unstyled nv-secciones">
					@foreach ($secciones as $s)
						<li>
							<span>{{ $s->NAVE_NOMBRE }} <code>{{ $s->NAVE_CLAVE }}</code>@unless ($s->NAVE_ACTIVO) <em>(oculta)</em>@endunless</span>
							<button type="button" class="btn btn-xs btn-info" data-editar="{{ $s->NAVE_ID }}" data-seccion="{{ json_encode(['id' => $s->NAVE_ID, 'tipo' => 'seccion', 'nombre' => $s->NAVE_NOMBRE, 'clave' => $s->NAVE_CLAVE, 'activo' => ! empty($s->NAVE_ACTIVO)]) }}"><i class="fas fa-pen"></i></button>
						</li>
					@endforeach
				</ul>
				<button type="button" class="btn btn-default btn-sm" data-nuevo="seccion" data-padre=""><i class="fas fa-plus"></i> Sección</button>
			</div>
		</div>
	</div>
@endsection

@push('scripts')
	<script src="{{ asset('assets/scripts/jquery/jquery.nestable.js') }}"></script>
	<script>
		$(function () {
			const token = $('meta[name="csrf-token"]').attr('content');
			const base = @json(url('app/navegacion'));
			const nombres = @json($tipos + ['seccion' => 'Sección']);
			const nodos = {};
			(function indexar(lista) { (lista || []).forEach(n => { nodos[n.id] = n; indexar(n.hijos); }); })(@json($arbol));
			document.querySelectorAll('[data-seccion]').forEach(b => { const s = JSON.parse(b.dataset.seccion); nodos[s.id] = s; });

			const $form = $('#nv-form'), form = $form[0];
			const aviso = (ok, txt) => window.toastr ? toastr[ok ? 'success' : 'error'](txt) : alert(txt);
			const pedir = (url, metodo, datos) => fetch(url, {
				method: metodo,
				headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json' },
				body: datos ? JSON.stringify(datos) : null,
			}).then(async r => {
				const j = await r.json().catch(() => ({}));
				if (!r.ok) throw new Error(j.mensaje || (j.errors ? Object.values(j.errors).flat().join(' ') : j.message) || 'No se pudo guardar.');
				return j;
			});

			// ── Formulario ──
			function abrir(n) {
				form.reset();
				const d = n.datos || {};
				form.elements.id.value = n.id || '';
				form.elements.tipo.value = n.tipo;
				form.elements.padre.value = n.padre ?? '';
				form.elements.nombre.value = n.nombre || '';
				form.elements.clave.value = n.clave || '';
				form.elements.url.value = n.url || '';
				form.elements.seccion.value = n.seccion || 'otros';
				form.elements.perm_id.value = n.perm_id || '';
				form.elements.icono.value = n.icono || '';
				form.elements.color.value = n.color || '';
				form.elements.descripcion.value = n.descripcion || '';
				form.elements.corto.value = d.short || '';
				form.elements.prefijos.value = (d.prefixes || []).join(', ');
				form.elements.principal.checked = !!d.primary;
				form.elements.activo.checked = n.activo !== false;
				$('#nv-form-titulo').text((n.id ? 'Editar ' : 'Nuevo · ') + (nombres[n.tipo] || n.tipo).toLowerCase() + (n.id ? ': ' + n.nombre : ''));
				$('#nv-campos').removeClass('nv-oculta');
				$form.find('[data-para]').each(function () { $(this).toggleClass('nv-oculta', !this.dataset.para.split(' ').includes(n.tipo)); });
				$('#nv-eliminar').toggle(!!n.id);
				$('#nv-icono-vista').attr('class', form.elements.icono.value || 'fas fa-circle');
				pintarColor();
				form.elements.nombre.focus();
			}
			// ── Color: el cuadro (selector nativo) y el texto se mantienen iguales; la paleta trae los colores ya usados en el menú
			const selColor = document.getElementById('nv-color-selector');
			const hex6 = (v) => {
				v = String(v || '').trim();
				if (/^#[0-9a-f]{3}$/i.test(v)) v = '#' + v.slice(1).split('').map((c) => c + c).join('');
				return /^#[0-9a-f]{6}$/i.test(v) ? v.toLowerCase() : null;
			};
			const rgbAHex = (rgb) => { const m = String(rgb).match(/\d+/g); return m && m.length >= 3 ? '#' + m.slice(0, 3).map((x) => (+x).toString(16).padStart(2, '0')).join('') : null; };
			function pintarColor() {
				const h = hex6(form.elements.color.value);
				if (h) selColor.value = h;
				$('#nv-paleta button').each(function () { $(this).toggleClass('is-on', this.dataset.color === h); });
			}
			(function armarPaleta() {
				const vistos = new Set();
				document.querySelectorAll('#nv-arbol .nv-punto').forEach((p) => { const h = rgbAHex(getComputedStyle(p).backgroundColor); if (h && h !== '#000000' && h !== '#ffffff') vistos.add(h); });
				const caja = document.getElementById('nv-paleta');
				[...vistos].slice(0, 24).forEach((h) => {
					const b = document.createElement('button');
					b.type = 'button'; b.dataset.color = h; b.title = h.toUpperCase(); b.style.background = h;
					b.addEventListener('click', () => { form.elements.color.value = h.toUpperCase(); pintarColor(); });
					caja.appendChild(b);
				});
			})();
			selColor.addEventListener('input', () => { form.elements.color.value = selColor.value.toUpperCase(); pintarColor(); });
			$(form.elements.color).on('input', pintarColor);
			$(form.elements.icono).on('input', function () { $('#nv-icono-vista').attr('class', this.value || 'fas fa-circle'); });
			$('#nv-cancelar').on('click', () => { $('#nv-campos').addClass('nv-oculta'); $('#nv-form-titulo').text('Seleccione un elemento para editarlo'); });

			// mousedown: que el plugin de arrastre no capture el clic de los botones
			$(document).on('mousedown', '.nv-acc button', e => e.stopPropagation());
			$(document).on('click', '[data-editar]', function (e) { e.preventDefault(); e.stopPropagation(); abrir(nodos[this.dataset.editar]); });
			$(document).on('click', '[data-nuevo]', function (e) {
				e.preventDefault(); e.stopPropagation();
				abrir({ tipo: this.dataset.nuevo, padre: this.dataset.padre || '', activo: true, seccion: 'operacion' });
			});

			$form.on('submit', function (e) {
				e.preventDefault();
				const d = Object.fromEntries(new FormData(form).entries());
				d.activo = form.elements.activo.checked ? 1 : 0;
				d.principal = form.elements.principal.checked ? 1 : 0;
				d.padre = d.padre ? Number(d.padre) : null;
				d.perm_id = d.perm_id ? Number(d.perm_id) : null;
				const id = d.id; delete d.id;
				if (id) { delete d.tipo; delete d.padre; }
				pedir(id ? `${base}/nodos/${id}` : `${base}/nodos`, id ? 'PUT' : 'POST', d)
					.then(j => { aviso(true, j.mensaje); location.reload(); })
					.catch(err => aviso(false, err.message));
			});

			$('#nv-eliminar').on('click', function () {
				const id = form.elements.id.value;
				if (!id || !confirm('¿Eliminar «' + form.elements.nombre.value + '» del menú?')) return;
				pedir(`${base}/nodos/${id}`, 'DELETE').then(j => { aviso(true, j.mensaje); location.reload(); }).catch(err => aviso(false, err.message));
			});

			$('#nv-restaurar').on('click', function () {
				if (!confirm('Esto reemplaza el menú guardado por el de config/areas.php y se pierden los cambios hechos aquí. ¿Continuar?')) return;
				pedir(`${base}/restaurar`, 'POST', {}).then(j => { aviso(true, j.mensaje); location.reload(); }).catch(err => aviso(false, err.message));
			});

			// ── Arrastrar ──
			const $arbol = $('#nv-arbol');
			$arbol.nestable({ maxDepth: 4 }).nestable('collapseAll');
			let guardando = null;
			$arbol.on('change', function () {
				clearTimeout(guardando);
				guardando = setTimeout(() => {
					pedir(`${base}/ordenar`, 'POST', { arbol: JSON.stringify($arbol.nestable('serialize')) })
						.then(j => aviso(true, j.mensaje))
						.catch(err => { aviso(false, err.message); setTimeout(() => location.reload(), 1500); });
				}, 300);
			});
			$('#nv-expandir').on('click', () => $arbol.nestable('expandAll'));
			$('#nv-contraer').on('click', () => $arbol.nestable('collapseAll'));

			// ── Buscar ──
			$('#nv-buscar').on('input', function () {
				const q = this.value.trim().toLowerCase();
				if (q) $arbol.nestable('expandAll');
				$arbol.find('li.dd-item').each(function () {
					const propio = (this.dataset.texto || '').includes(q);
					const hijo = $(this).find('li.dd-item').toArray().some(li => (li.dataset.texto || '').includes(q));
					$(this).toggle(!q || propio || hijo);
				});
			});
		});
	</script>
@endpush
