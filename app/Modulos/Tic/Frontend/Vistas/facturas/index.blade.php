{{-- Plataforma TI · Facturas de proveedores de TI (§3.11). Carga manual con PDF/XML; sin Gmail. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Facturas TI')

@php($m = fn ($v) => '$'.number_format(round((float) $v), 0, ',', '.'))
@php($tono = ['Por revisar' => 'pti-badge--bad', 'Por clasificar' => 'pti-badge--warn', 'Procesada' => 'pti-badge--ok'])
@php($datos = fn ($f) => json_encode(['proveedor' => $f->TIFA_PROVEEDOR, 'nit' => $f->TIFA_NIT, 'numero' => $f->TIFA_NUMERO, 'fecha' => $f->TIFA_FECHA?->format('Y-m-d'), 'empresa' => $f->TIFA_EMPRESA,
	'categoria' => $f->TIFA_CATEGORIA === $noTi ? '' : $f->TIFA_CATEGORIA, 'concepto' => $f->TIFA_CONCEPTO, 'total' => $f->TIFA_TOTAL, 'version' => (string) ($f->TIFA_FECHAMODIFICADO ?? $f->TIFA_FECHACREADO)]))

@section('page_heading')
	<div class="row">
		<span id="titulo">Facturas de proveedores de TI</span>
		<span id="btns-top" class="pull-right">
			@if ($puedeEditar)<button type="button" class="btn btn-primary" data-pti-abrir="dlgNueva" data-pti-reset><i class="fas fa-plus"></i> Registrar factura</button>@endif
		</span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.errores')
		<p class="pti-intro">Solo cuentan las facturas de proveedores de TI. La primera vez que aparece un proveedor se le asigna una categoría del presupuesto (o «{{ $noTi }}») y desde ahí sus facturas entran solas. Las facturas en estado Procesada son el gasto real que se compara con el presupuesto.
			Lectura automática desde el correo: {{ $lecturaActiva ? 'activa' : 'apagada' }} (las facturas se registran aquí).</p>

		<div class="eg-kpis">
			@include('tic::administracion.partials.kpi', ['i' => 0, 'k' => ['label' => 'Por revisar o clasificar', 'icon' => 'fas fa-inbox', 'display' => $pendientes->count(), 'status' => $pendientes->count() ? 'warn' : 'ok']])
			@include('tic::administracion.partials.kpi', ['i' => 1, 'k' => ['label' => 'Procesadas', 'icon' => 'fas fa-file-circle-check', 'display' => number_format($procesadas, 0, ',', '.')]])
			@include('tic::administracion.partials.kpi', ['i' => 2, 'k' => ['label' => 'Ignoradas (no son de TI)', 'icon' => 'fas fa-ban', 'display' => $ignoradas]])
			@include('tic::administracion.partials.kpi', ['i' => 3, 'k' => ['label' => 'Proveedores con categoría', 'icon' => 'fas fa-building', 'display' => $proveedores->count()]])
		</div>

		<section class="eg-card pti-card">
			<div class="cp-toolbar" style="margin-bottom:8px">
				<h3 class="cp-h3" style="margin:0"><i class="fas fa-inbox"></i> Por revisar o clasificar ({{ $pendientes->count() }})</h3>
				@if ($puedeEditar && $hayBasura)
					<form method="POST" action="{{ route('tic.pti.facturas.limpiar') }}" data-pti-confirmar="Las que están «Por revisar» sin NIT ni número pasan a Ignorada. ¿Continuar?">@csrf<button class="eg-btn eg-btn--line"><i class="fas fa-broom"></i> Descartar los que no son factura</button></form>
				@endif
			</div>
			@if ($pendientes->isEmpty())
				<p class="cp-muted">Nada pendiente.</p>
			@else
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Fecha</th><th>Proveedor</th><th class="pti-ocultar-cel">Compañía</th><th>Categoría</th><th class="num">Total</th><th>Estado</th></tr></thead>
					<tbody>
						@foreach ($pendientes as $f)
							<tr @if($puedeEditar) data-pti-abrir="dlgRevisar" data-pti-datos="{{ $datos($f) }}" data-pti-accion="{{ route('tic.pti.facturas.update', $f->TIFA_ID) }}" style="cursor:pointer" @endif>
								<td>{{ $f->TIFA_FECHA?->format('d/m/Y') ?? '—' }}</td><td>{{ $f->TIFA_PROVEEDOR ?: '—' }}<span class="pti-sub">{{ $f->TIFA_NIT }} {{ $f->TIFA_NUMERO ? '· '.$f->TIFA_NUMERO : '' }}</span></td>
								<td class="pti-ocultar-cel">{{ $f->TIFA_EMPRESA ?: '—' }}</td><td>{{ $f->TIFA_CATEGORIA ?: '—' }}</td><td class="num">{{ $f->TIFA_TOTAL ? $m($f->TIFA_TOTAL) : '—' }}</td>
								<td><span class="pti-badge {{ $tono[$f->TIFA_ESTADO] ?? '' }}">{{ $f->TIFA_ESTADO }}</span></td>
							</tr>
						@endforeach
					</tbody>
				</table></div>
				@if ($puedeEditar)<p class="pti-nota">Toca una fila para completarla.</p>@endif
			@endif
		</section>

		<div class="pti-grid2">
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-calendar"></i> Gasto por mes (procesadas)</h3>
				@if (! $porMes)
					<p class="cp-muted">Todavía no hay facturas procesadas.</p>
				@else
					<div class="table-responsive"><table class="table pti-tabla">
						<thead><tr><th>Mes</th><th class="num">Facturas</th><th class="num">Total facturado</th></tr></thead>
						<tbody>@foreach (array_slice($porMes, 0, 24) as $x)
							<tr><td>{{ $x['mes'] }}<span class="pti-sub">@foreach ($x['empresas'] as $e => $t){{ $e }}: {{ $m($t) }}@if(! $loop->last) · @endif @endforeach</span></td><td class="num">{{ $x['n'] }}</td><td class="num"><strong>{{ $m($x['total']) }}</strong></td></tr>
						@endforeach</tbody>
					</table></div>
				@endif
			</section>
			<section class="eg-card pti-card" id="proveedores">
				<div class="cp-toolbar" style="margin-bottom:8px">
					<h3 class="cp-h3" style="margin:0"><i class="fas fa-building"></i> Proveedores (NIT → categoría)</h3>
					@if ($puedeEditar)<button type="button" class="eg-btn eg-btn--line" data-pti-abrir="dlgProveedor" data-pti-reset data-pti-accion="{{ route('tic.pti.facturas.proveedores.store') }}"><i class="fas fa-plus"></i> Agregar</button>@endif
				</div>
				@if ($proveedores->isEmpty())
					<p class="cp-muted">Aún no hay proveedores. Se aprenden solos al clasificar la primera factura de cada NIT.</p>
				@else
					<div class="table-responsive"><table class="table pti-tabla">
						<thead><tr><th>Proveedor</th><th>Categoría</th><th class="num">Facturas</th>@if($puedeEditar)<th></th>@endif</tr></thead>
						<tbody>@foreach ($proveedores as $p)
							<tr><td>{{ $p->TIPV_NOMBRE ?: '—' }}<span class="pti-sub">NIT {{ $p->TIPV_NIT }}</span></td>
								<td><span class="pti-badge {{ $p->TIPV_CATEGORIA === $noTi ? '' : 'pti-badge--info' }}">{{ $p->TIPV_CATEGORIA }}</span></td>
								<td class="num">{{ $facturasPorNit[$p->TIPV_NIT] ?? 0 }}</td>
								@if ($puedeEditar)<td class="num"><div class="pti-acciones" style="justify-content:flex-end">
									<button type="button" class="cp-iconbtn" title="Editar" data-pti-abrir="dlgProveedor" data-pti-accion="{{ route('tic.pti.facturas.proveedores.update', $p->TIPV_ID) }}" data-pti-datos="{{ json_encode(['nit' => $p->TIPV_NIT, 'nombre' => $p->TIPV_NOMBRE, 'categoria' => $p->TIPV_CATEGORIA, '_method' => 'PUT']) }}"><i class="fas fa-pen"></i></button>
									<form method="POST" action="{{ route('tic.pti.facturas.proveedores.destroy', $p->TIPV_ID) }}" data-pti-confirmar="¿Olvidar la categoría de este NIT?">@csrf @method('DELETE')<button class="cp-iconbtn cp-iconbtn--bad" title="Olvidar"><i class="fas fa-trash"></i></button></form>
								</div></td>@endif
							</tr>
						@endforeach</tbody>
					</table></div>
				@endif
			</section>
		</div>

		<section class="eg-card pti-card">
			<h3 class="cp-h3"><i class="fas fa-file-invoice-dollar"></i> Facturas recientes (procesadas)</h3>
			@if ($recientes->isEmpty())
				<p class="cp-muted">Sin facturas procesadas.</p>
			@else
				<div class="table-responsive"><table class="table pti-tabla">
					<thead><tr><th>Fecha</th><th>Proveedor</th><th>Factura</th><th class="pti-ocultar-cel">Compañía</th><th class="pti-ocultar-cel">Categoría</th><th class="num">Total</th><th></th></tr></thead>
					<tbody>@foreach ($recientes as $f)
						<tr @if($puedeEditar) data-pti-abrir="dlgRevisar" data-pti-datos="{{ $datos($f) }}" data-pti-accion="{{ route('tic.pti.facturas.update', $f->TIFA_ID) }}" style="cursor:pointer" @endif>
							<td>{{ $f->TIFA_FECHA?->format('d/m/Y') }}</td><td>{{ $f->TIFA_PROVEEDOR }}<span class="pti-sub">{{ $f->TIFA_CONCEPTO }}</span></td><td>{{ $f->TIFA_NUMERO }}</td>
							<td class="pti-ocultar-cel">{{ $f->TIFA_EMPRESA }}</td><td class="pti-ocultar-cel">{{ $f->TIFA_CATEGORIA }}</td><td class="num">{{ $m($f->TIFA_TOTAL) }}</td>
							<td>@if($f->TIFA_ARCHIVO)<a href="{{ route('tic.pti.facturas.archivo', $f->TIFA_ID) }}" target="_blank" class="cp-iconbtn" title="Ver archivo"><i class="fas fa-file-pdf"></i></a>@endif</td>
						</tr>
					@endforeach</tbody>
				</table></div>
			@endif
		</section>
	</div>

	@if ($puedeEditar)
		<datalist id="ptiCategorias">@foreach ($categorias as $c)<option value="{{ $c }}">@endforeach</datalist>
		<dialog class="cp-dialog cp-dialog--wide" id="dlgNueva">
			<form method="POST" action="{{ route('tic.pti.facturas.store') }}" enctype="multipart/form-data">@csrf
				<input type="hidden" name="_dlg" value="dlgNueva">
				<h3><i class="fas fa-file-invoice-dollar"></i> Registrar factura</h3>
				<div class="pti-row3">
					<label class="cp-lbl">Proveedor<input name="proveedor" maxlength="200" class="form-control" value="{{ old('proveedor') }}"></label>
					<label class="cp-lbl">NIT<input name="nit" maxlength="20" class="form-control" value="{{ old('nit') }}" placeholder="sin dígito de verificación"></label>
					<label class="cp-lbl">Número de factura<input name="numero" maxlength="40" class="form-control" value="{{ old('numero') }}"></label>
				</div>
				<div class="pti-row3">
					<label class="cp-lbl">Fecha de la factura *<input type="date" name="fecha" required class="form-control" value="{{ old('fecha') }}"></label>
					<label class="cp-lbl">Compañía<select name="empresa" class="form-control"><option value="">— elegir —</option>@foreach ($empresas as $e)<option @selected(old('empresa') === $e)>{{ $e }}</option>@endforeach</select></label>
					<label class="cp-lbl">Categoría del presupuesto<input name="categoria" list="ptiCategorias" maxlength="100" class="form-control" placeholder="Ej: Repuestos" value="{{ old('categoria') }}"></label>
				</div>
				<label class="cp-lbl">Qué se compró<input name="concepto" maxlength="200" class="form-control" value="{{ old('concepto') }}"></label>
				<div class="pti-row3">
					<label class="cp-lbl">Subtotal<input name="subtotal" inputmode="decimal" class="form-control" value="{{ old('subtotal') }}"></label>
					<label class="cp-lbl">IVA<input name="iva" inputmode="decimal" class="form-control" value="{{ old('iva') }}"></label>
					<label class="cp-lbl">Total con IVA *<input name="total" required inputmode="decimal" class="form-control" value="{{ old('total') }}"></label>
				</div>
				<label class="cp-drop"><input type="file" name="archivo" accept=".pdf,.xml,.zip,.png,.jpg,.jpeg"><i class="fas fa-cloud-arrow-up"></i><span><strong>PDF o XML de la factura</strong></span><small>hasta 10 MB</small></label>
				<p class="pti-nota">Si el NIT ya tiene categoría, se toma sola. Nota crédito: escribe el total en negativo.</p>
				<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
			</form>
		</dialog>
		<dialog class="cp-dialog cp-dialog--wide" id="dlgRevisar">
			<form method="POST" action="#">@csrf @method('PUT')
				<input type="hidden" name="_dlg" value=""><input type="hidden" name="version">
				<h3><i class="fas fa-pen-to-square"></i> Revisar factura</h3>
				<p class="pti-nota" style="margin-top:0">La categoría se aprende por proveedor: la próxima factura de este NIT entra sola.</p>
				<div class="pti-row3">
					<label class="cp-lbl">Proveedor<input name="proveedor" maxlength="200" class="form-control"></label>
					<label class="cp-lbl">NIT<input name="nit" maxlength="20" class="form-control"></label>
					<label class="cp-lbl">Fecha de la factura<input type="date" name="fecha" class="form-control"></label>
				</div>
				<div class="pti-row3">
					<label class="cp-lbl">Compañía<select name="empresa" class="form-control"><option value="">— elegir —</option>@foreach ($empresas as $e)<option>{{ $e }}</option>@endforeach</select></label>
					<label class="cp-lbl">Categoría del presupuesto<input name="categoria" list="ptiCategorias" maxlength="100" class="form-control" placeholder="Ej: Repuestos"></label>
					<label class="cp-lbl">Total con IVA<input name="total" inputmode="decimal" class="form-control"></label>
				</div>
				<label class="cp-lbl">Qué se compró<input name="concepto" maxlength="200" class="form-control"></label>
				<footer>
					<button type="submit" name="no_ti" value="1" class="eg-btn eg-btn--line" title="Ignora esta y todas las facturas de este proveedor" style="margin-right:auto"><i class="fas fa-ban"></i> {{ $noTi }}</button>
					<button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button>
				</footer>
			</form>
		</dialog>
		<dialog class="cp-dialog" id="dlgProveedor">
			<form method="POST" action="{{ route('tic.pti.facturas.proveedores.store') }}">@csrf
				<input type="hidden" name="_method" value="POST"><input type="hidden" name="_dlg" value="">
				<h3><i class="fas fa-building"></i> Proveedor</h3>
				<div class="cp-row2">
					<label class="cp-lbl">NIT *<input name="nit" required maxlength="20" class="form-control"></label>
					<label class="cp-lbl">Nombre<input name="nombre" maxlength="200" class="form-control"></label>
				</div>
				<label class="cp-lbl">Categoría del presupuesto *<input name="categoria" required list="ptiCategoriasNoTi" maxlength="100" class="form-control"></label>
				<datalist id="ptiCategoriasNoTi"><option value="{{ $noTi }}">@foreach ($categorias as $c)<option value="{{ $c }}">@endforeach</datalist>
				<p class="pti-nota">Las facturas de este NIT que esperaban categoría la toman de una vez.</p>
				<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
			</form>
		</dialog>
	@endif
	@include('tic::administracion.partials.script')
@endsection
