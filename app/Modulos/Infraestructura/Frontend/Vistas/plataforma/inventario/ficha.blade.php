{{-- Plataforma TI · Ficha del equipo con hoja de vida (invFicha html:3648) --}}
@extends('nucleo.layouts.menu')
@php($C = \App\Modulos\Infraestructura\Backend\Controladores\Plataforma\InventarioTiControlador::class)
@php($R = \App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario::class)
@php($titulo = ($e['Etiqueta'] ? $e['Etiqueta'].' · ' : '').(trim($e['Marca'].' '.$e['Modelo']) ?: $e['Tipo']))
@section('title', '/ '.$titulo)

@section('page_heading')
	<div class="row"><span id="titulo">{{ $titulo }}</span></div>
@endsection

@section('section')
	@include('infraestructura::plataforma._estilos')
	@php($estCls = ['Activo' => 'ok', 'Inactivo' => '', 'En reparación' => 'warn', 'De baja' => 'bad', 'Donación' => 'info'])
	@php($alCls = ['so' => 'bad', 'av' => 'bad', 'ant' => 'warn', 'ram' => 'warn', 'hdd' => 'warn', 'mant' => 'info', 'rev' => 'warn'])
	@php($fd = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '')
	<div class="col-xs-12 pti">
		<div class="pti-head">
			<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.inventario.index') }}"><i class="fas fa-arrow-left"></i> Inventario</a>
			<div class="pti-head__acts">
				@if ($perm['gestionar'])
					<button type="button" class="eg-btn eg-btn--line" data-abrir="dlgTraspaso"><i class="fas fa-right-left"></i> Traspasar</button>
					<button type="button" class="eg-btn eg-btn--line" data-abrir="dlgMant"><i class="fas fa-screwdriver-wrench"></i> Registrar mantenimiento</button>
					<button type="button" class="eg-btn eg-btn--line" data-abrir="dlgEstado"><i class="fas fa-toggle-on"></i> Cambiar estado / dar de baja</button>
				@endif
				<button type="button" class="eg-btn eg-btn--line" data-abrir="dlgQr"><i class="fas fa-qrcode"></i> Código QR</button>
				@if ($perm['gestionar'])
					<a class="eg-btn eg-btn--area" href="{{ route('infra.pti.inventario.edit', $e['id']) }}"><i class="fas fa-pen"></i> Editar</a>
				@endif
			</div>
		</div>

		@if ($errors->any())
			<div class="pti-errores">@foreach ($errors->all() as $m)<div>{{ $m }}</div>@endforeach</div>
		@endif

		<div class="pti-card">
			<div class="pti-hero">
				<span class="pti-hero__ico"><i class="{{ $C::iconoTipo($e['Tipo']) }}"></i></span>
				<div>
					<span class="pti-mu">{{ $e['ID'] }}@if ($e['Codigo'] !== $e['ID']) · {{ $e['Codigo'] }}@endif · {{ $e['Tipo'] }}</span>
					<h2>{{ $titulo }}</h2>
					<span class="pti-tag {{ $estCls[$e['Estado']] ?? '' }}">{{ $e['Estado'] }}</span>
					@foreach ($e['riesgos'] as $k)<span class="pti-tag {{ $alCls[$k] ?? '' }}">{{ $R::NOMBRE_ALERTA[$k] }}</span>@endforeach
				</div>
			</div>
		</div>

		@php($D = [['Compañía', $e['Empresa']], ['Ciudad', $e['Ciudad']], ['Proceso', $e['Proceso']], ['Cargo', $e['Cargo']], ['Usuario actual', $e['Usuario']], ['Correo del usuario', $e['Correo']], ['Usuario anterior', $e['UsuarioAnterior']], ['Tipo', $e['Tipo']], ['Etiqueta', $e['Etiqueta']], ['Serial', $e['Serial']], ['Marca', $e['Marca']], ['Modelo', $e['Modelo']], ['Nombre del equipo', $e['NombreEquipo']], ['Sistema operativo', $e['SO']], ['Procesador', $e['Procesador']], ['RAM', $e['RamGB'] ? $C::num($e['RamGB']).' GB' : ''], ['Disco', $e['DiscoGB'] ? $C::num($e['DiscoGB']).' GB '.$e['TipoDisco'] : $e['TipoDisco']], ['Antivirus', $e['Antivirus']], ['Office', $e['Office']], ['Dirección IP', $e['IP']], ['Dirección MAC', $e['MAC']], ['IMEI', $e['IMEI']], ['Software licenciado', $e['Licencias']], ['Último mantenimiento', $fd($e['UltMantenimiento'])], ['Ingresado', trim($e['IngresoPor'].($e['FechaIngreso'] ? ' · '.$fd($e['FechaIngreso']) : ''))]])
		@if (array_key_exists('Cuenta', $e))
			@php($D = array_merge($D, [['Cuenta / licencia', $e['Cuenta']], ['AnyDesk', $e['AnyDesk']], ['Celular asignado', $e['Celular']], ['Cargador', implode(' · ', array_filter([$e['CargadorModelo'], $e['CargadorSerial']]))]]))
		@endif
		@if (array_key_exists('ValorCompra', $e))
			@php($D = array_merge($D, [['Compra', implode(' · ', array_filter([$e['FormaCompra'], $e['ValorCompra'] ? '$ '.number_format($e['ValorCompra'], 0, ',', '.') : '', $e['Proveedor']]))], ['Factura', implode(' · ', array_filter([$e['Factura'], $fd($e['FechaFactura'])]))]]))
		@endif
		<div class="pti-card">
			<dl class="pti-datos">
				@foreach ($D as [$l, $v])<div><dt>{{ $l }}</dt><dd>{{ $v !== '' && $v !== null ? $v : '—' }}</dd></div>@endforeach
				<div class="full"><dt>Observaciones</dt><dd>{{ $e['Observaciones'] ?: '—' }}</dd></div>
			</dl>
		</div>

		<div class="pti-grid2">
			<div class="pti-card">
				<h3>Hoja de vida</h3>
				@if (! count($historial))
					<p class="pti-mu">Aún no hay movimientos registrados.</p>
				@else
					<ul class="pti-hist">
						@foreach ($historial as $x)
							<li><b>{{ $x['Tipo'] }}</b><span class="pti-mu">{{ $x['Fecha'] ? date('d/m/Y H:i', strtotime($x['Fecha'])) : '' }} · {{ $x['Autor'] }}</span><div>{{ $x['Detalle'] }}</div></li>
						@endforeach
					</ul>
				@endif
			</div>
			<div>
				<div class="pti-card">
					<h3>Mantenimientos</h3>
					@forelse ($mants as $m)
						<div class="pti-pie" style="border-bottom:1px solid var(--border);padding-bottom:6px">
							<div>
								<b>{{ $m['Hecha'] ? 'Hecho el '.$fd($m['Hecha']) : 'Programado '.$fd($m['Programada']).($m['Hora'] !== null ? ' '.\App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasMantenimiento::hhmm($m['Hora']) : '') }}</b>
								<span class="pti-tag {{ ['Vencido' => 'bad', 'Próximo' => 'warn', 'Hecho' => 'ok'][$m['estado']] ?? '' }}">{{ $m['estado'] }}</span>
								<div class="pti-mu">{{ $m['ID'] }}{{ $m['responsableNombre'] ? ' · '.$m['responsableNombre'] : '' }}{{ isset($m['Costo']) && $m['Costo'] ? ' · $ '.number_format($m['Costo'], 0, ',', '.') : '' }}</div>
							</div>
							<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ route('infra.pti.mantenimientos.show', $m['id']) }}">{{ $m['Hecha'] && $C::llevaActa($e['Tipo']) ? 'Acta' : 'Ver' }}</a>
						</div>
					@empty
						<p class="pti-mu">Sin mantenimientos registrados en la plataforma.</p>
					@endforelse
				</div>
				<div class="pti-card">
					<div class="pti-pie"><h3>Actas de entrega</h3>
						@if ($actasGestiona)<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ route('infra.actas.create', ['equipo' => [$e['id']]]) }}"><i class="fas fa-file-signature"></i> Nueva acta</a>@endif
					</div>
					@forelse ($actas as $a)
						@php($ta = $tiposActa[$a->INAC_TIPO] ?? ['label' => $a->INAC_TIPO, 'icon' => 'fas fa-file'])
						<div class="pti-pie" style="border-bottom:1px solid var(--border);padding-bottom:6px">
							<div>
								<b><i class="{{ $ta['icon'] }}"></i> {{ $ta['label'] }} · {{ $a->codigo }}</b>
								<span class="pti-tag {{ ['firmada' => 'ok', 'pendiente' => 'warn', 'anulada' => ''][$a->INAC_ESTADO] ?? '' }}">{{ ucfirst($a->INAC_ESTADO) }}</span>
								<div class="pti-mu">{{ $fd($a->INAC_FECHA?->format('Y-m-d')) }} · {{ $a->INAC_PERSONANOMBRE }}</div>
							</div>
							<span>
								@if ($a->INAC_ESTADO === 'firmada')<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ route('infra.actas.pdf', $a->INAC_ID) }}" target="_blank"><i class="fas fa-file-pdf"></i> PDF</a>@endif
								<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ route('infra.actas.show', $a->INAC_ID) }}">Ver</a>
							</span>
						</div>
					@empty
						<p class="pti-mu">Este equipo aún no tiene actas firmadas. El traspaso cambia el usuario; el acta deja la constancia firmada.</p>
					@endforelse
				</div>
				<div class="pti-card">
					<h3>Casos de soporte del equipo</h3>
					@forelse ($casos as $c)
						<div class="pti-mu" style="padding:4px 0">{{ $c->TISO_CODIGOPTI ?: 'TIC-'.str_pad($c->TISO_ID, 5, '0', STR_PAD_LEFT) }} · {{ $c->TISO_TITULO }} · <b>{{ str_replace('_', ' ', $c->TISO_ESTADO) }}</b></div>
					@empty
						<p class="pti-mu">No hay casos ligados a este equipo.</p>
					@endforelse
				</div>
			</div>
		</div>

		@if ($perm['borrar'])
			<form method="POST" action="{{ route('infra.pti.inventario.destroy', $e['id']) }}" onsubmit="return confirm('¿Eliminar el equipo {{ $e['Etiqueta'] ?: $e['ID'] }} del inventario? Esto no se puede deshacer.')" style="text-align:right">
				@csrf @method('DELETE')
				<button class="eg-btn eg-btn--peligro eg-btn--sm"><i class="far fa-trash-can"></i> Eliminar equipo</button>
			</form>
		@endif
	</div>

	{{-- Diálogos --}}
	<dialog class="pti-modal" id="dlgQr"><div class="pti-modal__b pti">
		<h3>Código QR · {{ $e['Etiqueta'] ?: $e['ID'] }}</h3>
		<div class="pti-qr" data-qr="{{ $urlQr }}" data-lado="220"></div>
		<p class="pti-mu" style="text-align:center">Pégalo en el equipo. Quien lo escanee verá el equipo y podrá reportar un problema ya ligado a él.</p>
		<p class="pti-mu" style="text-align:center;word-break:break-all">{{ $urlQr }}</p>
		<div class="pti-acts">
			<button type="button" class="eg-btn eg-btn--line" data-cerrar>Cerrar</button>
			<button type="button" class="eg-btn eg-btn--area" data-bajar-qr="QR-{{ $e['Etiqueta'] ?: $e['ID'] }}.svg" data-url="{{ $urlQr }}"><i class="fas fa-download"></i> Descargar (SVG)</button>
		</div>
	</div></dialog>

	@if ($perm['gestionar'])
		<dialog class="pti-modal" id="dlgTraspaso"><form method="POST" action="{{ route('infra.pti.inventario.traspaso', $e['id']) }}" class="pti-modal__b pti tic-fields">
			@csrf
			<h3>Traspasar {{ $e['Etiqueta'] ?: $e['ID'] }}</h3>
			<label>Usuario nuevo *<input name="Usuario" required maxlength="150" placeholder="Nombre de quien lo recibe"></label>
			<label>Cédula (opcional)<input name="Documento" maxlength="30" inputmode="numeric" placeholder="Para ligarlo al empleado en {{ config('areas.brand.name', 'OpForce') }}"></label>
			<label>Correo del usuario<input name="Correo" type="email" maxlength="150" placeholder="nombre@empresa.com"></label>
			<div class="tic-2col"><label>Cargo<input name="Cargo" maxlength="100" value="{{ $e['Cargo'] }}"></label><label>Proceso<input name="Proceso" maxlength="80" value="{{ $e['Proceso'] }}"></label></div>
			<label>Ciudad<input name="Ciudad" maxlength="60" value="{{ $e['Ciudad'] }}"></label>
			<label>Motivo (opcional)<textarea name="Motivo" rows="2" maxlength="300"></textarea></label>
			<div class="pti-acts"><button type="button" class="eg-btn eg-btn--line" data-cerrar>Cancelar</button><button class="eg-btn eg-btn--area">Registrar traspaso</button></div>
		</form></dialog>

		<dialog class="pti-modal" id="dlgMant"><form method="POST" action="{{ route('infra.pti.inventario.mantenimiento', $e['id']) }}" class="pti-modal__b pti tic-fields">
			@csrf
			<h3>Mantenimiento de {{ $e['Etiqueta'] ?: $e['ID'] }}</h3>
			<p class="pti-mu">Cierra el mantenimiento programado más antiguo (si hay) con su costo y agenda el siguiente. Para la lista de chequeo y el acta usa «Ejecutar» en Mantenimientos.</p>
			<div class="tic-2col"><label>Fecha del mantenimiento *<input type="date" name="Fecha" required max="{{ $hoy }}" value="{{ $hoy }}"></label>
				<label>Minutos<input type="number" name="Minutos" min="5" max="600" step="5" placeholder="45"></label></div>
			<label>Qué se hizo (opcional)<textarea name="Nota" rows="2" maxlength="600"></textarea></label>
			<div class="pti-acts"><button type="button" class="eg-btn eg-btn--line" data-cerrar>Cancelar</button><button class="eg-btn eg-btn--area">Registrar</button></div>
		</form></dialog>

		<dialog class="pti-modal" id="dlgEstado"><form method="POST" action="{{ route('infra.pti.inventario.estado', $e['id']) }}" class="pti-modal__b pti tic-fields">
			@csrf
			<h3>Estado de {{ $e['Etiqueta'] ?: $e['ID'] }}</h3>
			<label>Nuevo estado *<select name="Estado">@foreach ($R::ESTADOS as $s)<option @selected($s === $e['Estado'])>{{ $s }}</option>@endforeach</select></label>
			<label>Motivo *<textarea name="Motivo" rows="2" maxlength="300" required></textarea></label>
			<p class="pti-mu">Si el equipo deja de estar activo, se quitan sus mantenimientos pendientes.</p>
			<div class="pti-acts"><button type="button" class="eg-btn eg-btn--line" data-cerrar>Cancelar</button><button class="eg-btn eg-btn--area">Guardar estado</button></div>
		</form></dialog>
	@endif
@endsection

@push('scripts')
<script src="{{ asset('assets/scripts/qrcode/qrcode.min.js') }}"></script>
<script>{!! file_get_contents(app_path('Modulos/Infraestructura/Frontend/Scripts/plataforma-comun.js')) !!}</script>
<script>
(function () {
	document.querySelectorAll('[data-abrir]').forEach(function (b) { b.addEventListener('click', function () { var d = document.getElementById(b.dataset.abrir); if (d && d.showModal) d.showModal(); }); });
	document.querySelectorAll('dialog [data-cerrar]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
	document.querySelectorAll('[data-bajar-qr]').forEach(function (b) { b.addEventListener('click', function () { PTI.descargar(b.dataset.bajarQr, new Blob([PTI.qrSvg(b.dataset.url, 400)], { type: 'image/svg+xml' })); }); });
	PTI.pintarQr();
})();
</script>
@endpush
