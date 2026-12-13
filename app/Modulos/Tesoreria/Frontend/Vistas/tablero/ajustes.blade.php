{{-- Tesorería · Ajustes del tablero (lo que en el Apps Script estaba fijo en Config.gs y Charts.html) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Ajustes del tablero · Tesorería')
@section('page_heading', 'Ajustes del tablero')

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Estilos/tesoreria.css')) !!}</style>
@endpush

@section('section')
@php
	$pct = fn ($x) => rtrim(rtrim(number_format($x * 100, 2, '.', ''), '0'), '.');
	$proy = collect($a['proyectos'])->map(fn ($p) => $p.' = '.($a['proyectosEtiquetas'][$p] ?? $p))->implode("\n");
	$nombresU = ['margenNegativo' => 'Margen negativo por debajo de (%)', 'margenBajo' => 'Margen bajo por debajo de (%)', 'margenBueno' => 'Margen destacado desde (%)',
		'concentracionAlerta' => 'Concentración top 2 · alerta desde (%)', 'concentracionCritica' => 'Concentración top 2 · crítica desde (%)', 'gastosOpAlto' => 'Gastos operacionales altos desde (% de ingresos)'];
	$nombresC = ['navy' => 'Azul oscuro (títulos, margen bruto)', 'blue' => 'Azul (ingresos)', 'blue2' => 'Azul claro (acentos)', 'blueL' => 'Azul pálido (costo)',
		'gray' => 'Gris (gastos)', 'ok' => 'Verde (bien)', 'warn' => 'Ámbar (vigilar)', 'bad' => 'Rojo (pérdida)', 'brand' => 'Color de marca'];
@endphp
<div class="col-xs-12">
	@include('tesoreria::cargas.mensajes')
	<p><a href="{{ route('fin.tablero') }}"><i class="fas fa-arrow-left"></i> Volver al tablero</a></p>
	<form method="post" action="{{ route('fin.tablero.ajustes.guardar') }}" class="fin-wrap">
		@csrf @method('PUT')
		<section class="fin-card">
			<h3><i class="fas fa-building"></i> Empresa y vistas</h3>
			<p class="fin-sub">Los nombres deben escribirse exactamente como vienen en el auxiliar (columnas ProyectoSAP, Nombre CLIENTE y Nombre UNIDADES DE NEGOCIO).</p>
			<div class="fin-map" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px 16px;">
				<label class="fin-field">Empresa (encabezado y PDF)<input name="empresa" value="{{ old('empresa', $a['empresa']) }}" required maxlength="120"></label>
				<label class="fin-field">NIT<input name="nit" value="{{ old('nit', $a['nit']) }}" maxlength="40"></label>
				<label class="fin-field">Proyectos (uno por línea: «NOMBRE EN BASE = Etiqueta»). El resultado no operacional se atribuye al primero.
					<textarea name="proyectos" rows="3" required>{{ old('proyectos', $proy) }}</textarea></label>
				<label class="fin-field">Cliente con desglose por contrato (pestaña «Por contrato»)<input name="clienteDetalle" value="{{ old('clienteDetalle', $a['clienteDetalle']) }}" required maxlength="200"></label>
				<label class="fin-field">Nombre corto de ese cliente<input name="clienteDetalleCorto" value="{{ old('clienteDetalleCorto', $a['clienteDetalleCorto']) }}" required maxlength="60"></label>
				<label class="fin-field">Unidad de negocio con pestaña propia<input name="unidad" value="{{ old('unidad', $a['unidad']) }}" required maxlength="160"></label>
				<label class="fin-field">Nombre de la pestaña de la unidad<input name="unidadEtiqueta" value="{{ old('unidadEtiqueta', $a['unidadEtiqueta']) }}" required maxlength="80"></label>
			</div>
		</section>
		<section class="fin-card">
			<h3><i class="fas fa-bullseye"></i> Metas y umbrales (%)</h3>
			<p class="fin-sub">Valores originales: margen meta {{ $pct($pred['margenMeta']) }}%, semáforo verde desde {{ $pct($pred['margenSemaforo']) }}%.</p>
			<div class="fin-map" style="grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px 16px;">
				<label class="fin-field">Margen neto meta (escenario plan/meta de la proyección)<input type="number" step="0.1" name="margenMeta" value="{{ old('margenMeta', $pct($a['margenMeta'])) }}" required></label>
				<label class="fin-field">Semáforo: verde desde (margen %)<input type="number" step="0.1" name="margenSemaforo" value="{{ old('margenSemaforo', $pct($a['margenSemaforo'])) }}" required></label>
				@foreach ($a['umbrales'] as $k => $v)
					<label class="fin-field">{{ $nombresU[$k] ?? $k }}<input type="number" step="0.1" name="umbrales[{{ $k }}]" value="{{ old('umbrales.'.$k, $pct($v)) }}" required></label>
				@endforeach
			</div>
		</section>
		<section class="fin-card">
			<h3><i class="fas fa-palette"></i> Colores de las gráficas</h3>
			<div class="fin-map" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px 16px;">
				@foreach ($a['colores'] as $k => $v)
					<label class="fin-field">{{ $nombresC[$k] ?? $k }}<input type="color" name="colores[{{ $k }}]" value="{{ old('colores.'.$k, $v) }}" style="padding:4px"></label>
				@endforeach
			</div>
		</section>
		<div class="fin-acc">
			<button class="ft-btn ft-btn--solid"><i class="fas fa-floppy-disk"></i> Guardar ajustes</button>
			<button class="ft-btn" name="restablecer" value="1" formnovalidate onclick="return confirm('¿Volver a los valores originales del tablero?')"><i class="fas fa-rotate-left"></i> Restablecer valores originales</button>
		</div>
	</form>
</div>
@endsection
