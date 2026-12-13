{{-- Gestión Financiera · Cartera: port del «Dashboard Cartera» de Apps Script (Index.html + Scripts.html + Styles.html). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cartera')
@section('page_heading', '')

@push('head')
	<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/cartera.css')) !!}</style>
@endpush

@section('section')
<div class="col-xs-12 eg-full">
<div class="cr" id="cr">
	@if (session('success'))<div class="eg-alert eg-alert--ok" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</div>@endif
	@if (session('error'))<div class="eg-alert eg-alert--crit" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ session('error') }}</div>@endif

	<div class="cr-cab">
		<div>
			<span class="cr-kicker">Gestión Financiera · Cartera</span>
			<h1>Cartera · {{ $empresa['nombre'] }}</h1>
			<p>
				@if ($corte)
					Corte del {{ $datos['kpis']['fechaCorteLabel'] }} · {{ number_format($datos['kpis']['numClientes'], 0, ',', '.') }} clientes · {{ number_format($datos['kpis']['numDocs'], 0, ',', '.') }} documentos · archivo «{{ $corte->FICC_NOMBREORIGINAL }}»
				@else
					Aún no hay cortes de cartera cargados.
				@endif
			</p>
		</div>
		<div class="cr-acciones">
			@if ($cortes->count() > 1)
				<label class="sr-only" for="crCorte">Corte</label>
				<select id="crCorte" onchange="location.href='{{ route('cartera.index') }}?empresa={{ $empresa['clave'] }}&corte='+this.value">
					@foreach ($cortes as $c)
						<option value="{{ $c->FICC_ID }}" @selected($corte && $corte->FICC_ID === $c->FICC_ID)>Corte {{ $c->FICC_FECHACORTE->format('d/m/Y') }}{{ $c->FICC_ACTIVO ? ' (vigente)' : '' }}</option>
					@endforeach
				</select>
			@endif
			@if ($corte)
				<a class="px-btn px-btn--secundario" href="{{ route('cartera.excel', ['corte' => $corte->FICC_ID]) }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Descargar Excel</a>
			@endif
			@if ($puedeGestionar)
				<a class="px-btn px-btn--primario" href="{{ route('cartera.cortes', ['empresa' => $empresa['clave']]) }}"><i class="fas fa-file-arrow-up" aria-hidden="true"></i> Subir corte</a>
			@endif
		</div>
	</div>

	<div class="cr-filtros"><div class="cr-seg" role="group" aria-label="Empresa">
		@foreach ($empresas as $k => $emp)
			<a href="{{ route('cartera.index', ['empresa' => $k]) }}" class="cr-emp" aria-current="{{ $empresa['clave'] === $k ? 'true' : 'false' }}">{{ $emp['nombre'] }}@if (isset($vigentes[$k]))<small>corte {{ \Carbon\Carbon::parse($vigentes[$k])->format('d/m') }}</small>@else<small>sin cortes</small>@endif</a>
		@endforeach
	</div></div>

	@if (! $corte)
		<div class="cr-card cr-vacio">
			<svg aria-hidden="true" width="120" height="90" viewBox="0 0 120 90"><rect x="10" y="20" width="60" height="60" rx="14" fill="#E2EBF7"></rect><path d="M60 80A50 50 0 0 1 110 30V80z" fill="#7FA6DB"></path><circle cx="92" cy="18" r="10" fill="#B98900"></circle></svg>
			<h2>Sube el primer corte de cartera de {{ $empresa['nombre'] }}</h2>
			<p>Es el Excel de cartera de SAP (CLIENTES_PT_DD_MES_AAAA.xlsx), con la hoja «Cartera». Con él verás antigüedad, riesgo por cliente, gestión de cobro y podrás enviar estados de cuenta.</p>
			@if ($puedeGestionar)<a class="px-btn px-btn--primario" href="{{ route('cartera.cortes', ['empresa' => $empresa['clave']]) }}">Subir corte</a>@endif
		</div>
	@else
		<div class="cr-chips" data-chips></div>

		<div class="cr-tabs" role="tablist" aria-label="Secciones de cartera">
			@foreach (['resumen' => 'Resumen ejecutivo', 'antiguedad' => 'Antigüedad', 'clientes' => 'Cartera por cliente', 'estados' => 'Estados de cuenta', 'facturas' => 'Facturas', 'nc' => 'Notas crédito', 'gestion' => 'Gestión de cobro', 'indicadores' => 'Indicadores'] as $id => $t)
				<button type="button" role="tab" id="crt-{{ $id }}" aria-controls="crp-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-tab="{{ $id }}">{{ $t }}</button>
			@endforeach
		</div>

		{{-- RESUMEN --}}
		<section class="cr-panel" id="crp-resumen" role="tabpanel" aria-labelledby="crt-resumen">
			<div class="cr-kpis" data-kpis-resumen></div>
			<div class="cr-aviso" data-aviso-nc></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Distribución por antigüedad (millones)</h3><div class="cr-grafica"><canvas id="cBar1" aria-label="Distribución por antigüedad" role="img"></canvas></div></div>
				<div class="cr-card"><h3>Composición de la cartera</h3><div class="cr-grafica"><canvas id="cDonut" aria-label="Composición de la cartera" role="img"></canvas></div></div>
			</div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Top 10 clientes por saldo</h3><div class="cr-grafica cr-grafica--alta"><canvas id="cTop10" aria-label="Top 10 clientes por saldo" role="img"></canvas></div></div>
				<div class="cr-card"><h3>Semáforo de riesgo · top 12</h3><div class="cr-riesgo" data-riesgo></div></div>
			</div>
		</section>

		{{-- ANTIGÜEDAD --}}
		<section class="cr-panel" id="crp-antiguedad" role="tabpanel" aria-labelledby="crt-antiguedad" hidden>
			<div class="cr-kpis" data-kpis-ant></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Monto por tramo (millones)</h3><div class="cr-grafica"><canvas id="cBar2" role="img" aria-label="Monto por tramo"></canvas></div></div>
				<div class="cr-card"><h3>Concentración del vencido</h3><div class="cr-grafica"><canvas id="cPieV" role="img" aria-label="Concentración del vencido"></canvas></div></div>
			</div>
			<div class="cr-tw"><table class="cr-t"><thead><tr><th>Cliente</th><th class="r">Total</th><th class="r">Sin vencer</th><th class="r">0-30</th><th class="r">31-60</th><th class="r">61-90</th><th class="r">91-120</th><th class="r">&gt;120</th><th class="r">NC</th><th class="c">% venc.</th><th class="c">Nivel</th></tr></thead><tbody data-tb-ant></tbody></table></div>
		</section>

		{{-- POR CLIENTE --}}
		<section class="cr-panel" id="crp-clientes" role="tabpanel" aria-labelledby="crt-clientes" hidden>
			<div class="cr-filtros">
				<div class="cr-seg" role="group" aria-label="Filtrar clientes" data-filtro-c>
					@foreach (['all' => 'Todos', 'aldia' => 'Al día', 'v030' => '0-30', 'v3160' => '31-60', 'v6190' => '61-90', 'critico' => 'Crítico', 'connc' => 'Con NC'] as $k => $t)
						<button type="button" data-f="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}">{{ $t }}</button>
					@endforeach
				</div>
				<input type="search" data-q-c placeholder="Buscar cliente o código" aria-label="Buscar cliente">
				<span class="cr-cuenta" data-cnt-c></span>
			</div>
			<div class="cr-tw"><table class="cr-t"><thead><tr><th>#</th><th>Código</th><th>Cliente</th><th class="r">Total</th><th class="r">Sin vencer</th><th class="r">Vencido</th><th class="r">0-30</th><th class="r">31-60</th><th class="r">61-90</th><th class="r">&gt;90</th><th class="r">NC</th><th class="c">%</th><th class="c">Nivel</th><th class="c">Docs</th><th class="c">Estado de cuenta</th></tr></thead><tbody data-tb-c></tbody><tfoot data-tf-c></tfoot></table></div>
		</section>

		{{-- ESTADOS DE CUENTA (clientes con cartera vencida a hoy) --}}
		<section class="cr-panel" id="crp-estados" role="tabpanel" aria-labelledby="crt-estados" hidden>
			<div class="cr-aviso cr-aviso--info"><i class="fas fa-circle-info" aria-hidden="true"></i><div><b>Cartera vencida real a la fecha de hoy.</b> Cada cliente tiene su estado de cuenta en PDF (vencida y por vencer separadas, con notas crédito) y en Excel, listo para enviar al cobro.</div></div>
			<div class="cr-kpis" data-kpis-ec></div>
			<div class="cr-filtros">
				<input type="search" data-q-ec placeholder="Buscar cliente o código" aria-label="Buscar cliente">
				<select data-sel-mora aria-label="Mora"><option value="">Toda la mora</option><option value="30">Hasta 30 días</option><option value="60">31 a 60 días</option><option value="90">61 a 90 días</option><option value="91">Más de 90 días</option></select>
				<a class="px-btn px-btn--primario" data-zip href="#"><i class="fas fa-file-zipper" aria-hidden="true"></i> Descargar todos los PDF (ZIP)</a>
				<span class="cr-cuenta" data-cnt-ec></span>
			</div>
			<div class="cr-tw"><table class="cr-t"><thead><tr><th>#</th><th>Cliente</th><th>Código</th><th class="c">Fact. vencidas</th><th class="c">Máx. días de mora</th><th class="r">Cartera vencida</th><th class="r">Por vencer</th><th class="r">Notas crédito</th><th class="r">Total cartera</th><th class="c">Mora</th><th class="c">Estado de cuenta</th></tr></thead><tbody data-tb-ec></tbody><tfoot data-tf-ec></tfoot></table></div>
		</section>

		{{-- FACTURAS --}}
		<section class="cr-panel" id="crp-facturas" role="tabpanel" aria-labelledby="crt-facturas" hidden>
			<div class="cr-aviso cr-aviso--info"><i class="fas fa-circle-info" aria-hidden="true"></i><div>@if ($puedeGestionar)<b>Elige un cliente</b>, filtra por tramo y registra el estado de pago y las observaciones. Se guarda solo, con tu nombre y la hora, y lo ve todo el equipo.@else Consulta el estado de pago y las observaciones que registró el equipo de cartera.@endif</div></div>
			<div class="cr-filtros">
				<select data-sel-cli aria-label="Cliente" style="min-width:260px"><option value="">Todos los clientes</option></select>
				<select data-sel-est aria-label="Estado de pago"><option value="">Todos los estados</option>@foreach (\App\Modulos\Cartera\Backend\Modelos\Estado::FACTURAS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
				<select data-sel-tramo aria-label="Tramo"><option value="">Todos los tramos</option><option value="sv">Sin vencer</option><option value="030">0-30 días</option><option value="3160">31-60 días</option><option value="6190">61-90 días</option><option value="crit">Crítico &gt;90 días</option></select>
				<input type="search" data-q-f placeholder="Buscar referencia o cliente" aria-label="Buscar referencia">
				<span class="cr-cuenta" data-cnt-f></span>
			</div>
			<div class="cr-chips" data-ci hidden></div>
			<div class="cr-tw"><table class="cr-t"><thead><tr><th>#</th><th>Cliente</th><th>Referencia</th><th>Tipo</th><th class="c">F. contab.</th><th class="c">F. venc.</th><th class="r">Saldo</th><th class="r">Sin vencer</th><th class="r">0-30</th><th class="r">31-60</th><th class="r">61-90</th><th class="r">&gt;90</th><th>Estado de pago</th><th>Observaciones</th><th class="c">Nivel</th></tr></thead><tbody data-tb-f></tbody><tfoot data-tf-f></tfoot></table></div>
			<div class="cr-chips" data-res-obs></div>
		</section>

		{{-- NOTAS CRÉDITO --}}
		<section class="cr-panel" id="crp-nc" role="tabpanel" aria-labelledby="crt-nc" hidden>
			<div class="cr-aviso" data-aviso-nc2></div>
			<div class="cr-kpis" data-kpis-nc></div>
			<div class="cr-filtros">
				<input type="search" data-q-nc placeholder="Buscar cliente o referencia" aria-label="Buscar nota crédito">
				<select data-sel-enc aria-label="Estado del descuento"><option value="">Todos los estados</option>@foreach (\App\Modulos\Cartera\Backend\Modelos\Estado::NOTAS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
				<span class="cr-cuenta" data-cnt-nc></span>
			</div>
			<div class="cr-tw"><table class="cr-t"><thead><tr><th>#</th><th>Cliente</th><th>Referencia</th><th>Tipo</th><th class="c">F. contab.</th><th class="c">F. venc.</th><th class="r">Valor NC</th><th class="c">Tipo NC</th><th>Estado del descuento</th><th>Observaciones</th><th>Concepto SAP</th></tr></thead><tbody data-tb-nc></tbody><tfoot data-tf-nc></tfoot></table></div>
			<div class="cr-card"><h3>Notas crédito por cliente</h3><div class="cr-grafica"><canvas id="cBarNC" role="img" aria-label="Notas crédito por cliente"></canvas></div></div>
		</section>

		{{-- GESTIÓN DE COBRO --}}
		<section class="cr-panel" id="crp-gestion" role="tabpanel" aria-labelledby="crt-gestion" hidden>
			<div class="cr-kpis" data-kpis-gestion></div>
			<div class="cr-g2">
				<div class="cr-niveles">
					@foreach ([['CRITICO', 'Crítico', 'Saldo en 61-90, 91-120 o más de 120 días. Cobro jurídico inmediato. Notificar a gerencia.'], ['URGENTE', 'Urgente', '% vencido ≥ 80 % o saldo en 31-60 días. Llamada + carta formal. Bloquear servicios.'], ['ALTO', 'Alto', '% vencido entre 50 % y 80 %. Estado de cuenta. Compromisos de pago.'], ['GESTION', 'Gestión', '% vencido entre 10 % y 50 %. Email preventivo. Confirmar fecha de pago.'], ['ALDIA', 'Al día', '0 % vencido. Enviar factura del próximo periodo.']] as [$k, $t, $d])
						<div class="cr-nivel"><span class="cr-est cr-est--{{ $k }}">{{ $t }}</span><p>{{ $d }}</p></div>
					@endforeach
				</div>
				<div class="cr-card"><h3>Distribución por nivel de riesgo</h3><div class="cr-grafica"><canvas id="cPieG" role="img" aria-label="Distribución por nivel de riesgo"></canvas></div><div class="cr-chips" style="margin-top:12px" data-gestion-res></div></div>
			</div>
			<div class="cr-tw"><table class="cr-t"><thead><tr><th class="c">Prior.</th><th class="c">Nivel</th><th>Cliente</th><th class="r">Total</th><th class="r">Vencido</th><th class="r">&gt;60 días</th><th class="r">NC</th><th class="c">%</th><th>Acción</th><th class="c">Docs</th></tr></thead><tbody data-tb-g></tbody></table></div>
		</section>

		{{-- INDICADORES --}}
		<section class="cr-panel" id="crp-indicadores" role="tabpanel" aria-labelledby="crt-indicadores" hidden>
			<div class="cr-g3" data-ind></div>
			<div class="cr-g2">
				<div class="cr-card"><h3>Semáforo frente a la meta</h3><div class="cr-tw" style="max-height:none"><table class="cr-t"><thead><tr><th>Indicador</th><th class="r">Actual</th><th class="r">Meta</th><th class="c">Estado</th></tr></thead><tbody data-tb-sem></tbody></table></div></div>
				<div class="cr-card"><h3>Distribución por tramo</h3><div class="cr-grafica"><canvas id="cBar3" role="img" aria-label="Distribución por tramo"></canvas></div></div>
			</div>
			<div class="cr-card"><h3>Recomendaciones</h3><div class="cr-recos" data-recos></div></div>
		</section>

		{{-- Enviar estado de cuenta por correo --}}
		<div class="cr-modal" data-modal hidden role="dialog" aria-modal="true" aria-labelledby="crModalT">
			<form class="cr-modal__caja" data-form-envio>
				<h2 id="crModalT">Enviar estado de cuenta</h2>
				<p class="cr-cuenta" data-envio-cli style="margin:0"></p>
				<label>Correo del cliente <input type="text" name="para" required placeholder="cartera@cliente.com, otro@cliente.com" autocomplete="off"></label>
				<label>Mensaje (opcional)<textarea name="mensaje" rows="4" placeholder="Si lo dejas vacío, va un saludo con la fecha de corte."></textarea></label>
				<label class="cr-check"><input type="checkbox" name="con_excel" value="1" style="width:18px;height:18px;accent-color:var(--primary)"> Adjuntar también el Excel</label>
				<span class="cr-msg" data-envio-msg role="status"></span>
				<div class="cr-modal__pie"><button type="button" class="px-btn px-btn--secundario" data-cerrar>Cancelar</button><button type="submit" class="px-btn px-btn--primario" data-mandar>Enviar con PDF adjunto</button></div>
			</form>
		</div>
	@endif
</div>
</div>
@endsection

@if ($corte)
	@include('nucleo.ui.lib.chartjs')
	@push('scripts')
		<script>
			window.CARTERA = {
				datos: @json($datos),
				estados: @json($estados),
				puede: @json($puedeGestionar),
				corte: @json($corte->FICC_ID),
				empresa: @json($empresa['clave']),
				rutas: {
					estado: @json(route('cartera.estados')),
					excel: @json(url('cartera/cliente/__C__/excel')),
					pdf: @json(url('cartera/cliente/__C__/pdf')),
					enviar: @json(url('cartera/cliente/__C__/enviar')),
					zip: @json(route('cartera.zip')),
				},
				csrf: @json(csrf_token()),
			};
		</script>
		<script>{!! file_get_contents(app_path('Modulos/Cartera/Frontend/Scripts/cartera.js')) !!}</script>
	@endpush
@endif
