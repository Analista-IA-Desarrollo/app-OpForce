@push('head')
	<style type="text/css">
		#foto, #foto img  {
			max-height: 280px;
		}

		#foto img {
			object-fit: cover;
			border-radius: 10px;
			border: 1px solid #021a40;
		}
	</style>
@endpush

<div id="foto">
	<img class="img-responsive"
		src="{{ asset(
		    'fotos/activosfijos/' .
		        (isset($activoficha) && isset($activoficha->ACFI_FOTO) ? $activoficha->ACFI_FOTO : 'default-' . ($activoficha->activogrupo->ACGR_CODIGO ?? '') . '.png'),
		) }}"
		alt="Foto Activo Fijo" />
</div>
