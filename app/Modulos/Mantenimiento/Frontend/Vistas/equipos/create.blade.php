{{-- Mantenimiento · Registrar equipo en 3 pasos: tipo → datos mínimos → último mantenimiento (con vista previa del plan) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Registrar equipo')
@section('page_heading')
	<div class="row">
		<span id="titulo">Registrar equipo</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('mtto.equipos.varias') }}"><i class="fas fa-layer-group"></i> Crear varias unidades</a>
			<a class="btn btn-default" href="{{ route('mtto.equipos.index') }}"><i class="fas fa-gears"></i> Equipos</a>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
@php
	$porGrupo = $tipos->groupBy(fn ($t) => $t->ACGR_DESCRIPCION ?: 'OTROS');
	$json = $tipos->map(fn ($t) => [
		'id' => $t->MTTI_ID, 'clave' => $t->MTTI_CLAVE, 'nombre' => $t->MTTI_NOMBRE, 'icono' => $t->MTTI_ICONO, 'medidor' => $t->MTTI_MEDIDOR,
		'prefijo' => $t->MTTI_PREFIJO, 'siguiente' => $t->siguiente, 'campos' => $t->campos, 'plantillas' => $t->plantillas, 'grupo' => $t->ACGR_ID,
		'descripcion' => $t->MTTI_DESCRIPCION,
	])->values();
@endphp
<div class="col-xs-12 mt">
	<form class="mt-wiz" method="post" action="{{ route('mtto.equipos.store') }}" id="mtWiz" data-mt-once novalidate>
		@csrf
		<ol class="mt-pasos" id="mtPasos">
			<li class="is-on" data-p="1"><span>Tipo de equipo</span></li>
			<li data-p="2"><span>Datos</span></li>
			<li data-p="3"><span>Último mantenimiento</span></li>
		</ol>

		@if ($errors->any())
			<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div><b>Revise estos datos:</b><br>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
		@endif

		{{-- PASO 1 · Tipo --}}
		<section class="eg-card mt-paso is-on" data-paso="1">
			<h3 class="mt-h"><i class="fas fa-shapes"></i> ¿Qué equipo va a registrar?</h3>
			<label class="mt-tipos-busca"><i class="fas fa-magnifying-glass"></i><input type="search" id="mtTipoBusca" placeholder="Buscar: motor, guadaña, bus, aire…" aria-label="Buscar tipo"></label>
			@foreach ($porGrupo as $grupo => $ts)
				<div class="mt-tgrupo" data-tgrupo>{{ Str::title(Str::lower($grupo)) }}</div>
				<div class="mt-tipos">
					@foreach ($ts as $t)
						<label class="mt-tipo" data-buscar="{{ Str::lower(Str::ascii($t->MTTI_NOMBRE.' '.$t->MTTI_DESCRIPCION.' '.$grupo.' '.$t->MTTI_PREFIJO)) }}">
							<input type="radio" name="MTTI_ID" value="{{ $t->MTTI_ID }}" @checked(old('MTTI_ID', $tipoSel) == $t->MTTI_ID || old('MTTI_ID', $tipoSel) === $t->MTTI_CLAVE)>
							<span><i class="{{ $t->MTTI_ICONO ?: 'fas fa-gear' }}"></i>{{ $t->MTTI_NOMBRE }}<small>{{ count($t->plantillas) }} rutinas · {{ ['HORAS' => 'horas', 'KM' => 'km', 'NINGUNO' => 'por fecha'][$t->MTTI_MEDIDOR] ?? '' }}</small></span>
						</label>
					@endforeach
				</div>
			@endforeach
			<div class="mt-nav">
				<a class="mt-btn" href="{{ route('mtto.equipos.index') }}">Cancelar</a>
				<button type="button" class="mt-btn mt-btn--pri" data-ir="2" disabled id="mtSig1">Siguiente <i class="fas fa-arrow-right"></i></button>
			</div>
		</section>

		{{-- PASO 2 · Datos mínimos --}}
		<section class="eg-card mt-paso" data-paso="2">
			<div class="mt-tiposel" id="mtTipoSel"></div>
			<div class="mt-campos">
				<label class="mt-campo"><span>Código <small>(sale solo; puede cambiarlo)</small></span><input class="mt-in" name="codigo" id="mtCodigo" value="{{ old('codigo') }}" maxlength="20"></label>
				<label class="mt-campo mt-campo--2"><span>Nombre <b>*</b></span><input class="mt-in" name="nombre" id="mtNombre" value="{{ old('nombre') }}" maxlength="100" placeholder="Ej. Motor Yamaha 40 HP de la lancha Brisas"></label>
				<label class="mt-campo" id="mtLecturaCampo"><span id="mtLecturaLbl">Lectura actual</span>
					<span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" inputmode="decimal" name="lectura" id="mtLectura" value="{{ old('lectura') }}" placeholder="0"><em id="mtLecturaUnd">h</em></span>
				</label>
				<label class="mt-campo"><span>Marca</span><input class="mt-in" name="marca" value="{{ old('marca') }}" maxlength="50"></label>
				<label class="mt-campo"><span>Modelo</span><input class="mt-in" name="modelo" value="{{ old('modelo') }}" maxlength="50"></label>
				<label class="mt-campo"><span>Serial</span><input class="mt-in" name="serial" value="{{ old('serial') }}" maxlength="50"></label>
				<div class="mt-campo mt-campo--2" id="mtPadreCampo"><span>Pertenece a <small>(p. ej. la embarcación de este motor)</small></span>
					@include('mantenimiento::partials.equipo-picker', ['name' => 'ACFI_PADRE_ID', 'inicial' => $padre])
				</div>
				<label class="mt-campo" id="mtAliasCampo" hidden><span>Se registra en la operación como <small>(el uso entra solo)</small></span>
					<select class="mt-in" name="alias" id="mtAlias"><option value="">— No enlazar —</option>
						@foreach ($alias as $o => $g)
							<optgroup label="{{ $g['label'] }}" data-origen="{{ $o }}">
								@foreach ($g['items'] as $i)<option value="{{ $o }}|{{ $i['v'] }}" @disabled($i['usado']) @selected(old('alias') === $o.'|'.$i['v'])>{{ $i['d'] }}{{ $i['usado'] ? ' (ya es '.$i['usado'].')' : '' }}</option>@endforeach
							</optgroup>
						@endforeach
					</select>
				</label>
				<label class="mt-campo"><span>Responsable</span>
					<select class="mt-in" name="TERC_ID"><option value="">— Sin responsable —</option>@foreach ($personas as $id => $n)<option value="{{ $id }}" @selected(old('TERC_ID') == $id)>{{ $n }}</option>@endforeach</select>
				</label>
				<label class="mt-campo"><span>Ubicación</span>
					<select class="mt-in" name="ACLO_ID"><option value="">— Sin ubicación —</option>@foreach ($ubicaciones as $id => $n)<option value="{{ $id }}" @selected(old('ACLO_ID') == $id)>{{ $n }}</option>@endforeach</select>
				</label>
			</div>
			<div class="mt-sec" id="mtEspSec"><i class="fas fa-list-ul"></i> Especificaciones del tipo</div>
			<div class="mt-campos" id="mtEsp"></div>
			<details style="margin-top:14px;">
				<summary class="mt-link" style="cursor:pointer;">Más datos (compra, grupo, medidor)</summary>
				<div class="mt-campos" style="margin-top:10px;">
					<label class="mt-campo"><span>Fecha de compra</span><input class="mt-in" type="date" name="fecha_compra" value="{{ old('fecha_compra') }}" max="{{ now()->toDateString() }}"></label>
					<label class="mt-campo"><span>Precio de compra</span><span class="mt-addon"><input class="mt-in" type="number" min="0" step="1" name="precio_compra" value="{{ old('precio_compra') }}"><em>$</em></span></label>
					<label class="mt-campo"><span>Grupo de activos</span>
						<select class="mt-in" name="ACGR_ID" id="mtGrupo"><option value="">El del tipo</option>@foreach ($grupos as $g)<option value="{{ $g->ACGR_ID }}" @selected(old('ACGR_ID') == $g->ACGR_ID)>{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach</select>
					</label>
					<label class="mt-campo"><span>Medidor de uso</span>
						<select class="mt-in" name="medidor" id="mtMedidor"><option value="">El del tipo</option><option value="HORAS">Horómetro (horas)</option><option value="KM">Odómetro (km)</option><option value="NINGUNO">Ninguno (solo por fecha)</option></select>
					</label>
					<label class="mt-campo"><span>Fecha de la lectura</span><input class="mt-in" type="datetime-local" name="fecha_lectura" value="{{ old('fecha_lectura') }}"></label>
				</div>
			</details>
			<div class="mt-nav">
				<button type="button" class="mt-btn" data-ir="1"><i class="fas fa-arrow-left"></i> Atrás</button>
				<button type="button" class="mt-btn mt-btn--pri" data-ir="3">Siguiente <i class="fas fa-arrow-right"></i></button>
			</div>
		</section>

		{{-- PASO 3 · Último mantenimiento de cada rutina --}}
		<section class="eg-card mt-paso" data-paso="3">
			<h3 class="mt-h"><i class="fas fa-clock-rotate-left"></i> ¿Cuándo fue el último…? <small>Si no sabe, marque «No sé» y se cuenta desde hoy</small></h3>
			<div class="mt-ults" id="mtUlts"></div>
			<div class="mt-prev">
				<div class="mt-sec"><i class="fas fa-eye"></i> Así queda el plan <small class="mt-muted" style="font-weight:500">(valores típicos de fabricante; ajústelos después al manual)</small></div>
				<ul class="mt-list" id="mtPrev"></ul>
			</div>
			<div class="mt-nav">
				<button type="button" class="mt-btn" data-ir="2"><i class="fas fa-arrow-left"></i> Atrás</button>
				<span style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
					<button type="submit" class="mt-btn" name="despues" value="otro"><i class="fas fa-plus"></i> Guardar y registrar otro</button>
					<button type="submit" class="mt-btn" name="despues" value="hijo" id="mtGuardarHijo" hidden><i class="fas fa-gear"></i> Guardar y agregar su motor</button>
					<button type="submit" class="mt-btn mt-btn--pri" name="despues" value="ver"><i class="fas fa-check"></i> Guardar</button>
				</span>
			</div>
		</section>
	</form>
</div>
@php($mtOld = ['esp' => old('esp', []), 'ultimos' => old('ultimos', []), 'paso' => $errors->any() ? 2 : null])
<script>window.MT_TIPOS = {!! json_encode($json) !!}; window.MT_OLD = {!! json_encode($mtOld) !!};</script>
@endif
@endsection

@push('scripts')
<script>
(function () {
	var form = document.getElementById('mtWiz'); if (!form) return;
	var TIPOS = window.MT_TIPOS || [], OLD = window.MT_OLD || {}, tipo = null, paso = 1, codigoAuto = '';
	var $ = function (s) { return form.querySelector(s); }, esc = MT.esc;
	var UND = { HORAS: 'h', KM: 'km' };

	function medidor() { return $('#mtMedidor').value || (tipo ? tipo.medidor : 'NINGUNO'); }
	function ir(n) {
		if (n > 1 && !tipo) return;
		if (n === 3 && !validar2()) return;
		paso = n;
		form.querySelectorAll('[data-paso]').forEach(function (s) { s.classList.toggle('is-on', +s.dataset.paso === n); });
		form.querySelectorAll('#mtPasos li').forEach(function (l) { var p = +l.dataset.p; l.classList.toggle('is-on', p === n); l.classList.toggle('is-done', p < n); });
		if (n === 3) pintarUltimos();
		window.scrollTo({ top: 0, behavior: 'smooth' });
		var f = form.querySelector('[data-paso="' + n + '"] input:not([type=hidden]):not([type=radio]):not([type=search])'); if (f && n === 2 && !$('#mtNombre').value) setTimeout(function () { $('#mtNombre').focus(); }, 250);
	}
	function validar2() {
		var n = $('#mtNombre');
		if (!n.value.trim()) { n.value = tipo.nombre + ' ' + ($('#mtCodigo').value || tipo.siguiente); }
		return true;
	}
	form.addEventListener('click', function (e) { var b = e.target.closest('[data-ir]'); if (b) ir(+b.dataset.ir); });

	// Paso 1: elegir tipo
	function elegir(id, avanzar) {
		tipo = TIPOS.find(function (t) { return t.id == id; }) || null;
		document.getElementById('mtSig1').disabled = !tipo;
		if (!tipo) return;
		var c = $('#mtCodigo'); if (!c.value || c.value === codigoAuto) { c.value = tipo.siguiente; codigoAuto = tipo.siguiente; }
		$('#mtTipoSel').innerHTML = '<i class="' + esc(tipo.icono) + '"></i><div><b>' + esc(tipo.nombre) + '</b><span class="mt-muted">' + esc(tipo.descripcion || '') + '</span></div><button type="button" class="mt-btn mt-btn--sm" data-ir="1">Cambiar</button>';
		// Especificaciones del tipo
		var esp = $('#mtEsp'), old = OLD.esp || {};
		esp.innerHTML = (tipo.campos || []).map(function (c) {
			var v = old[c.clave] || '', nm = 'esp[' + esc(c.clave) + ']', inp;
			if (c.tipo === 'select') inp = '<select class="mt-in" name="' + nm + '"><option value="">—</option>' + (c.opciones || []).map(function (o) { return '<option' + (o === v ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select>';
			else inp = '<input class="mt-in" name="' + nm + '" value="' + esc(v) + '"' + (c.tipo === 'numero' ? ' type="number" step="any" inputmode="decimal"' : '') + ' maxlength="120">';
			if (c.unidad) inp = '<span class="mt-addon">' + inp + '<em>' + esc(c.unidad) + '</em></span>';
			return '<label class="mt-campo"><span>' + esc(c.etiqueta) + '</span>' + inp + '</label>';
		}).join('');
		$('#mtEspSec').hidden = !(tipo.campos || []).length;
		// Enlace con la operación
		var origen = /^embarcacion/.test(tipo.clave) ? 'EMBARCACION' : (/^(bus|vehiculo|moto)/.test(tipo.clave) ? 'VEHICULO' : (/^montacargas/.test(tipo.clave) ? 'MONTACARGA' : null));
		var sel = $('#mtAlias'), hay = false;
		sel.querySelectorAll('optgroup').forEach(function (g) { var on = g.dataset.origen === origen; g.hidden = !on; g.disabled = !on; hay = hay || on; });
		if (!hay) sel.value = '';
		$('#mtAliasCampo').hidden = !hay;
		$('#mtGuardarHijo').hidden = tipo.clave !== 'embarcacion';
		actualizarMedidor();
		if (avanzar) setTimeout(function () { ir(2); }, 180);
	}
	function actualizarMedidor() {
		var m = medidor();
		$('#mtLecturaCampo').hidden = !UND[m];
		$('#mtLecturaLbl').textContent = m === 'KM' ? 'Odómetro actual' : 'Horómetro actual';
		$('#mtLecturaUnd').textContent = UND[m] || '';
	}
	$('#mtMedidor').addEventListener('change', function () { actualizarMedidor(); });
	form.querySelectorAll('input[name=MTTI_ID]').forEach(function (r) { r.addEventListener('change', function () { elegir(r.value, true); }); });
	$('#mtTipoBusca').addEventListener('input', function (e) {
		var q = e.target.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
		form.querySelectorAll('.mt-tipo').forEach(function (t) { t.hidden = q && t.dataset.buscar.indexOf(q) === -1; });
		form.querySelectorAll('[data-tgrupo]').forEach(function (h) { var g = h.nextElementSibling; h.hidden = g && ![].some.call(g.children, function (c) { return !c.hidden; }); });
	});

	// Paso 3: último mantenimiento por rutina + vista previa
	function pintarUltimos() {
		var u = UND[medidor()], lect = parseFloat($('#mtLectura').value), hoy = new Date().toISOString().slice(0, 10), old = OLD.ultimos || {};
		var cont = $('#mtUlts');
		if (!(tipo.plantillas || []).length) { cont.innerHTML = '<div class="mt-empty"><i class="fas fa-book"></i>Este tipo aún no tiene rutinas en la biblioteca. Puede agregarlas después en la hoja de vida.</div>'; $('#mtPrev').innerHTML = ''; return; }
		if (cont.dataset.tipo != tipo.id) {
			cont.dataset.tipo = tipo.id;
			cont.innerHTML = tipo.plantillas.map(function (p) {
				var o = old[p.id] || {}, usaLect = u && (p.horas || p.km);
				var chips = '<span class="mt-chip"><i class="fas fa-rotate"></i>' + esc(p.intervalo) + '</span>' + (p.tipo === 'LEGAL' ? '<span class="mt-chip mt-chip--legal">Legal</span>' : (p.tipo === 'INSPECCION' ? '<span class="mt-chip mt-chip--insp">Inspección</span>' : ''));
				return '<div class="mt-ult' + (o.nose ? ' is-nose' : '') + '" data-id="' + p.id + '">' +
					'<div class="mt-ult__info"><b>' + esc(p.nombre) + '</b><div class="mt-chips">' + chips + '</div></div>' +
					'<label class="mt-campo mt-ult__in"><span>Fecha</span><input class="mt-in mt-in--sm" type="date" max="' + hoy + '" name="ultimos[' + p.id + '][fecha]" value="' + esc(o.fecha || '') + '"></label>' +
					(usaLect ? '<label class="mt-campo mt-ult__in"><span>Lectura</span><span class="mt-addon"><input class="mt-in mt-in--sm" type="number" step="0.1" min="0" inputmode="decimal" name="ultimos[' + p.id + '][lectura]" value="' + esc(o.lectura || '') + '" placeholder="' + (isNaN(lect) ? '' : lect) + '"><em>' + u + '</em></span></label>' : '<span></span>') +
					'<label class="mt-nose"><input type="checkbox" name="ultimos[' + p.id + '][nose]" value="1"' + (o.nose ? ' checked' : '') + '> No sé</label></div>';
			}).join('');
		}
		previa();
	}
	function previa() {
		var u = UND[medidor()], lect = parseFloat($('#mtLectura').value), hoy = new Date(); hoy.setHours(0, 0, 0, 0);
		var html = tipo.plantillas.map(function (p, i) {
			var fila = $('.mt-ult[data-id="' + p.id + '"]'), nose = fila.querySelector('[name$="[nose]"]').checked;
			var f = nose ? '' : fila.querySelector('[name$="[fecha]"]').value, li = fila.querySelector('[name$="[lectura]"]');
			var l = nose || !li || li.value === '' ? lect : parseFloat(li.value);
			var base = f ? new Date(f + 'T00:00:00') : hoy, pct = 0, partes = [];
			if (p.dias) { var prox = new Date(base); prox.setDate(prox.getDate() + p.dias); var falta = Math.round((prox - hoy) / 864e5); pct = Math.max(pct, (p.dias - falta) / p.dias * 100); partes.push(falta < 0 ? 'hace ' + (-falta) + ' días' : prox.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' })); }
			var cada = p.horas || p.km;
			if (cada && u) { if (isNaN(l) || isNaN(lect)) partes.push('falta lectura'); else { var proxL = l + cada; pct = Math.max(pct, (lect - l) / cada * 100); partes.push('a las ' + MT.num(proxL) + ' ' + u); } }
			var est = (cada && u && (isNaN(lect) || isNaN(l)) && !p.dias) ? ['is-sindatos', 'Sin datos'] : (pct >= 100 ? ['is-vencido', 'Vencido'] : (pct >= 85 ? ['is-proximo', 'Próximo'] : ['is-aldia', 'Al día']));
			return '<li class="mt-row ' + est[0] + '" style="--i:' + i + ';--p:' + Math.min(100, Math.max(2, pct)) + '%"><span class="mt-row__ico"><i class="fas fa-calendar-check"></i></span><span class="mt-row__tit">' + esc(p.nombre) + '</span><span class="mt-row__der"><span class="mt-st ' + est[0] + '">' + est[1] + '</span><small>' + (p.tareas ? p.tareas + ' tareas' : '') + '</small></span><span class="mt-row__sub">Próximo: ' + esc(partes.join(' o ') || '—') + '</span></li>';
		}).join('');
		$('#mtPrev').innerHTML = html;
	}
	$('#mtUlts').addEventListener('input', previa);
	$('#mtUlts').addEventListener('change', function (e) { if (e.target.name && /\[nose\]$/.test(e.target.name)) { e.target.closest('.mt-ult').classList.toggle('is-nose', e.target.checked); } previa(); });

	// Estado inicial (vuelta con errores o tipo preseleccionado)
	var pre = form.querySelector('input[name=MTTI_ID]:checked');
	if (pre) { elegir(pre.value, false); ir(OLD.paso || 2); }
	form.addEventListener('submit', function (e) { if (!tipo) { e.preventDefault(); ir(1); return; } validar2(); });
	form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'search' && paso < 3) { e.preventDefault(); ir(paso + 1); } });
})();
</script>
@endpush
