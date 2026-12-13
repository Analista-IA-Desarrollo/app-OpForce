{{-- Compras · Detalle de la solicitud (ítems, órdenes, cuadro comparativo, seguimiento, archivos y datos) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$s->codigo)

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $s->codigo }} <small class="cp-h-sub">{{ $s->SOLI_CENTROTRABAJO }}</small></span>
		<span id="btns-top" class="pull-right">
			@if ($staff && ! in_array($s->SOLI_ESTADO, ['completada', 'cancelada']))
				<button type="button" class="btn btn-default" data-cp-open="dlgReprogramar" title="Reprogramar"><i class="fas fa-calendar-days"></i> Reprogramar</button>
				<button type="button" class="btn btn-default" data-cp-open="dlgMensaje" title="Escribir al solicitante"><i class="fas fa-envelope"></i> Escribir</button>
				@if ($s->SOLI_ESTADO === 'en_pedido')
					<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}" onsubmit="return confirm('¿Marcar {{ $s->codigo }} como completada aunque tenga ítems abiertos?')">@csrf<input type="hidden" name="accion" value="completar"><button class="btn btn-success"><i class="fas fa-check"></i> Completar</button></form>
				@endif
				<button type="button" class="btn btn-danger" data-cp-open="dlgCancelar" title="Cancelar"><i class="fas fa-ban"></i> Cancelar</button>
			@elseif (! $staff && $s->SOLI_ESTADO === 'en_pedido')
				<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}" onsubmit="return confirm('¿Confirmas que ya recibiste lo pedido? La solicitud queda completada.')">@csrf<input type="hidden" name="accion" value="recepcion"><button class="btn btn-primary"><i class="fas fa-box-open"></i> Ya lo recibí</button></form>
			@elseif (! $staff && $s->SOLI_ESTADO === 'pendiente' && $s->items->whereNotNull('OCOM_ID')->isEmpty())
				<button type="button" class="btn btn-default" data-cp-open="dlgDesistir"><i class="fas fa-ban"></i> Ya no la necesito</button>
			@endif
			@if ($staff && $s->SOLI_ESTADO === 'completada' && ! $s->SOLI_ARCHIVADO)
				<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="archivar"><button class="btn btn-default"><i class="fas fa-box-archive"></i> Archivar</button></form>
			@endif
		</span>
	</div>
@endsection

@section('section')
	@php($items = $s->items)
	@php($nOrden = $items->whereNotNull('OCOM_ID')->count())
	@php($nPedido = $items->whereIn('SITE_ESTADOPEDIDO', ['solicitado', 'completado'])->count())
	@php($nCerr = $items->where('SITE_ESTADOPEDIDO', 'completado')->count())
	@php($tot = max(1, $items->count()))
	@php($fmtN = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ','))
	<div class="col-xs-12">
		<section class="eg-card cp-headcard">
			<div class="cp-headcard__top">
				@include('compras::partials.estado', ['estado' => $s->SOLI_ESTADO])
				@if ($urgencia['motivo'])<span class="sui-status sui-status--{{ $urgencia['nivel'] === 'crit' ? 'bad' : 'warn' }}">{{ $urgencia['motivo'] }}</span>@endif
				@if ($s->SOLI_PRIORIDAD !== 'media')<span class="cp-flag cp-flag--{{ $s->SOLI_PRIORIDAD }}">Prioridad {{ \App\Modulos\Compras\Backend\Servicios\ComprasServicio::PRIORIDADES[$s->SOLI_PRIORIDAD] }}</span>@endif
				@if ($s->SOLI_COMPRADIRECTA)<span class="cp-flag">Compra directa</span>@endif
				@if ($s->SOLI_ORIGEN ?? null)
					@if ($s->SOLI_ORIGENURL)<a class="cp-origen" href="{{ $s->SOLI_ORIGENURL }}" title="Ver el origen"><i class="fas fa-link"></i> {{ $s->SOLI_REFERENCIA ?: Str::title(Str::lower($s->SOLI_ORIGEN)) }}</a>
					@else<span class="cp-origen"><i class="fas fa-link"></i> {{ $s->SOLI_REFERENCIA ?: Str::title(Str::lower($s->SOLI_ORIGEN)) }}</span>@endif
				@endif
				<span class="cp-muted cp-small"><i class="fas fa-user"></i> {{ Str::title(Str::lower((string) $s->SOLI_NOMBRE)) }} · creada {{ $s->SOLI_FECHACREADO?->format('d/m/Y H:i') }}@if($s->SOLI_FECHAREQUERIDA) · para el {{ $s->SOLI_FECHAREQUERIDA->format('d/m/Y') }}@endif</span>
			</div>
			<div class="cp-tiles">
				<div><small>Ítems</small><strong data-eg-count="{{ $items->count() }}">{{ $items->count() }}</strong></div>
				<div><small>En órdenes</small><strong>{{ $nOrden }}<em>/{{ $items->count() }}</em></strong></div>
				<div><small>Pedidos al proveedor</small><strong>{{ $nPedido }}<em>/{{ $items->count() }}</em></strong></div>
				<div><small>Cerrados</small><strong>{{ $nCerr }}<em>/{{ $items->count() }}</em></strong></div>
				<div><small>Valor estimado</small><strong data-eg-count="{{ $s->valor() }}" data-eg-format="money">${{ number_format($s->valor(), 0, ',', '.') }}</strong></div>
			</div>
			<ol class="cp-steps">
				@foreach ([['Recibida', 'fas fa-inbox', true], ['En órdenes', 'fas fa-layer-group', $nOrden === $items->count() && $items->count()], ['Pedido al proveedor', 'fas fa-paper-plane', $nPedido === $items->count() && $items->count()], ['Cerrada', 'fas fa-flag-checkered', $s->SOLI_ESTADO === 'completada']] as [$l, $ic, $done])
					<li class="{{ $done ? 'is-done' : '' }}" style="--i: {{ $loop->index }};"><span><i class="{{ $ic }}"></i></span>{{ $l }}</li>
				@endforeach
			</ol>
		</section>

		<nav class="cp-tabs" data-cp-tabs>
			<button type="button" class="is-active" data-tab="items"><i class="fas fa-list-check"></i> Ítems y órdenes</button>
			@if ($staff && $sinOrden->isNotEmpty() && $s->SOLI_ESTADO !== 'cancelada')<button type="button" data-tab="cuadro" id="tab-cuadro"><i class="fas fa-table-cells"></i> Cuadro comparativo <em>{{ $sinOrden->count() }}</em></button>@endif
			<button type="button" data-tab="seguimiento"><i class="fas fa-timeline"></i> Seguimiento <em>{{ $s->notas->count() }}</em></button>
			<button type="button" data-tab="archivos"><i class="fas fa-paperclip"></i> Archivos <em>{{ $s->archivos->count() }}</em></button>
			<button type="button" data-tab="datos"><i class="fas fa-circle-info"></i> Datos</button>
		</nav>

		{{-- ÍTEMS Y ÓRDENES --}}
		<section class="cp-pane is-active" data-pane="items">
			@if ($sinOrden->isNotEmpty())
				<div class="eg-card cp-group cp-group--sin">
					<header><span class="cp-dot cp-dot--sin"></span><strong>Sin orden de compra</strong><em>{{ $sinOrden->count() }} ítems</em>
						@if ($staff && $s->SOLI_ESTADO !== 'cancelada')<button type="button" class="eg-btn eg-btn--area cp-btn-sm" data-cp-goto="cuadro"><i class="fas fa-layer-group"></i> Armar orden</button>@endif
					</header>
					@foreach ($sinOrden as $i)
						@php($cat = $i->producto ? $i->producto->precios->sortBy('CPRE_PRECIO') : collect())
						<div class="cp-irow">
							<div class="cp-irow__txt"><strong>{{ $i->SITE_DESCRIPCION }}</strong><small>{{ $i->SITE_CODIGO }}@if($i->SITE_CANTIDADORIGINAL) · Parte: {{ $fmtN($i->SITE_CANTIDAD) }} de {{ $fmtN($i->SITE_CANTIDADORIGINAL) }}@endif</small>
								@if ($cat->isNotEmpty())<span class="cp-best"><i class="fas fa-tag"></i> Mejor precio: {{ $cat->first()->CPRE_PROVEEDOR }} ${{ number_format($cat->first()->CPRE_PRECIO, 0, ',', '.') }}@if($cat->count() > 1) · ahorra ${{ number_format(($cat->last()->CPRE_PRECIO - $cat->first()->CPRE_PRECIO) * $i->SITE_CANTIDAD, 0, ',', '.') }} vs. el más caro @endif</span>@endif
							</div>
							@if ($staff && $s->SOLI_ESTADO !== 'cancelada')
								<form method="POST" action="{{ route('compras.items.update', $i->SITE_ID) }}" class="cp-irow__edit">@csrf
									<label><small>Cant.</small><input type="number" name="cantidad" step="0.01" min="0.01" value="{{ $i->SITE_CANTIDAD }}" class="form-control input-sm"></label>
									<label><small>Precio</small><input type="number" name="precio" step="0.01" min="0" value="{{ $i->SITE_PRECIO }}" class="form-control input-sm"></label>
									<button class="cp-iconbtn" title="Guardar"><i class="fas fa-check"></i></button>
								</form>
								@if ($items->count() > 1)
									<form method="POST" action="{{ route('compras.items.update', $i->SITE_ID) }}" onsubmit="return confirm('¿Quitar este ítem de la solicitud?')">@csrf<input type="hidden" name="accion" value="quitar"><button class="cp-iconbtn cp-iconbtn--bad" title="Quitar"><i class="far fa-trash-can"></i></button></form>
								@endif
							@else
								<span class="cp-irow__qty">× {{ $fmtN($i->SITE_CANTIDAD) }}</span>
							@endif
						</div>
					@endforeach
				</div>
			@endif

			@foreach ($items->whereNotNull('OCOM_ID')->groupBy('OCOM_ID') as $oid => $its)
				@php($o = $its->first()->orden)
				<div class="eg-card cp-group">
					<header>
						<span class="cp-dot cp-dot--{{ $o?->OCOM_ESTADO === 'completada' ? 'c' : 'o' }}"></span>
						<strong>{{ $o?->codigo }}</strong><span class="cp-muted">{{ $o?->OCOM_PROVEEDOR }}</span>
						<em>{{ $its->where('SITE_ESTADOPEDIDO', 'completado')->count() }}/{{ $its->count() }} cerrados</em>
						@if ($staff)<a href="{{ route('compras.ordenes.show', $oid) }}" class="eg-btn eg-btn--line cp-btn-sm">Abrir orden <i class="fas fa-arrow-right"></i></a>@endif
					</header>
					@foreach ($its as $i)
						@php($dias = $i->SITE_FECHASOLICITADO && $i->SITE_ESTADOPEDIDO === 'solicitado' ? (int) $i->SITE_FECHASOLICITADO->diffInDays(now()) : null)
						<div class="cp-irow">
							<div class="cp-irow__txt"><strong>{{ $i->SITE_DESCRIPCION }}</strong>
								<small>{{ $i->SITE_CODIGO }} · × {{ $fmtN($i->SITE_CANTIDAD) }}@if($i->SITE_CANTIDADORIGINAL) (parte de {{ $fmtN($i->SITE_CANTIDADORIGINAL) }})@endif · ${{ number_format($i->subtotal, 0, ',', '.') }}</small>
								@if ($i->SITE_NOTACIERRE)<span class="cp-note"><i class="fas fa-quote-left"></i> {{ $i->SITE_NOTACIERRE }}</span>@endif
							</div>
							<span class="cp-pill cp-pill--{{ $i->SITE_ESTADOPEDIDO }}">{{ ['pendiente' => 'En orden', 'solicitado' => 'Pedido', 'completado' => 'Cerrado'][$i->SITE_ESTADOPEDIDO] ?? 'En orden' }}</span>
							@if ($dias !== null)<span class="cp-age {{ $dias >= 5 ? 'is-late' : '' }}" title="Días desde que se pidió">{{ $dias }} d{{ $dias >= 5 ? ' · haz seguimiento' : '' }}</span>@endif
							@if ($i->SITE_NUMEROFACTURA)<span class="cp-muted cp-small">Fact. {{ $i->SITE_NUMEROFACTURA }}</span>@endif
							@if ($i->SITE_FACTURA && $staff)<a href="{{ route('compras.ordenes.factura', $i->SITE_ID) }}" target="_blank" class="cp-iconbtn" title="Ver factura"><i class="fas fa-file-pdf"></i></a>@endif
						</div>
					@endforeach
				</div>
			@endforeach
		</section>

		{{-- CUADRO COMPARATIVO --}}
		@if ($staff && $sinOrden->isNotEmpty() && $s->SOLI_ESTADO !== 'cancelada')
			<section class="cp-pane" data-pane="cuadro" id="cuadro">
				<div class="eg-card cp-cuadro" id="cpCuadro"
					data-save="{{ route('compras.solicitudes.cuadro', $s->SOLI_ID) }}" data-crear="{{ route('compras.ordenes.store') }}"
					data-items='{{ json_encode($sinOrden->map(fn ($i) => ['id' => $i->SITE_ID, 'desc' => $i->SITE_DESCRIPCION, 'codigo' => $i->SITE_CODIGO, 'cant' => (float) $i->SITE_CANTIDAD, 'catalogo' => $i->producto ? $i->producto->precios->pluck('CPRE_PRECIO', 'CPRE_PROVEEDOR')->map(fn ($v) => (float) $v) : (object) [],
						'cuenta' => (string) ($i->SITE_CUENTAMAYOR ?: $i->producto?->CPRO_CUENTAMAYOR), 'cuenta_nombre' => (string) ($i->SITE_CUENTAMAYOR ? $i->SITE_NOMBRECUENTAMAYOR : $i->producto?->CPRO_NOMBRECUENTAMAYOR)])->values()) }}'
					data-cuentas='{{ json_encode($cuentas) }}'
					data-sugeridos='{{ json_encode($sugeridos) }}' data-cuadro='{{ json_encode($cuadro) }}'
					data-proveedores='{{ json_encode($proveedores->map(fn ($p) => ['id' => $p->PROV_ID, 'nombre' => $p->PROV_NOMBRECOMERCIAL ?: $p->PROV_RAZONSOCIAL, 'nit' => (string) $p->PROV_NIT])->values()) }}'>
					<header class="cp-cuadro__head">
						<div><h3><i class="fas fa-table-cells"></i> Cuadro comparativo</h3><p>Escribe los precios de cada proveedor. Haz clic en un precio para asignarle ese ítem; activa <em>Dividir</em> para repartir unidades entre proveedores.</p></div>
						<div class="cp-cuadro__tools">
							<button type="button" class="eg-btn eg-btn--line cp-btn-sm" data-act="add"><i class="fas fa-plus"></i> Proveedor</button>
							<button type="button" class="eg-btn eg-btn--line cp-btn-sm" data-act="best"><i class="fas fa-wand-magic-sparkles"></i> Combinación más barata</button>
							<button type="button" class="eg-btn eg-btn--line cp-btn-sm" data-act="clear"><i class="fas fa-eraser"></i> Limpiar</button>
							<span class="cp-muted cp-small" data-saved></span>
						</div>
					</header>
					<div class="cp-cuadro__scroll"><table class="cp-matrix" data-matrix></table></div>
					<footer class="cp-cuadro__foot">
						<div data-summary class="cp-cuadro__summary"></div>
						<div class="cp-cuadro__go">
							<input type="text" class="form-control" placeholder="Observaciones para las órdenes (opcional)" data-obs maxlength="2000">
							<button type="button" class="eg-btn eg-btn--area" data-act="crear"><i class="fas fa-file-circle-plus"></i> Crear órdenes</button>
						</div>
					</footer>
					<datalist id="cpProvList"></datalist>
					<datalist id="cpCuentaList"></datalist>
				</div>
			</section>
		@endif

		{{-- SEGUIMIENTO --}}
		<section class="cp-pane" data-pane="seguimiento">
			<div class="eg-grid eg-grid--main">
				<div class="eg-card eg-span-2">
					<h3 class="cp-h3"><i class="fas fa-timeline"></i> Bitácora</h3>
					<ol class="cp-timeline">
						{{-- Las notas internas (tipo general) solo las ve compras --}}
						@forelse ($s->notas->when(! $staff, fn ($c) => $c->where('NOTA_TIPO', '!=', 'general')) as $n)
							<li class="is-{{ $n->NOTA_TIPO }}" style="--i: {{ $loop->index % 12 }};"><span class="cp-timeline__dot"><i class="fas fa-{{ ['sistema' => 'gear', 'correo' => 'envelope', 'seguimiento' => 'arrow-right', 'general' => 'lock', 'respuesta' => 'reply', 'solicitante' => 'user'][$n->NOTA_TIPO] ?? 'circle' }}"></i></span>
								<div><p style="white-space:pre-line">{{ $n->NOTA_TEXTO }}</p><small>{{ $n->NOTA_AUTOR }}{{ ['general' => ' · nota interna', 'respuesta' => ' · compras respondió', 'solicitante' => ' · solicitante'][$n->NOTA_TIPO] ?? '' }} · {{ $n->NOTA_FECHACREADO?->format('d/m/Y H:i') }}</small></div></li>
						@empty
							<li class="cp-muted">Sin movimientos todavía.</li>
						@endforelse
					</ol>
				</div>
				@if (! in_array($s->SOLI_ESTADO, ['completada', 'cancelada']) || $staff)
					{{-- Una sola caja: compras responde al solicitante (o deja nota interna); el solicitante le escribe a compras.
					     Queda en la bitácora, sale por correo y avisa en la campana de la otra parte. --}}
					<div class="eg-card">
						<h3 class="cp-h3"><i class="fas fa-reply"></i> {{ $staff ? 'Responder al solicitante' : 'Escribir a compras' }}</h3>
						<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="responder">
							<textarea name="texto" class="form-control" rows="4" required maxlength="4000" placeholder="{{ $staff ? 'Escribe la respuesta: le llega por correo y en su campana' : '¿Qué necesitas decirle a compras?' }}"></textarea>
							@if ($staff)
								<label class="cp-muted" style="display:flex;gap:6px;align-items:center;margin-top:8px;font-weight:600"><input type="checkbox" name="interna" value="1"> Solo nota interna (no se le envía)</label>
								<div class="cp-mt" style="display:flex;flex-wrap:wrap;gap:6px">
									@foreach (['Ya estamos cotizando.', 'Va con el proveedor, te avisamos al recibirlo.', 'Ya está en bodega, puedes reclamarlo.'] as $r)
										<button type="button" class="eg-btn eg-btn--line cp-btn-sm" onclick="this.closest('form').querySelector('textarea').value = this.textContent.trim()">{{ $r }}</button>
									@endforeach
								</div>
							@endif
							<button class="eg-btn eg-btn--area cp-mt"><i class="fas fa-paper-plane"></i> {{ $staff ? 'Responder' : 'Enviar a compras' }}</button>
						</form>
					</div>
				@endif
			</div>
		</section>

		{{-- ARCHIVOS --}}
		<section class="cp-pane" data-pane="archivos">
			<div class="eg-grid eg-grid--main">
				<div class="eg-card eg-span-2">
					<h3 class="cp-h3"><i class="fas fa-paperclip"></i> Archivos</h3>
					<div class="cp-files">
						@forelse ($s->archivos as $a)
							<a href="{{ route('compras.archivos.show', $a->ARCH_ID) }}" target="_blank" class="cp-file" style="--i: {{ $loop->index }};">
								<i class="fas fa-{{ Str::contains((string) $a->ARCH_TIPO, 'pdf') ? 'file-pdf' : (Str::contains((string) $a->ARCH_TIPO, 'image') ? 'file-image' : 'file-lines') }}"></i>
								<span><strong>{{ $a->ARCH_NOMBRE }}</strong><small>{{ $a->ARCH_DESCRIPCION }} · {{ number_format($a->ARCH_TAMANO / 1024, 0) }} KB · {{ $a->ARCH_CREADOPOR }}</small></span>
								<i class="fas fa-download cp-file__dl"></i>
							</a>
						@empty
							<p class="cp-muted">No hay archivos adjuntos.</p>
						@endforelse
					</div>
				</div>
				<div class="eg-card">
					<h3 class="cp-h3"><i class="fas fa-cloud-arrow-up"></i> Adjuntar</h3>
					<form method="POST" action="{{ route('compras.solicitudes.archivos', $s->SOLI_ID) }}" enctype="multipart/form-data">@csrf
						<input type="file" name="archivo" required class="form-control">
						<input type="text" name="descripcion" required maxlength="300" class="form-control cp-mt" placeholder="¿Qué es este archivo? (requerido)">
						<button class="eg-btn eg-btn--area cp-mt"><i class="fas fa-upload"></i> Subir</button>
					</form>
				</div>
			</div>
		</section>

		{{-- DATOS --}}
		<section class="cp-pane" data-pane="datos">
			<div class="eg-grid eg-grid--main">
				<div class="eg-card eg-span-2">
					<h3 class="cp-h3"><i class="fas fa-building"></i> Datos SAP por ítem</h3>
					<div class="table-responsive"><table class="table eg-mini">
						<thead><tr><th>Código</th><th>Descripción</th><th>Cliente</th><th>Contrato</th><th>UN</th><th>Sucursal</th><th>Cuenta</th><th>Imp.</th></tr></thead>
						<tbody>@foreach ($items as $i)<tr><td>{{ $i->SITE_CODIGO }}</td><td>{{ Str::limit($i->SITE_DESCRIPCION, 40) }}</td><td>{{ $i->SITE_CLIENTE }}</td><td>{{ $i->SITE_CONTRATO }}</td><td>{{ $i->SITE_UNIDADNEGOCIO }}</td><td>{{ $i->SITE_SUCURSAL }}</td><td>{{ $i->SITE_CUENTAMAYOR }}</td><td>{{ $i->SITE_INDICADORIMPUESTOS }}</td></tr>@endforeach</tbody>
					</table></div>
				</div>
				<div class="eg-card">
					<h3 class="cp-h3"><i class="fas fa-user"></i> Solicitante</h3>
					<dl class="cp-dl"><dt>Nombre</dt><dd>{{ $s->SOLI_NOMBRE }}</dd><dt>Correo</dt><dd>{{ $s->SOLI_EMAIL }}</dd><dt>Centro</dt><dd>{{ $s->SOLI_CENTROTRABAJO }}</dd><dt>Empresa</dt><dd>{{ $s->empresa?->EMPL_NOMBRECOMERCIAL }}</dd>@if($s->SOLI_OBSERVACIONES)<dt>Observaciones</dt><dd>{{ $s->SOLI_OBSERVACIONES }}</dd>@endif @if($s->SOLI_MOTIVO)<dt>Motivo de cancelación</dt><dd>{{ $s->SOLI_MOTIVO }}</dd>@endif</dl>
					@if ($staff && ! in_array($s->SOLI_ESTADO, ['completada', 'cancelada']))
						<form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}" class="cp-mt">@csrf<input type="hidden" name="accion" value="datos">
							<label class="cp-lbl">Prioridad<select name="prioridad" class="form-control">@foreach (\App\Modulos\Compras\Backend\Servicios\ComprasServicio::PRIORIDADES as $k => $l)<option value="{{ $k }}" @selected($s->SOLI_PRIORIDAD === $k)>{{ $l }}</option>@endforeach</select></label>
							<label class="cp-lbl">Fecha requerida<input type="date" name="fecha" class="form-control" value="{{ $s->SOLI_FECHAREQUERIDA?->format('Y-m-d') }}"></label>
							<label class="cp-lbl">Observaciones<textarea name="observaciones" class="form-control" rows="2">{{ $s->SOLI_OBSERVACIONES }}</textarea></label>
							<label class="cp-check"><input type="checkbox" name="directa" value="1" @checked($s->SOLI_COMPRADIRECTA)> Compra directa</label>
							<button class="eg-btn eg-btn--area cp-mt"><i class="fas fa-floppy-disk"></i> Guardar</button>
						</form>
					@endif
				</div>
			</div>
		</section>
	</div>

	@if ($staff)
		<dialog class="cp-dialog" id="dlgReprogramar"><form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="reprogramar">
			<h3><i class="fas fa-calendar-days"></i> Reprogramar fecha requerida</h3>
			<label class="cp-lbl">Nueva fecha<input type="date" name="fecha" required class="form-control" value="{{ $s->SOLI_FECHAREQUERIDA?->format('Y-m-d') }}"></label>
			<label class="cp-lbl">Motivo (opcional)<input type="text" name="motivo" maxlength="300" class="form-control" placeholder="Ej.: el proveedor entrega el lunes"></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Cancelar</button><button class="eg-btn eg-btn--area">Reprogramar y avisar</button></footer>
		</form></dialog>
		<dialog class="cp-dialog" id="dlgCancelar"><form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="cancelar">
			<h3><i class="fas fa-ban"></i> Cancelar {{ $s->codigo }}</h3>
			<label class="cp-lbl">Motivo (se le envía al solicitante)<textarea name="motivo" rows="3" maxlength="490" class="form-control" required></textarea></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Volver</button><button class="eg-btn cp-btn-danger">Cancelar solicitud</button></footer>
		</form></dialog>
		<dialog class="cp-dialog" id="dlgMensaje"><form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="mensaje">
			<h3><i class="fas fa-envelope"></i> Escribir a {{ Str::title(Str::lower(Str::before((string) $s->SOLI_NOMBRE, ' '))) }}</h3>
			<label class="cp-lbl">Asunto (opcional)<input type="text" name="asunto" maxlength="200" class="form-control" value="[{{ $s->codigo }}] Mensaje — {{ $s->SOLI_CENTROTRABAJO }}"></label>
			<label class="cp-lbl">Mensaje<textarea name="texto" rows="5" required maxlength="4000" class="form-control"></textarea></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>No enviar</button><button class="eg-btn eg-btn--area"><i class="fas fa-paper-plane"></i> Enviar</button></footer>
		</form></dialog>
	@elseif ($s->SOLI_ESTADO === 'pendiente')
		<dialog class="cp-dialog" id="dlgDesistir"><form method="POST" action="{{ route('compras.solicitudes.accion', $s->SOLI_ID) }}">@csrf<input type="hidden" name="accion" value="desistir">
			<h3><i class="fas fa-ban"></i> ¿Ya no necesitas {{ $s->codigo }}?</h3>
			<p class="cp-muted">La solicitud queda cancelada y compras ya no la atenderá.</p>
			<label class="cp-lbl">¿Por qué? (opcional)<input type="text" name="motivo" maxlength="300" class="form-control" placeholder="Ej.: lo conseguí en bodega"></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-cp-close>Volver</button><button class="eg-btn cp-btn-danger">Sí, cancelarla</button></footer>
		</form></dialog>
	@endif
@endsection

@push('scripts')
<script>
(function () {
	// Pestañas
	var tabs = document.querySelector('[data-cp-tabs]');
	function show(t) {
		tabs.querySelectorAll('button').forEach(function (b) { b.classList.toggle('is-active', b.dataset.tab === t); });
		document.querySelectorAll('.cp-pane').forEach(function (p) { p.classList.toggle('is-active', p.dataset.pane === t); });
	}
	tabs.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { show(b.dataset.tab); history.replaceState(null, '', '#' + b.dataset.tab); } });
	document.querySelectorAll('[data-cp-goto]').forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.cpGoto); }); });
	var h = location.hash.slice(1); if (h && tabs.querySelector('[data-tab="' + h + '"]')) show(h);
	// Diálogos
	document.querySelectorAll('[data-cp-open]').forEach(function (b) { b.addEventListener('click', function () { var d = document.getElementById(b.dataset.cpOpen); if (d && d.showModal) d.showModal(); }); });
	document.querySelectorAll('[data-cp-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
})();
</script>
@if ($staff && $sinOrden->isNotEmpty())
<script>{!! file_get_contents(app_path('Modulos/Compras/Frontend/Scripts/cuadro-comparativo.js')) !!}</script>
@endif
@endpush
