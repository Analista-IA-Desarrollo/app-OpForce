{{-- Constructor de reportes: estilos, Chart.js, rutas y JS común (se incrusta: no hay archivos en public/). --}}
@include('nucleo.ui.lib.chartjs')
@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Estilos/reportes.css')) !!}</style>
@endpush
@push('scripts')
	<script>
		window.FR_RUTAS = {!! json_encode([
			'calcular' => route('fin.reportes.calcular'),
			'valores' => route('fin.reportes.valores'),
			'detalle' => route('fin.reportes.detalle'),
			'detalleExcel' => route('fin.reportes.detalle.excel'),
			'excel' => route('fin.reportes.exportar', 'excel'),
			'pdf' => route('fin.reportes.exportar', 'pdf'),
			'guardar' => route('fin.reportes.guardar'),
			'actualizar' => route('fin.reportes.actualizar', ['reporte' => '__ID__']),
		], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Scripts/reportes.js')) !!}</script>
@endpush
