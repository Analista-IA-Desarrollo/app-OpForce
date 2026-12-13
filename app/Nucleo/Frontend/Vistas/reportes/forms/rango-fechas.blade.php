{{-- Filtro común de reportes: rango de fechas (lo usan los reportes listados en ReporteControlador::FORMULARIOS) --}}
<div class="row">
	<div class="col-xs-12">
		<x-forms.input type="date" column="12 col-sm-4 col-md-3 col-lg-2" name="fchaDesde" label="Fecha desde" required />
		<x-forms.input type="date" column="12 col-sm-4 col-md-3 col-lg-2" name="fchaHasta" label="Fecha hasta" />
	</div>
</div>
