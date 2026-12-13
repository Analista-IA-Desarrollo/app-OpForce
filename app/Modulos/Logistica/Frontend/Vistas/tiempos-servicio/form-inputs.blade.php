<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input type="select" column="4" name="EMPL_ID" label="Empresa" :data="$arrEmpleadores" required />

	<x-forms.input type="select" column="6" name="TERC_ID" label="Tercero" :data="$arrTerceros" required />

	<x-forms.input type="text" column="2" name="TISE_TURNO" label="Turno" required />

	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => 2,
		'name' => 'TISE_FECHAMEDICION',
		'label' => 'Fecha',
		'options' => ['required']
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 2,
		'name' => 'TISE_INICIOJORNADA',
		'label' => 'Inicio Jornada',
		'options' => ['required']
	])

	<x-forms.input type="text" column="12 col-md-2" name="TISE_ANDEN" label="Andén" required />

	<x-forms.input type="text" column="12 col-md-2" name="TISE_VEHICULO" label="Vehículo" required />

	<x-forms.input type="text" column="12 col-md-2" name="TISE_PROCESO" label="Proceso" required />

	<x-forms.select column="12 col-md-2" name="TISE_TIPO_PROCESO" />
	<x-forms.select column="12 col-md-2" name="TISE_TIPO_TRANSPORTE" required req />

	<x-forms.input type="text" column="12 col-md-2" name="TISE_ORIGEN" label="Origen" required />

	<x-forms.input type="text" column="12 col-md-2" name="TISE_DESTINO" label="Destino" required />

	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 2,
		'name' => 'TISE_FINJORNADA',
		'label' => 'Fin Jornada',
		'options' => ['required']
	])

	<x-forms.input type="text" column="2" name="TISE_METRICA" label="Métrica" required />

	<x-forms.input type="text" column="2" name="TISE_PROGRESO" label="Progreso" required />

	<x-forms.input type="text" column="2" name="TISE_CALIFICACION" label="Calificación" required />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
