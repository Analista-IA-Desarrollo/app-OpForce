<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="text" column="12 col-md-3" name="GRUP_CODIGO" label="Código" maxlength="10" required />
	<x-forms.input type="select" column="12 col-md-3" name="GRUP_TIPO" label="Tipo Grupo" :data="[
	    'NO APLICA' => 'NO APLICA',
	    'OPERATIVO' => 'OPERATIVO',
	    'MANTENIMIENTO' => 'MANTENIMIENTO',
	    'ADMINISTRATIVO' => 'ADMINISTRATIVO',
	]" required />
	<x-forms.input type="text" column="12 col-md-6" name="GRUP_DESCRIPCION" label="Descripción" maxlength="100"
		required />

	<x-forms.input type="select" column="12 col-md-3" name="GRUP_ESTADO" label="Estado" :data="['ACTIVO' => 'ACTIVO', 'INACTIVO' => 'INACTIVO']" required />
	<x-forms.input type="color" column="12 col-md-3" name="GRUP_COLOR" label="Color" />

	<x-forms.input type="textarea" column="12" name="GRUP_OBSERVACIONES" label="Observaciones" maxlength="300" />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-organizacionales/grupos'])

</div>
