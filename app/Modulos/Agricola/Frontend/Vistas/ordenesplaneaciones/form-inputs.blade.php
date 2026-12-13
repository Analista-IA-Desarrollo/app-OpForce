<input type="hidden" 
	name="ORSE_ID" id="ORSE_ID"
	value="{{ $ordenServicio->getKey() }}">

<x-forms.input 
	type="select" column="12 col-md-6" 
	name="TERC_ID" label="Tercero"
	:data="$arrTerceros" req
/>

<x-forms.input 
	type="select" column="12 col-md-6" 
	name="PROV_ID" label="Proveedor"
	:data="$arrProveedores"
/>

<x-forms.input 
	type="date" column="12 col-md-4" 
	name="ORPL_FECHADESDE" label="Desde"
	step="0.001" req
/>

<x-forms.input 
	type="date" column="12 col-md-4" 
	name="ORPL_FECHAHASTA" label="Hasta"
	step="0.001" req
/>

<x-forms.input 
	type="number" column="12 col-md-4" 
	name="ORPL_CANTIDAD" label="Cantidad"
	step="0.001"
/>

<x-forms.input 
	type="text" column="12 col-md-4" 
	name="ORPL_SUBACTIVIDAD" label="Subactividad"
	step="0.001"
/>

<x-forms.input 
	type="textarea" column="12 col-md-12" 
	name="ORPL_NOTAS" label="Notas"
	step="0.001"
/>