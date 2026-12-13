@push('scripts')
<script type="text/javascript">
$(function() {
	$('#RECU_ID').change(function() {
		let tariTipo = $(this).find(':selected').parent().attr('label');
		let tariManoobra = '{{ \App\Modulos\Agricola\Backend\Modelos\Recurso::TIPOS['MANOOBRA'] }}';
		let tariMaquinaria = '{{ \App\Modulos\Agricola\Backend\Modelos\Recurso::TIPOS['MAQUINARIA'] }}';

		if (tariTipo === tariManoobra) {
			$('#ACFI_ID').prop('disabled', true);
			$('#CARG_ID').prop('disabled', false).prop('required', true);
		} else if (tariTipo === tariMaquinaria) {
			$('#ACFI_ID').prop('disabled', false).prop('required', true);
			$('#CARG_ID').prop('disabled', true);
		} else {
			 toastr.warning('Recuerde seleccionar un tipo para determinar los condicionantes de tarifa.', 'Importante!');
		}
	}).trigger('change');

	$('#PROV_ID').change(function() {
		if ($(this).val() != null && $(this).val() != 'undefined') {
			toastr.info('Recuerda que si seleccionas un proveedor, debes detallar la tarifa para este (Valor Proveedor).', 'Info');
			$('#TARI_VALORPROVEEDOR').prop('required', true);
		}		
	});
});
</script>
@endpush
