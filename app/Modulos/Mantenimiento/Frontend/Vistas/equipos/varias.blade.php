{{-- Mantenimiento · Crear varias unidades iguales (p. ej. 10 guadañas GUA-01…GUA-10), cada una con su código y su plan --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Crear varias unidades')
@section('page_heading')
	<div class="row">
		<span id="titulo">Crear varias unidades</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('mtto.equipos.create') }}"><i class="fas fa-circle-plus"></i> Registrar uno</a>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
<div class="col-xs-12 mt">
	<form class="eg-card mt-wiz" method="post" action="{{ route('mtto.equipos.varias.guardar') }}" id="mtVarias" data-mt-once style="max-width:820px">
		@csrf
		@if ($errors->any())
			<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
		@endif
		<p class="mt-muted" style="margin-top:0">Cada unidad queda con su propio código y su propio plan de mantenimiento. En el apuntamiento agrícola se elige cuál se usó.</p>
		<div class="mt-campos">
			<label class="mt-campo mt-campo--2"><span>Tipo de equipo <b>*</b></span>
				<select class="mt-in" name="MTTI_ID" id="mtvTipo" required>
					@foreach ($tipos as $t)<option value="{{ $t->MTTI_ID }}" data-prefijo="{{ $t->MTTI_PREFIJO }}" data-siguiente="{{ $t->siguiente }}" data-medidor="{{ $t->MTTI_MEDIDOR }}" data-nombre="{{ $t->MTTI_NOMBRE }}" @selected(old('MTTI_ID', $tipoSel) == $t->MTTI_ID)>{{ $t->MTTI_NOMBRE }} ({{ $t->MTTI_PREFIJO }}-…)</option>@endforeach
				</select>
			</label>
			<label class="mt-campo"><span>¿Cuántas? <b>*</b></span><input class="mt-in" type="number" name="cantidad" id="mtvCant" min="1" max="200" value="{{ old('cantidad', 10) }}" required inputmode="numeric"></label>
			<label class="mt-campo mt-campo--2"><span>Nombre <small>(se le suma el código; use {n} para numerar)</small></span><input class="mt-in" name="nombre" id="mtvNombre" value="{{ old('nombre') }}" maxlength="80" placeholder="Guadaña Stihl FS 450"></label>
			<label class="mt-campo"><span>Marca</span><input class="mt-in" name="marca" value="{{ old('marca') }}" maxlength="50"></label>
			<label class="mt-campo"><span>Modelo</span><input class="mt-in" name="modelo" value="{{ old('modelo') }}" maxlength="50"></label>
			<label class="mt-campo"><span>Fecha de compra</span><input class="mt-in" type="date" name="fecha_compra" value="{{ old('fecha_compra') }}" max="{{ now()->toDateString() }}"></label>
			<label class="mt-campo"><span>Ubicación</span><select class="mt-in" name="ACLO_ID"><option value="">—</option>@foreach ($ubicaciones as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></label>
			<label class="mt-campo"><span>Responsable</span><select class="mt-in" name="TERC_ID"><option value="">—</option>@foreach ($personas as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></label>
			<label class="mt-campo" id="mtvLect"><span>Lectura actual de cada una</span><span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" name="lectura" value="{{ old('lectura') }}" placeholder="0" inputmode="decimal"><em id="mtvUnd">h</em></span></label>
			<label class="mt-campo"><span>Último mantenimiento <small>(vacío = desde hoy)</small></span><input class="mt-in" type="date" name="ultimo" value="{{ old('ultimo') }}" max="{{ now()->toDateString() }}"></label>
		</div>
		<div class="mt-sec"><i class="fas fa-barcode"></i> Códigos que se van a crear</div>
		<div class="mt-codigos" id="mtvCodigos"></div>
		<div class="mt-nav">
			<a class="mt-btn" href="{{ route('mtto.equipos.index') }}">Cancelar</a>
			<button type="submit" class="mt-btn mt-btn--pri" id="mtvGuardar"><i class="fas fa-check"></i> Crear</button>
		</div>
	</form>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
	var t = document.getElementById('mtvTipo'); if (!t) return;
	var c = document.getElementById('mtvCant'), out = document.getElementById('mtvCodigos'), btn = document.getElementById('mtvGuardar');
	function pintar() {
		var o = t.selectedOptions[0], n = Math.max(0, Math.min(200, parseInt(c.value || 0, 10))), sig = o.dataset.siguiente || '', m = sig.match(/^(.*-)(\d+)$/);
		var ini = m ? parseInt(m[2], 10) : 1, pre = m ? m[1] : (o.dataset.prefijo + '-'), html = [];
		for (var i = 0; i < n; i++) { var k = ini + i; html.push('<span>' + MT.esc(pre + (k < 100 ? String(k).padStart(2, '0') : k)) + '</span>'); }
		out.innerHTML = html.join('') || '<span class="mt-muted">—</span>';
		btn.innerHTML = '<i class="fas fa-check"></i> Crear ' + n + ' ' + (n === 1 ? 'unidad' : 'unidades');
		var und = { HORAS: 'h', KM: 'km' }[o.dataset.medidor];
		document.getElementById('mtvLect').hidden = !und; document.getElementById('mtvUnd').textContent = und || '';
		document.getElementById('mtvNombre').placeholder = o.dataset.nombre;
	}
	t.addEventListener('change', pintar); c.addEventListener('input', pintar); pintar();
})();
</script>
@endpush
