{{-- Compras · Catálogo de productos con precios por proveedor --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Catálogo de compras')

@section('page_heading')
	<div class="row">
		<span id="titulo">Catálogo de productos</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<button type="button" class="btn btn-default" data-cp-open="dlgImport" title="Importar desde Excel"><i class="fas fa-file-excel"></i> Importar</button>
			<button type="button" class="btn btn-primary" data-cp-prod='{}' name="create" title="Nuevo producto"><i class="fas fa-plus"></i> Nuevo producto</button>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12">
		<div class="eg-kpis cp-kpis-sm">
			@foreach ([['Productos', $total, 'fas fa-boxes-stacked'], ['Activos', $activos, 'fas fa-circle-check'], ['Grupos', $grupos->count(), 'fas fa-tags'], ['Sin precio', $sinPrecio, 'fas fa-circle-exclamation']] as [$l, $v, $ic])
				<article class="eg-kpi" style="--i: {{ $loop->index }};"><header class="eg-kpi__head"><span class="eg-kpi__icon"><i class="{{ $ic }}"></i></span><span class="eg-kpi__label">{{ $l }}</span></header><div class="eg-kpi__value" data-eg-count="{{ $v }}">{{ $v }}</div></article>
			@endforeach
		</div>

		<form class="cp-toolbar" method="GET">
			<div class="cp-filters">
				<a href="{{ request()->fullUrlWithQuery(['grupo' => null, 'page' => null]) }}" class="cp-filter {{ ! $grupo ? 'is-active' : '' }}">Todos</a>
				@foreach ($grupos->take(10) as $g)<a href="{{ request()->fullUrlWithQuery(['grupo' => $g, 'page' => null]) }}" class="cp-filter {{ $grupo === $g ? 'is-active' : '' }}">{{ Str::title(Str::lower($g)) }}</a>@endforeach
			</div>
			<label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" name="q" value="{{ $q }}" placeholder="Buscar por código o descripción…"></label>
		</form>

		<div class="cp-prods">
			@forelse ($productos as $p)
				@php($cat = $p->precios->sortBy('CPRE_PRECIO'))
				<article class="cp-prod {{ $p->CPRO_ACTIVO ? '' : 'is-off' }}" style="--i: {{ $loop->index % 12 }};">
					<span class="cp-prod__img">@if($p->imagen_url)<img src="{{ $p->imagen_url }}" alt="">@else<i class="fas fa-box"></i>@endif</span>
					<div class="cp-prod__body">
						<small>{{ $p->CPRO_CODIGO }}@if($p->CPRO_GRUPO) · {{ $p->CPRO_GRUPO }}@endif</small>
						<strong>{{ $p->CPRO_DESCRIPCION }}</strong>
						<div class="cp-prod__prices">
							@forelse ($cat->take(3) as $pr)
								<span class="{{ $loop->first && $cat->count() > 1 ? 'is-best' : '' }}">{{ Str::limit($pr->CPRE_PROVEEDOR, 18) }} <b>${{ number_format($pr->CPRE_PRECIO, 0, ',', '.') }}</b></span>
							@empty
								<span class="is-none">{{ $p->CPRO_PRECIO > 0 ? 'Ref. $'.number_format($p->CPRO_PRECIO, 0, ',', '.') : 'Sin precio' }}</span>
							@endforelse
							@if ($cat->count() > 3)<span>+{{ $cat->count() - 3 }}</span>@endif
						</div>
					</div>
					<div class="cp-prod__act">
						<button type="button" class="cp-iconbtn" title="Editar" data-cp-prod='{{ json_encode(['id' => $p->CPRO_ID, 'codigo' => $p->CPRO_CODIGO, 'descripcion' => $p->CPRO_DESCRIPCION, 'grupo' => $p->CPRO_GRUPO, 'unidad' => $p->CPRO_UNIDAD, 'precio' => $p->CPRO_PRECIO, 'cuenta' => $p->CPRO_CUENTAMAYOR, 'nombre_cuenta' => $p->CPRO_NOMBRECUENTAMAYOR, 'impuestos' => $p->CPRO_INDICADORIMPUESTOS, 'activo' => $p->CPRO_ACTIVO, 'precios' => $cat->map(fn ($x) => ['proveedor' => $x->CPRE_PROVEEDOR, 'precio' => $x->CPRE_PRECIO])->values()]) }}'><i class="fas fa-pen"></i></button>
						<form method="POST" action="{{ route('compras.productos.destroy', $p->CPRO_ID) }}" onsubmit="return confirm('¿Retirar «{{ addslashes($p->CPRO_DESCRIPCION) }}» del catálogo?')">@csrf<button class="cp-iconbtn cp-iconbtn--bad" title="Retirar"><i class="far fa-trash-can"></i></button></form>
					</div>
				</article>
			@empty
				<div class="eg-empty cp-span"><i class="fas fa-boxes-stacked"></i><p>No hay productos{{ $q ? ' que coincidan con «'.$q.'»' : '' }}. Crea uno o impórtalos desde Excel.</p></div>
			@endforelse
		</div>
		<div class="cp-pager">{{ $productos->links() }}</div>
	</div>

	<dialog class="cp-dialog cp-dialog--wide" id="dlgProd">
		<form method="POST" action="{{ route('compras.productos.store') }}" enctype="multipart/form-data">@csrf
			<input type="hidden" name="id">
			<h3><i class="fas fa-box"></i> <span data-title>Nuevo producto</span></h3>
			<div class="cp-row2">
				<label class="cp-lbl">Código *<input name="codigo" required maxlength="50" class="form-control"></label>
				<label class="cp-lbl">Grupo<input name="grupo" maxlength="100" class="form-control" list="cpGrupos"></label>
			</div>
			<label class="cp-lbl">Descripción *<input name="descripcion" required maxlength="300" class="form-control"></label>
			<div class="cp-row3">
				<label class="cp-lbl">Unidad<input name="unidad" maxlength="30" class="form-control" placeholder="UND, CAJA, KG…"></label>
				<label class="cp-lbl">Precio de referencia<input name="precio" type="number" min="0" step="0.01" class="form-control"></label>
				<label class="cp-lbl">Indicador impuestos<input name="impuestos" maxlength="20" class="form-control" placeholder="IVAD05"></label>
			</div>
			<div class="cp-row2">
				<label class="cp-lbl">Cuenta mayor<input name="cuenta" maxlength="30" class="form-control"></label>
				<label class="cp-lbl">Nombre cuenta mayor<input name="nombre_cuenta" maxlength="150" class="form-control"></label>
			</div>
			<div class="cp-row2">
				<label class="cp-lbl">Foto de referencia<input type="file" name="imagen" accept="image/*" class="form-control"></label>
				<label class="cp-check cp-mt"><input type="checkbox" name="activo" value="1" checked> Activo (se puede solicitar)</label>
			</div>
			<fieldset class="cp-fs"><legend>Precios por proveedor</legend><div data-precios></div><button type="button" class="eg-btn eg-btn--line cp-btn-sm" data-addprecio><i class="fas fa-plus"></i> Agregar proveedor</button></fieldset>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
		</form>
		<datalist id="cpGrupos">@foreach ($grupos as $g)<option value="{{ $g }}">@endforeach</datalist>
	</dialog>

	<dialog class="cp-dialog" id="dlgImport">
		<form method="POST" action="{{ route('compras.productos.importar') }}" enctype="multipart/form-data">@csrf
			<h3><i class="fas fa-file-excel"></i> Importar productos</h3>
			<p class="cp-muted">Usa la plantilla: una fila por producto (o por producto y proveedor). Si el código existe, se actualiza.</p>
			<a href="{{ route('compras.productos.plantilla') }}" class="eg-link"><i class="fas fa-download"></i> Descargar plantilla</a>
			<label class="cp-drop cp-mt"><input type="file" name="archivo" required accept=".xlsx,.xls,.csv"><i class="fas fa-cloud-arrow-up"></i><span><strong>Elige el archivo Excel</strong></span></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-upload"></i> Importar</button></footer>
		</form>
	</dialog>
@endsection

@push('scripts')
<script>
(function () {
	var dlg = document.getElementById('dlgProd'), f = dlg.querySelector('form'), box = dlg.querySelector('[data-precios]');
	function row(p) {
		var d = document.createElement('div'); d.className = 'cp-prow2';
		var i = box.children.length;
		d.innerHTML = '<input class="form-control input-sm" name="precios[' + i + '][proveedor]" placeholder="Proveedor" maxlength="200"><input class="form-control input-sm" type="number" min="0" step="0.01" name="precios[' + i + '][precio]" placeholder="Precio"><button type="button" class="cp-iconbtn cp-iconbtn--bad" title="Quitar"><i class="fas fa-xmark"></i></button>';
		d.children[0].value = (p && p.proveedor) || ''; d.children[1].value = (p && p.precio) || '';
		d.querySelector('button').onclick = function () { d.remove(); };
		box.appendChild(d);
	}
	document.querySelectorAll('[data-cp-prod]').forEach(function (b) {
		b.addEventListener('click', function () {
			var p = JSON.parse(b.dataset.cpProd || '{}'); f.reset(); box.innerHTML = '';
			['id', 'codigo', 'descripcion', 'grupo', 'unidad', 'precio', 'cuenta', 'nombre_cuenta', 'impuestos'].forEach(function (k) { f.elements[k].value = p[k] == null ? '' : p[k]; });
			f.elements.activo.checked = p.id ? !!p.activo : true;
			(p.precios || []).forEach(row); if (!(p.precios || []).length) row();
			dlg.querySelector('[data-title]').textContent = p.id ? 'Editar producto' : 'Nuevo producto';
			dlg.showModal();
		});
	});
	dlg.querySelector('[data-addprecio]').onclick = function () { row(); };
	document.querySelectorAll('[data-cp-open]').forEach(function (b) { b.addEventListener('click', function () { document.getElementById(b.dataset.cpOpen).showModal(); }); });
	document.querySelectorAll('[data-cp-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
})();
</script>
@endpush
