@push('scripts')
	<script type="text/javascript">
		//===================================================================
		//se encarga de mostrar la imagen y/o archivo

		$route = "{{ current_route_action() }}";

		if ($route == 'edit') {
			$("#imagenModal").on("click", function() {

				var ausearchivo = "{{ $producto->PROD_IMAGEN }}";
				var src = "{{ asset('fotos/productos/' . $producto->PROD_IMAGEN) }}";

				if (ausearchivo == "" || ausearchivo == null) {
					src = "{{ asset('fotos/productos/' . 'default.jpg') }}";
					$('#imagepreview').attr('src', src);
					$('#imagemodal').modal('show');

					$('#btndescargar').hide();
					$('#psinarchivos').show();

				} else {

					var img = new Image();
					img.src = src;

					if (!img.complete) {
						src = "{{ asset('fotos/productos/' . 'filedefault.png') }}";
						$('#imagepreview').attr('src', src);
						$('#imagemodal').modal('show');
					} else {
						src = "{{ asset('fotos/productos/' . $producto->PROD_IMAGEN) }}";
						$('#imagepreview').attr('src', src);
						$('#imagemodal').modal('show');
					}

					$('#pconarchivos').show();
				}
			});
		}
		//===================================================================	
	</script>
@endpush
