<script type="text/javascript">
	$(document).ready(function() {
		// Bloquea la pantalla mientras se envía un formulario. Se espera a que corran los demás
		// manejadores: si alguno canceló el envío (p. ej. faltan obligatorios), no se muestra nada.
		$('form').submit(function(e) {
			var button = $(this).find("button[type=submit]:focus"), nativo = e.originalEvent || e;
			setTimeout(function() {
				if (nativo.defaultPrevented || e.isDefaultPrevented()) return;
				button.attr('disabled', true);
				$('body').css('cursor', 'progress');
				if (button.data('toggle') != 'modal') {
					$('#msgModalLoading').modal('show');
				}
			}, 0);
		});
	});
</script>

<!-- Mensaje Modal al procesar submit del form -->
<div class="modal fade" id="msgModalLoading" role="dialog" data-backdrop="static" data-keyboard="false">
	<div class="modal-dialog modal-sm">
		<div class="modal-content">
			<div class="modal-body text-center">
				<h4>
					{{-- <i class="fas fa-circle-notch fa-spin fa-2x fa-fw" style="vertical-align: middle;"></i>  --}}
					<img src="{{ asset('/logo_diheke.png') }}" class="rotating-icon" width="40px" alt="...">
					Procesando...
				</h4>
			</div>
		</div>

	</div>
</div>
