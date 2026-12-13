{{-- Mantenimiento · Ejecutar y cerrar la OT (pensado para el celular): checklist, lectura, repuestos, mano de obra, parada, falla, fotos --}}
@extends('nucleo.layouts.menu')
@section('title', '/ OT '.str_pad($o->ORTR_ID, 6, '0', STR_PAD_LEFT))
@section('page_heading')
	<div class="row">
		<span id="titulo">OT {{ str_pad($o->ORTR_ID, 6, '0', STR_PAD_LEFT) }} <span class="cp-h-sub">{{ $o->ACFI_CODIGO }}</span></span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('mtto.equipos.show', $o->ACFI_ID) }}"><i class="fas fa-file-medical"></i> Hoja de vida</a>
			<a class="btn btn-default" href="{{ url('cnfg-activosfijos/activosfichas/'.$o->ACFI_ID) }}" title="Compras de repuestos y acta en Activos"><i class="fas fa-cart-flatbed"></i> Compras</a>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@php
	$t = $TIPOS_OT[$o->ORTR_TIPO ?? 'CORRECTIVO'] ?? $TIPOS_OT['CORRECTIVO'];
	$und = ['HORAS' => 'h', 'KM' => 'km'][$o->MEDIDOR] ?? '';
	$cerrada = $etapa === 'cerrada';
	$puede = $gestiona && ! $cerrada;
	$n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.');
	$filas = $insumos->map(fn ($i) => ['id' => $i->MAIN_ID, 'descripcion' => $i->MAIN_DESCRIPCION, 'cantidad' => (float) $i->MAIN_CANTIDAD, 'unidad' => $i->MAIN_UNIDADMEDIDA, 'valor_unitario' => $i->MAIN_VALORUNITARIO !== null ? (float) $i->MAIN_VALORUNITARIO : null, 'prod_id' => $i->PROD_ID, 'cpro_id' => $i->CPRO_ID, 'compra' => (bool) $i->PROV_ID])->values();
@endphp
<div class="col-xs-12 mt">
<div class="mt-exec">
	@if ($errors->any())<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>@endif

	<section class="eg-card mt-exec__hero" style="--k: {{ $t['color'] }};">
		<i class="{{ $o->MTTI_ICONO ?: $t['icon'] }}"></i>
		<div style="min-width:0">
			<span class="mt-ot__top" style="margin-bottom:3px"><span class="mt-tipoot" style="color:{{ $t['color'] }}"><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}</span>
				@if (! $cerrada)<span class="mt-prio mt-prio--{{ $o->ORTR_PRIORIDAD ?? 'MEDIA' }}">Prioridad {{ strtolower($o->ORTR_PRIORIDAD ?? 'media') }}</span>@endif</span>
			<h2>{{ $o->MTPL_NOMBRE ?: Str::limit($o->ORTR_DESCRIPCION, 90) }}</h2>
			<p><a href="{{ route('mtto.equipos.show', $o->ACFI_ID) }}"><b>{{ $o->ACFI_CODIGO }}</b> {{ $o->ACFI_DESCRIPCION }}</a>
				@if ($o->ORTR_FECHAESTIMADA) · para el {{ \Carbon\Carbon::parse($o->ORTR_FECHAESTIMADA)->format('d/m/Y') }}@endif
				@if ($o->ORTR_ORIGEN) · origen: {{ Str::lower($o->ORTR_ORIGEN) }}@endif</p>
			@if ($o->MTPL_NOMBRE && $o->ORTR_DESCRIPCION)<p style="margin-top:4px">{{ Str::limit($o->ORTR_DESCRIPCION, 220) }}</p>@endif
		</div>
	</section>

	@if ($cerrada)
		<div class="mt-cerrada"><i class="fas fa-circle-check"></i><div><b>Orden cerrada el {{ \Carbon\Carbon::parse($o->ORTR_FECHACIERRE)->format('d/m/Y H:i') }}</b><br>
			@if ($o->ORTR_LECTURA !== null)Lectura {{ $n($o->ORTR_LECTURA) }} {{ $und }} · @endif Costo $ {{ $n($costo) }}@if ($o->ORTR_HORASPARADA) · {{ $n($o->ORTR_HORASPARADA, 1) }} h de parada @endif @if ($o->ORTR_TECNICO) · {{ $o->ORTR_TECNICO }}@endif</div></div>
	@elseif ($etapa === 'pendiente' && $gestiona)
		<form method="post" action="{{ route('mtto.ordenes.iniciar', $o->ORTR_ID) }}" class="eg-card" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px" data-mt-once>
			@csrf
			<i class="fas fa-play" style="color:var(--info)"></i><b style="flex:1;min-width:160px">¿Empieza el trabajo?</b>
			<label style="margin:0;display:flex;align-items:center;gap:6px;font-weight:600;font-size:13px"><input type="checkbox" name="detener" value="1" @checked($o->ORTR_TIPO === 'CORRECTIVO')> El equipo queda detenido</label>
			<button class="mt-btn mt-btn--pri"><i class="fas fa-play"></i> Empezar</button>
		</form>
	@endif

	<form method="post" action="{{ route('mtto.ordenes.cerrar', $o->ORTR_ID) }}" enctype="multipart/form-data" id="mtExec" data-mt-once>
		@csrf
		{{-- Checklist --}}
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-list-check"></i> Tareas</h3>
			@if ($checklist->count())
				@php($hechas = $checklist->where('hecho', true)->count())
				<div class="mt-progreso"><span id="mtChkTxt">{{ $hechas }} de {{ $checklist->count() }}</span><span class="mt-bar" style="--s: var(--success); --p: {{ $checklist->count() ? round($hechas / $checklist->count() * 100) : 0 }}%" id="mtChkBar"><span></span></span></div>
			@endif
			<ul class="mt-checks" id="mtChecks">
				@foreach ($checklist as $i => $c)
					<li><label class="mt-check"><input type="hidden" name="checklist[{{ $i }}][tarea]" value="{{ $c['tarea'] }}"><input type="checkbox" name="checklist[{{ $i }}][hecho]" value="1" @checked($c['hecho']) @disabled(! $puede)><span class="mt-check__box"><i class="fas fa-check"></i></span><span>{{ $c['tarea'] }}</span></label></li>
				@endforeach
			</ul>
			@if ($puede)
				<div style="display:flex;gap:8px;margin-top:8px"><input class="mt-in mt-in--sm" id="mtNuevaTarea" placeholder="Agregar otra tarea hecha…" maxlength="300"><button type="button" class="mt-btn mt-btn--sm" id="mtAddTarea"><i class="fas fa-plus"></i></button></div>
			@elseif (! $checklist->count())
				<p class="mt-muted" style="margin:0">Sin tareas registradas.</p>
			@endif
		</section>

		{{-- Lectura --}}
		@if ($und)
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-gauge"></i> {{ $o->MEDIDOR === 'KM' ? 'Odómetro' : 'Horómetro' }} <small>Última: {{ $e && $e->ACFI_LECTURAACTUAL !== null ? $n($e->ACFI_LECTURAACTUAL).' '.$und : 'sin lecturas' }}</small></h3>
				@if ($cerrada)
					<p style="margin:0;font-size:15px"><b>{{ $o->ORTR_LECTURA !== null ? $n($o->ORTR_LECTURA).' '.$und : '—' }}</b></p>
				@else
					<label class="mt-campo"><span>Lectura al terminar <small>(recomendado: reinicia el conteo desde aquí)</small></span><span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" inputmode="decimal" name="lectura" value="{{ old('lectura') }}" data-actual="{{ $e && $e->ACFI_LECTURAACTUAL !== null ? (float) $e->ACFI_LECTURAACTUAL : '' }}" data-und="{{ $und }}" placeholder="{{ $e && $e->ACFI_LECTURAACTUAL !== null ? number_format((float) $e->ACFI_LECTURAACTUAL, 1, '.', '') : '' }}" @disabled(! $puede)><em>{{ $und }}</em></span></label>
				@endif
			</section>
		@endif

		{{-- Repuestos --}}
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-boxes-stacked"></i> Repuestos e insumos @if ($compras > 0)<small>Compras: $ {{ $n($compras) }}</small>@endif</h3>
			<div class="mt-reps" id="mtReps"></div>
			@if ($puede)
				<div class="mt-ac" id="mtRepBusca" style="margin-top:8px">
					<input type="search" class="mt-in" placeholder="Buscar repuesto en inventario o escribir uno nuevo…" aria-label="Buscar repuesto">
					<div class="mt-ac__list"></div>
				</div>
			@endif
			<div class="mt-total"><span>Repuestos</span><b id="mtRepTotal">$ 0</b></div>
		</section>

		{{-- Mano de obra y parada --}}
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-user-gear"></i> Mano de obra y parada</h3>
			<div class="mt-campos">
				<label class="mt-campo"><span>Técnico o taller</span><input class="mt-in" name="tecnico" value="{{ old('tecnico', $o->ORTR_TECNICO) }}" maxlength="120" list="mtTecnicos" @disabled(! $puede)></label>
				<datalist id="mtTecnicos">@foreach ($tecnicos as $tt)<option value="{{ $tt }}">@endforeach</datalist>
				<label class="mt-campo"><span>Técnico interno</span><select class="mt-in" name="TERC_ID" @disabled(! $puede)><option value="">—</option>@foreach ($personas as $id => $p)<option value="{{ $id }}" @selected(old('TERC_ID', $o->TERC_ID) == $id)>{{ $p }}</option>@endforeach</select></label>
				<label class="mt-campo"><span>Costo de mano de obra</span><span class="mt-addon"><input class="mt-in" type="number" min="0" step="1000" inputmode="numeric" name="costo_mano_obra" id="mtMO" value="{{ old('costo_mano_obra', $o->ORTR_COSTOMANOOBRA !== null ? (int) $o->ORTR_COSTOMANOOBRA : '') }}" @disabled(! $puede)><em>$</em></span></label>
				<label class="mt-campo"><span>Horas que estuvo parado</span><span class="mt-addon"><input class="mt-in" type="number" min="0" step="0.5" inputmode="decimal" name="horas_parada" value="{{ old('horas_parada', $o->ORTR_HORASPARADA) }}" @disabled(! $puede)><em>h</em></span></label>
			</div>
		</section>

		{{-- Falla / hallazgos --}}
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-magnifying-glass"></i> {{ $o->ORTR_TIPO === 'CORRECTIVO' ? 'Falla y causa' : 'Hallazgos' }}</h3>
			<textarea class="mt-in" name="falla" rows="3" maxlength="2000" placeholder="{{ $o->ORTR_TIPO === 'CORRECTIVO' ? '¿Qué se dañó y por qué? ¿Qué se hizo?' : '¿Encontró algo para corregir después?' }}" @disabled(! $puede)>{{ old('falla', $o->ORTR_FALLA) }}</textarea>
			<label class="mt-campo" style="margin-top:10px"><span>Observaciones</span><input class="mt-in" name="observaciones" maxlength="300" value="{{ old('observaciones', $o->ORTR_OBSERVACIONES) }}" @disabled(! $puede)></label>
		</section>

		{{-- Fotos y acta --}}
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-camera"></i> Fotos y acta</h3>
			<div class="mt-fotos" id="mtFotos">
				@foreach ($fotos as $f)
					<a class="mt-foto" href="{{ $f['url'] }}" target="_blank" title="{{ $f['nombre'] }}">@if ($f['pdf'])<span style="display:grid;place-items:center;height:100%;color:var(--danger);font-size:26px"><i class="fas fa-file-pdf"></i></span>@else<img src="{{ $f['url'] }}" alt="Foto de la OT" loading="lazy">@endif</a>
				@endforeach
				@if ($puede)
					<label class="mt-foto mt-foto--add"><span><i class="fas fa-camera"></i>Tomar o subir</span><input type="file" name="fotos[]" accept="image/*,application/pdf" multiple id="mtFotoIn"></label>
				@endif
				@if (! $puede && ! count($fotos))<p class="mt-muted" style="margin:0">Sin fotos.</p>@endif
			</div>
		</section>

		@if ($puede)
			@if ($otrasRutinas->count())
				<section class="eg-card">
					<h3 class="mt-h"><i class="fas fa-calendar-check"></i> ¿Hizo otra rutina en la misma visita? <small>Su conteo también se reinicia</small></h3>
					<ul class="mt-checks">
						@foreach ($otrasRutinas as $r)
							@php($rs = $ESTADOS[$r->MTPR_ESTADO ?? 'SIN DATOS'] ?? $ESTADOS['SIN DATOS'])
							<li><label class="mt-check"><input type="checkbox" name="planes[]" value="{{ $r->MTPL_ID }}"><span class="mt-check__box"><i class="fas fa-check"></i></span><span>{{ $r->MTPL_NOMBRE }} <span class="mt-st {{ $rs['clase'] }}" style="margin-left:4px">{{ $rs['label'] }}</span></span></label></li>
						@endforeach
					</ul>
				</section>
			@endif
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-flag-checkered"></i> Al cerrar</h3>
				<div class="mt-campos">
					<div class="mt-campo"><span>El equipo queda</span>
						<div class="mt-seg">
							<label style="--k: var(--success)"><input type="radio" name="estado_operativo" value="OPERATIVO" checked><span><i class="fas fa-circle-play"></i> Operativo</span></label>
							<label style="--k: var(--danger)"><input type="radio" name="estado_operativo" value="FUERA DE SERVICIO"><span><i class="fas fa-circle-stop"></i> Fuera de servicio</span></label>
						</div>
					</div>
					<label class="mt-campo"><span>Fecha y hora del cierre</span><input class="mt-in" type="datetime-local" name="fecha" value="{{ old('fecha', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}"></label>
				</div>
			</section>

			<div class="mt-sticky">
				<div class="mt-sticky__in">
					<span class="mt-sticky__txt">Total <b id="mtTotal">$ 0</b></span>
					<button type="submit" class="mt-btn" formaction="{{ route('mtto.ordenes.guardar', $o->ORTR_ID) }}" formnovalidate><i class="fas fa-floppy-disk"></i> <span class="hidden-xs">Guardar </span>avance</button>
					<button type="submit" class="mt-btn mt-btn--ok mt-btn--lg" id="mtCerrar"><i class="fas fa-check-double"></i> Cerrar orden</button>
				</div>
			</div>
		@endif
	</form>
</div>
</div>
<script>window.MT_REPS = @json($filas); window.MT_PUEDE = @json($puede);</script>
@endsection

@push('scripts')
<script>
(function () {
	var form = document.getElementById('mtExec'); if (!form) return;
	var esc = MT.esc, puede = window.MT_PUEDE, reps = document.getElementById('mtReps'), n = 0;

	// Checklist: progreso y tareas extra
	var checks = document.getElementById('mtChecks');
	function progreso() {
		var t = checks.querySelectorAll('input[type=checkbox]'), h = checks.querySelectorAll('input[type=checkbox]:checked');
		var txt = document.getElementById('mtChkTxt'), bar = document.getElementById('mtChkBar');
		if (txt) txt.textContent = h.length + ' de ' + t.length;
		if (bar) bar.style.setProperty('--p', (t.length ? Math.round(h.length / t.length * 100) : 0) + '%');
	}
	checks.addEventListener('change', progreso);
	var addT = document.getElementById('mtAddTarea');
	if (addT) {
		var inT = document.getElementById('mtNuevaTarea');
		var agregar = function () {
			var v = inT.value.trim(); if (!v) return;
			var i = checks.children.length + 100;
			var li = document.createElement('li');
			li.innerHTML = '<label class="mt-check"><input type="hidden" name="checklist[' + i + '][tarea]" value="' + esc(v) + '"><input type="checkbox" name="checklist[' + i + '][hecho]" value="1" checked><span class="mt-check__box"><i class="fas fa-check"></i></span><span>' + esc(v) + '</span></label>';
			checks.appendChild(li); inT.value = ''; progreso();
		};
		addT.addEventListener('click', agregar);
		inT.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); agregar(); } });
	}

	// Repuestos
	function fila(r) {
		var i = n++, div = document.createElement('div');
		div.className = 'mt-rep';
		var dis = puede ? '' : ' disabled';
		div.innerHTML =
			'<div class="mt-rep__desc"><input type="hidden" name="insumos[' + i + '][id]" value="' + esc(r.id || '') + '"><input type="hidden" name="insumos[' + i + '][prod_id]" value="' + esc(r.prod_id || '') + '"><input type="hidden" name="insumos[' + i + '][cpro_id]" value="' + esc(r.cpro_id || '') + '">' +
			'<input class="mt-in mt-in--sm" name="insumos[' + i + '][descripcion]" value="' + esc(r.descripcion) + '" maxlength="300" aria-label="Repuesto"' + dis + '>' + (r.compra ? '<small><i class="fas fa-cart-flatbed"></i> Con compra en Activos</small>' : (r.fuente ? '<small>' + esc(r.fuente) + '</small>' : '')) + '</div>' +
			'<input class="mt-in mt-in--sm" type="number" min="0" step="1" inputmode="numeric" name="insumos[' + i + '][cantidad]" value="' + esc(r.cantidad || 1) + '" aria-label="Cantidad" title="Cantidad"' + dis + '>' +
			'<input class="mt-in mt-in--sm mt-rep__unit" name="insumos[' + i + '][unidad]" value="' + esc(r.unidad || 'UND') + '" maxlength="10" aria-label="Unidad" title="Unidad"' + dis + '>' +
			'<input class="mt-in mt-in--sm" type="number" min="0" step="100" inputmode="numeric" name="insumos[' + i + '][valor_unitario]" value="' + esc(r.valor_unitario == null ? '' : Math.round(r.valor_unitario)) + '" placeholder="$ c/u" aria-label="Valor unitario" title="Valor unitario"' + dis + '>' +
			(puede && !r.compra ? '<button type="button" class="mt-iconbtn mt-iconbtn--bad" title="Quitar" aria-label="Quitar"><i class="fas fa-trash"></i></button>' : '<span></span>');
		var rm = div.querySelector('button'); if (rm) rm.addEventListener('click', function () { div.remove(); total(); });
		reps.appendChild(div); total();
		return div;
	}
	function total() {
		var t = 0;
		reps.querySelectorAll('.mt-rep').forEach(function (d) { var c = parseFloat(d.querySelector('[name$="[cantidad]"]').value) || 0, v = parseFloat(d.querySelector('[name$="[valor_unitario]"]').value) || 0; t += Math.ceil(c) * v; });
		document.getElementById('mtRepTotal').textContent = MT.pesos(t);
		var mo = document.getElementById('mtMO'), tt = document.getElementById('mtTotal');
		if (tt) tt.textContent = MT.pesos(t + (parseFloat(mo && mo.value) || 0));
	}
	reps.addEventListener('input', total);
	var mo = document.getElementById('mtMO'); if (mo) mo.addEventListener('input', total);
	(window.MT_REPS || []).forEach(fila);
	if (!(window.MT_REPS || []).length && !puede) reps.innerHTML = '<p class="mt-muted" style="margin:0">Sin repuestos.</p>';

	var busca = document.getElementById('mtRepBusca');
	if (busca) {
		var inp = busca.querySelector('input');
		MT.ac(busca, {
			url: @json(route('mtto.repuestos.buscar')), min: 2,
			extra: function (q) { return [{ nuevo: true, descripcion: q.toUpperCase(), unidad: 'UND', fuente: 'Nuevo' }]; },
			render: function (it) { return it.nuevo ? '<i class="fas fa-plus"></i><span><b>Agregar «' + esc(it.descripcion) + '»</b><small>Repuesto nuevo, sin inventario</small></span><em></em>' : '<i class="fas fa-' + (it.fuente === 'Inventario' ? 'warehouse' : (it.fuente === 'Usado antes' ? 'clock-rotate-left' : 'cart-shopping')) + '"></i><span><b>' + esc(it.descripcion) + '</b><small>' + esc(it.fuente) + (it.codigo ? ' · ' + esc(it.codigo) : '') + '</small></span><em>' + (it.valor ? MT.pesos(it.valor) : '') + '</em>'; },
			pick: function (it) { var d = fila({ descripcion: it.descripcion, unidad: it.unidad, valor_unitario: it.valor || null, prod_id: it.prod_id, cpro_id: it.cpro_id, cantidad: 1, fuente: it.nuevo ? '' : it.fuente }); inp.value = ''; var c = d.querySelector('[name$="[cantidad]"]'); c.focus(); c.select(); },
		});
		inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
	}

	// Fotos: vista previa antes de subir
	var fin = document.getElementById('mtFotoIn');
	if (fin) fin.addEventListener('change', function () {
		var cont = document.getElementById('mtFotos');
		cont.querySelectorAll('.mt-foto.is-nueva').forEach(function (x) { x.remove(); });
		[].forEach.call(fin.files, function (f) {
			var a = document.createElement('span'); a.className = 'mt-foto is-nueva';
			if (/^image\//.test(f.type)) { var img = document.createElement('img'); img.src = URL.createObjectURL(f); img.alt = f.name; a.appendChild(img); }
			else a.innerHTML = '<span style="display:grid;place-items:center;height:100%;color:var(--danger);font-size:26px"><i class="fas fa-file-pdf"></i></span>';
			cont.insertBefore(a, fin.closest('label'));
		});
	});

	// Confirmar cierre si faltan tareas
	var cerrar = document.getElementById('mtCerrar');
	if (cerrar) cerrar.addEventListener('click', function (e) {
		var faltan = checks.querySelectorAll('input[type=checkbox]:not(:checked)').length;
		if (faltan && !confirm('Quedan ' + faltan + ' tareas sin marcar. ¿Cerrar la orden de todas formas?')) { e.preventDefault(); return; }
		// La lectura reinicia el conteo: si es menor o salta demasiado, se pide confirmar (p. ej. «1068.5» leído como 10.685).
		var l = form.querySelector('input[name=lectura]');
		if (l && l.value !== '' && l.dataset.actual !== '') {
			var v = parseFloat(l.value), a = parseFloat(l.dataset.actual), lim = l.dataset.und === 'km' ? 5000 : 200;
			if ((v < a || v - a > lim) && !confirm('La lectura ' + MT.num(v) + ' ' + l.dataset.und + ' es muy distinta de la última (' + MT.num(a) + ' ' + l.dataset.und + '). ¿Es correcta? Use coma para decimales: 1068,5')) { e.preventDefault(); }
		}
	});
})();
</script>
@endpush
