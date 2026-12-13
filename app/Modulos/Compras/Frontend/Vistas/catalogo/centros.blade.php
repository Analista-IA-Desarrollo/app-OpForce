{{-- Compras · Centros de trabajo y solicitantes (datos SAP) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Centros y solicitantes')

@section('page_heading')
	<div class="row">
		<span id="titulo">Centros y solicitantes</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<button type="button" class="btn btn-default" data-cp-open="dlgImportC" title="Importar desde Excel"><i class="fas fa-file-excel"></i> Importar</button>
			<button type="button" class="btn btn-primary" data-cp-cent='{}' name="create" title="Nuevo centro"><i class="fas fa-plus"></i> Asignar centro</button>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12">
		<p class="cp-intro"><i class="fas fa-circle-info"></i> Cada solicitante puede tener uno o varios centros de trabajo. Al pedir, {{ config('areas.brand.name', 'OpForce') }} completa solo el cliente, contrato, unidad de negocio, proyecto y sucursal de cada ítem.</p>
		<form class="cp-toolbar" method="GET"><span></span><label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" name="q" value="{{ $q }}" placeholder="Buscar centro, persona o correo…"></label></form>
		<div class="eg-card">
			<div class="table-responsive"><table class="table">
				<thead><tr><th>Centro de trabajo</th><th>Solicitante</th><th>Cliente</th><th>Contrato</th><th>Unidad de negocio</th><th>Proyecto</th><th>Sucursal</th><th></th></tr></thead>
				<tbody>
					@forelse ($centros as $c)
						<tr>
							<td><strong>{{ $c->CENT_CENTROTRABAJO }}</strong></td>
							<td>{{ $c->CENT_NOMBRE ?: '—' }}<br><small class="cp-muted">{{ $c->CENT_EMAIL }}</small></td>
							<td>{{ $c->CENT_CLIENTE }}</td><td>{{ $c->CENT_CONTRATO }}</td><td>{{ $c->CENT_UNIDADNEGOCIO }}</td><td>{{ $c->CENT_PROYECTO }}</td><td>{{ $c->CENT_SUCURSAL }}</td>
							<td class="sui-actions">
								<button type="button" class="btn btn-xs btn-info" name="edit" title="Editar" data-cp-cent='{{ json_encode(['id' => $c->CENT_ID, 'user_id' => $c->USER_ID, 'email' => $c->CENT_EMAIL, 'cedula' => $c->CENT_CEDULA, 'nombre' => $c->CENT_NOMBRE, 'centro' => $c->CENT_CENTROTRABAJO, 'cliente' => $c->CENT_CLIENTE, 'contrato' => $c->CENT_CONTRATO, 'unidad' => $c->CENT_UNIDADNEGOCIO, 'proyecto' => $c->CENT_PROYECTO, 'sucursal' => $c->CENT_SUCURSAL]) }}'><i class="fas fa-edit fa-fw"></i></button>
								<form method="POST" action="{{ route('compras.centros.destroy', $c->CENT_ID) }}" style="display:inline" onsubmit="return confirm('¿Eliminar esta asignación?')">@csrf<button class="btn btn-xs btn-danger btn-delete" title="Eliminar"><i class="far fa-trash-can fa-fw"></i></button></form>
							</td>
						</tr>
					@empty
						<tr><td colspan="8" class="cp-muted" style="text-align:center;padding:40px">Aún no hay centros asignados.</td></tr>
					@endforelse
				</tbody>
			</table></div>
			<div class="cp-pager">{{ $centros->links() }}</div>
		</div>
	</div>

	<dialog class="cp-dialog cp-dialog--wide" id="dlgCent">
		<form method="POST" action="{{ route('compras.centros.store') }}">@csrf<input type="hidden" name="id">
			<h3><i class="fas fa-location-crosshairs"></i> Centro de trabajo</h3>
			<label class="cp-lbl">Usuario de la plataforma<select name="user_id" class="form-control"><option value="">— Sin usuario (solo correo / cédula) —</option>@foreach ($usuarios as $u)<option value="{{ $u->id }}">{{ $u->name }} · {{ $u->email }}</option>@endforeach</select></label>
			<div class="cp-row3"><label class="cp-lbl">Correo<input name="email" type="email" class="form-control"></label><label class="cp-lbl">Cédula<input name="cedula" class="form-control"></label><label class="cp-lbl">Nombre<input name="nombre" class="form-control"></label></div>
			<label class="cp-lbl">Centro de trabajo *<input name="centro" required maxlength="150" class="form-control"></label>
			<div class="cp-row3"><label class="cp-lbl">Cliente<input name="cliente" class="form-control"></label><label class="cp-lbl">Contrato<input name="contrato" class="form-control"></label><label class="cp-lbl">Unidad de negocio<input name="unidad" class="form-control"></label></div>
			<div class="cp-row2"><label class="cp-lbl">Proyecto<input name="proyecto" class="form-control"></label><label class="cp-lbl">Sucursal<input name="sucursal" class="form-control"></label></div>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
		</form>
	</dialog>
	<dialog class="cp-dialog" id="dlgImportC">
		<form method="POST" action="{{ route('compras.centros.importar') }}" enctype="multipart/form-data">@csrf
			<h3><i class="fas fa-file-excel"></i> Importar centros</h3>
			<a href="{{ route('compras.productos.plantilla', ['tipo' => 'centros']) }}" class="eg-link"><i class="fas fa-download"></i> Descargar plantilla</a>
			<label class="cp-drop cp-mt"><input type="file" name="archivo" required accept=".xlsx,.xls,.csv"><i class="fas fa-cloud-arrow-up"></i><span><strong>Elige el archivo Excel</strong></span></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-upload"></i> Importar</button></footer>
		</form>
	</dialog>
@endsection

@push('scripts')
<script>
(function () {
	var dlg = document.getElementById('dlgCent'), f = dlg.querySelector('form');
	document.querySelectorAll('[data-cp-cent]').forEach(function (b) { b.addEventListener('click', function () { var c = JSON.parse(b.dataset.cpCent || '{}'); f.reset(); Object.keys(c).forEach(function (k) { if (f.elements[k]) f.elements[k].value = c[k] == null ? '' : c[k]; }); dlg.showModal(); }); });
	document.querySelectorAll('[data-cp-open]').forEach(function (b) { b.addEventListener('click', function () { document.getElementById(b.dataset.cpOpen).showModal(); }); });
	document.querySelectorAll('[data-cp-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
})();
</script>
@endpush
