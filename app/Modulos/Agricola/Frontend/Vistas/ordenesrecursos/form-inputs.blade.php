<input type="hidden" 
	name="ORSE_ID" id="ORSE_ID"
	value="{{ $ordenServicio->getKey() }}">

<x-forms.input 
	type="select" column="12 col-md-8" 
	name="TARI_ID" label="Recurso"
	:data="$arrTarifasRecursos" req
/>

<x-forms.input 
	type="number" column="12 col-md-4" 
	name="ORRE_CANTIDAD" label="Cantidad"
	step="0.001" req
/>