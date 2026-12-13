<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<div class="col-xs-12 col-md-2" style="display: top; justify-content: center; align-items: center; height: 280px;">
		@rinclude('photo-activofijo')
	</div>

	<div class="col-xs-12 col-md-10" style="padding-right: 0px; padding-left: 0px;">

		<fieldset class="form-group">
		<legend>Datos Básicos:</legend>

			<x-forms.input type="text" column="4" name="ACFI_CODIGO" label="Código" min="1" max="10" required readonly />

			<x-forms.input type="text" column="8" name="ACFI_SERIAL" label="Serial" maxlength="50" />

			<x-forms.input type="text" column="8" name="ACFI_DESCRIPCION" label="Descripción" maxlength="100" required />

			<x-forms.input type="text" column="4" name="ACFI_MARCA" label="Marca" maxlength="50" />

			<x-forms.input type="text" column="3" name="ACFI_MODELO" label="Modelo" maxlength="50" />

			<x-forms.input type="date" column="3" name="ACFI_FECHACOMPRA" label="Fecha Compra" />

			<x-forms.input type="date" column="3" name="ACFI_FECHAULTIMOMTTO" label="Último Mtto" />

			<x-forms.input type="date" column="3" name="ACFI_FECHASIGUIENTEMTTO" label="Siguiente Mtto" />

			<x-forms.input type="date" column="3" name="ACFI_FECHAGARANTIA" label="Fecha de Garantía" />

		</fieldset>

		<fieldset class="form-group">
		<legend>Características:</legend>

			<x-forms.input type="number" column="3" name="ACFI_VIDAUTIL" label="Vida Util (Meses)" min="1" />

			<x-forms.input type="number" column="3" name="ACFI_PESO" label="Peso (Kg)" min="0" />

			<x-forms.input type="text" column="3" name="ACFI_ALTO" label="Alto" maxlength="50" />

			<x-forms.input type="text" column="3" name="ACFI_ANCHO" label="Ancho" maxlength="50" />

			<x-forms.input type="text" column="3" name="ACFI_LARGO" label="Largo" maxlength="50" />

			<x-forms.input type="number" column="3" name="ACFI_PRECIOCOMPRA" label="Precio de Compra" placeholder="$" />

		</fieldset>

		<fieldset class="form-group">
		<legend>Otros Datos:</legend>

		<x-forms.input type="select" column="3" name="ACGR_ID" label="Grupo" :data="$arrActivosGrupos" required />

		<x-forms.input type="select" column="3" name="PROV_ID" label="Proveedor" :data="$arrProveedores" />

		<x-forms.input type="select" column="6" name="TERC_ID" label="Responsable" :data="$arrTerceros" />

		<x-forms.input type="select" column="6" name="EMPL_ID" label="Empresa" :data="$arrEmpleadores" required />

		<x-forms.input type="text" column="3" name="ACFI_TIEMPOGARANTIA" label="Tiempo Garantía" maxlength="50" />

		<x-forms.input type="select" column="3" name="ACLO_ID" label="Ubicación" :data="$arrActivosUbicaciones" />

		<x-forms.input type="file" column="12" name="ACFI_FOTO" label="Fotografía"
				accept=".jpg, .jpeg, .png" />

		<x-forms.input type="select" column="3" name="ACFI_ESTADO" label="Estado" :data="['ACTIVO' => 'ACTIVO', 'BAJA' => 'BAJA']" required />

		<x-forms.input type="date" column="3" name="ACFI_FECHABAJA" label="Fecha Baja" />

		</fieldset>
	</div>

	<x-forms.input type="textarea" column="12" name="ACFI_OBSERVACIONES" label="Observaciones" maxlength="300" />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>