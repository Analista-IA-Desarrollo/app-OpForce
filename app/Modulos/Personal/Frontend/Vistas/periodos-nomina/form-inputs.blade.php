<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="select" column="12 col-sm-2" name="PERI_ID" label="Mes" :data="$arrPeriodos" required />
	<x-forms.input type="text" column="12 col-sm-8" name="PENO_DESCRIPCION" label="Descripción" maxlength="300" required />
	<x-forms.input type="number" column="12 col-sm-1" name="PENO_ANO" label="Año" min="2010" max="2099" required />
	<x-forms.input type="checkbox" column="12 col-sm-1" name="PENO_ENABLED" label="Habilitado" />

	{{-- <x-forms.input type="date" column="3" name="PENO_FECHADESDE" label="Fecha Desde" required />
	<x-forms.input type="date" column="3" name="PENO_FECHAHASTA" label="Fecha Hasta" :linkDate="['min' => 'PENO_FECHADESDE', 'addDays' => 1]" required /> --}}
	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '12 col-sm-3',
		'name' => 'PENO_FECHADESDE',
		'label' => 'Fecha Desde',
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '12 col-sm-3',
		'name' => 'PENO_FECHAHASTA',
		'label' => 'Fecha Hasta',
		'linkDate' => ['min' => 'PENO_FECHADESDE', 'addDays' => 1],
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'datetime',
		'column' => '12 col-sm-3',
		'name' => 'PENO_FECHALIMITE',
		'label' => 'Fecha Límite de Reporte',
		'linkDate' => ['min' => 'PENO_FECHADESDE'],
		'options' => ['required'],
	])
	<x-forms.input type="select" column="12 col-sm-3" name="PENO_ESTADO" label="Estado" :data="['INACTIVO' => 'INACTIVO', 'ACTIVO' => 'ACTIVO', 'LIQUIDADO' => 'LIQUIDADO']" required />


	<x-forms.input type="textarea" column="12" name="PENO_OBSERVACIONES" label="Observaciones" maxlength="300" />


	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
