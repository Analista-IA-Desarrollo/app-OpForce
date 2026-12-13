@rinclude('form-inputs-scripts')
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<input type="hidden" name="ORRE_ID" value="{{ $apuntamiento->ORRE_ID }}">
	<input type="hidden" name="TERC_ID" value="{{ (!$apuntamiento->APUN_ESPROVEEDOR) ? $apuntamiento->TERC_ID : null }}">
	<input type="hidden" name="APUN_ESPROVEEDOR" value="{{ ($apuntamiento->APUN_ESPROVEEDOR) ? 1 : 0 }}">
	<input type="hidden" name="PROV_ID" value="{{ ($apuntamiento->APUN_ESPROVEEDOR) ? $apuntamiento->PROV_ID : null }}">
	<input type="hidden" name="APUN_FECHA" value="{{ $apuntamiento->APUN_FECHA }}">
	<input type="hidden" name="APUN_CANTIDAD" value="{{ $apuntamiento->APUN_CANTIDAD }}">
	<input type="hidden" name="ZONA_ID" value="{{ $apuntamiento->ZONA_ID }}">

	<x-forms.input type="datetime" column="12 col-md-3 col-lg-3"
		name="APUN_FECHADESDE" label="Hora Inicio"
		required
	/>

	<x-forms.input type="datetime" column="12 col-md-3 col-lg-3"
		name="APUN_FECHAHASTA" label="Hora Final"
		:linkDate="['min' => 'APUN_FECHADESDE', 'addDays' => 5/1440]"
		required
	/>

	<x-forms.input type="number" column="12 col-md-3 col-lg-3" 
		name="APUN_METRICAANTERIOR" label="Horómetro/Odómetro Anterior" step="0.01"
	/>

	<x-forms.input type="number" column="12 col-md-3 col-lg-3" 
		name="APUN_METRICAACTUAL" label="Horómetro/Odómetro"
		size="999999999999999" step="0.01"
	/>

	<x-forms.input type="textarea" column="12 col-md-12"
		name="APUN_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>