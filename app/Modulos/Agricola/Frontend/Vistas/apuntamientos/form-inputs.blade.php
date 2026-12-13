@rinclude('form-inputs-scripts')
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="select" column="12 col-md-4 col-lg-4"
		name="CLIE_ID" label="Cliente"
		:data="$arrClientes" required
	/>

	<x-forms.input type="select" column="12 col-md-8 col-lg-8" name="ORSE_ID" 
		label="Orden de Servicio" required
		:data="$arrOrdenesServicios ?? []"
		:dependiente="[
			'url' => 'gestion-negocio/buscaOrdenesServicio',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'ORSE_DATOS',
		]" 
	/>

	<x-forms.input type="select" column="12 col-md-5" name="ORRE_ID" 
		label="Recurso" required
		:dependiente="[
			'url' => 'gestion-negocio/buscaRecursosOrdenesServicio',
			'selectPadre' => 'ORSE_ID',
			'nombreBusqueda' => 'RECU_DESCRIPCION',
			'optgroup' => 'RECU_TIPO'
		]"
	/>

	<x-forms.input type="select" column="12 col-md-5" name="ZONA_ID" 
		label="Zona" required
		:data="$arrZonas ?? []"
		:dependiente="[
			'model' => 'Zona',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'ZONA_DESCRIPCION',
		]"
	/>

	<x-forms.input
		type="checkbox" column="12 col-md-2"
		name="APUN_ESPROVEEDOR" label="¿Es Proveedor?"
	/>

	<x-forms.input type="select" column="12"
		name="TERC_ID" label="Tercero"
		:data="$arrTerceros"
		multiple="true" required
	/>

	<x-forms.input type="select" column="12 hidden"
		name="PROV_ID" label="Proveedor"
		:data="$arrProveedores"
		multiple="true" req disabled
	/>

	<x-forms.input type="number" column="12 col-md-2 col-lg-3" 
		name="APUN_CANTIDAD" label="Cantidad"
		size="999999999999999" step="0.0001" required
	/>

	<x-forms.input type="date" column="12 col-md-4 col-lg-3"
		name="APUN_FECHA" label="Fecha" 
		required
	/>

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
		name="APUN_METRICAANTERIOR" label="Horómetro/Odómetro Anterior" readonly
	/>

	<x-forms.input type="number" column="12 col-md-3 col-lg-3" 
		name="APUN_METRICAACTUAL" label="Horómetro/Odómetro" disabled
		size="999999999999999" step="0.1"
	/>

	{{-- Mantenimiento: máquina usada (opcional). Solo aparece si el recurso tiene máquinas registradas. --}}
	<x-forms.input type="select" column="12 col-md-6 col-lg-6 hidden"
		name="ACFI_ID" label="Máquina usada (opcional)"
		:data="[]"
		textHelp="Elija la unidad exacta (p. ej. GUA-03) para que sus horas lleguen a su plan de mantenimiento."
	/>

    <x-forms.input type="select" column="12 col-md-6 col-lg-4 hidden"
        name="TATE_ID" label="Tarifa Tercero" disabled
    />

	<x-forms.input type="textarea" column="12 col-md-12"
		name="APUN_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<x-forms.input type="file" column="6" name="APUN_FOTOANTES" label="Fotografía Antes"
		accept=".jpg, .jpeg, .png" />

	<x-forms.input type="file" column="6" name="APUN_FOTODESPUES" label="Fotografía Después"
		accept=".jpg, .jpeg, .png" />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>