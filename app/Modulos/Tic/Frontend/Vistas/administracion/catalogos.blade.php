{{-- Plataforma TI · Administración: catálogos (Cliente, Negocio, Tipo, Fase, líneas). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Catálogos Plataforma TI')

@section('page_heading')
	<div class="row"><span id="titulo">Administración · Plataforma TI</span></div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.pestanas')
		@include('tic::administracion.partials.errores')
		<p class="pti-intro">Listas que se usan en los casos, proyectos y tareas. Los valores inactivos dejan de ofrecerse pero se conservan en lo ya registrado. Prioridades y estados son fijos.</p>
		<div class="pti-grid3">
			@foreach ($listas as $lista => $valores)
				<section class="eg-card pti-card">
					<h3 class="cp-h3"><i class="fas fa-list-ul"></i> {{ $nombres[$lista] }} <small class="cp-muted">({{ $valores->where('TICT_ACTIVO', true)->count() }})</small></h3>
					@if ($valores->isEmpty())
						<p class="pti-nota" style="margin-top:0">Sin valores: se usan los de siempre ({{ implode(', ', \App\Modulos\Tic\Backend\Servicios\Administracion\CatalogosTiServicio::porDefecto($lista)) }}).</p>
					@endif
					<table class="table pti-tabla"><tbody>
						@foreach ($valores as $c)
							<tr @if(! $c->TICT_ACTIVO) style="opacity:.55" @endif>
								<td>{{ $c->TICT_VALOR }}@if(! $c->TICT_ACTIVO)<span class="pti-sub">Inactivo</span>@endif</td>
								<td class="num"><div class="pti-acciones" style="justify-content:flex-end">
									<button type="button" class="cp-iconbtn" title="Editar" data-pti-abrir="dlgCat" data-pti-titulo="{{ $nombres[$lista] }}" data-pti-accion="{{ route('tic.pti.administracion.catalogos.update', $c->TICT_ID) }}"
										data-pti-datos="{{ json_encode(['_method' => 'PUT', 'lista' => $lista, 'valor' => $c->TICT_VALOR, 'orden' => $c->TICT_ORDEN, 'activo' => $c->TICT_ACTIVO ? '1' : '0']) }}"><i class="fas fa-pen"></i></button>
									<form method="POST" action="{{ route('tic.pti.administracion.catalogos.destroy', $c->TICT_ID) }}" data-pti-confirmar="¿Quitar «{{ $c->TICT_VALOR }}» de la lista?">@csrf @method('DELETE')<button class="cp-iconbtn cp-iconbtn--bad" title="Quitar"><i class="fas fa-trash"></i></button></form>
								</div></td>
							</tr>
						@endforeach
					</tbody></table>
					<button type="button" class="eg-btn eg-btn--line" data-pti-abrir="dlgCat" data-pti-reset data-pti-titulo="{{ $nombres[$lista] }}" data-pti-accion="{{ route('tic.pti.administracion.catalogos.store') }}"
						data-pti-datos="{{ json_encode(['lista' => $lista]) }}"><i class="fas fa-plus"></i> Agregar</button>
				</section>
			@endforeach
		</div>
	</div>

	<dialog class="cp-dialog" id="dlgCat">
		<form method="POST" action="{{ route('tic.pti.administracion.catalogos.store') }}">@csrf
			<input type="hidden" name="_method" value="POST"><input type="hidden" name="lista"><input type="hidden" name="_dlg" value="">
			<h3><i class="fas fa-list-ul"></i> <span data-pti-titulo>Valor</span></h3>
			<label class="cp-lbl">Valor *<input name="valor" required maxlength="100" class="form-control"></label>
			<div class="cp-row2">
				<label class="cp-lbl">Orden<input name="orden" type="number" min="0" max="999" class="form-control"></label>
				<label class="cp-lbl">Activo<select name="activo" class="form-control"><option value="1">Sí</option><option value="0">No</option></select></label>
			</div>
			<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
		</form>
	</dialog>
	@include('tic::administracion.partials.script')
@endsection
