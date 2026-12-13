{{-- Utilizado para mostrar mensajes provenientes de los controladores --}}

<!-- ALERTAS -->
<div class="alerts">
	@if (Session::has('alerts'))
		@foreach (Session::get('alerts') as $alert)
			<div class="alert alert-{{ $alert['type'] }} alert-flash">
				<a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
				<strong><i class="{{ $alert['icon'] }} fa-2x fa-pull-left" aria-hidden="true"></i></strong>
				{{ $alert['msg'] }}
			</div>
		@endforeach
	@endif

</div>
<!-- MODALES -->
<!-- Mensaje Modal-->
<div class="modal fade" id="messageModal" role="dialog" tabindex="-1">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header panel-heading" style="border-top-left-radius: inherit; border-top-right-radius: inherit;">
				<h4 class="modal-title"></h4>
			</div>

			<div class="modal-body">
				<div class="row" style="display: flex; align-items: center;">
					<div class="col-xs-2">
						<i class="icon fa-5x fa-fw"></i>
					</div>
					<div class="col-xs-10">
						<h4 id="message"></h4>
					</div>
				</div>
			</div>

			<div class="modal-footer">
				<button type="button" class="btn btn-xs btn-success" data-dismiss="modal">
					<i class="fas fa-times" aria-hidden="true"></i> OK
				</button>
			</div>
		</div>
	</div>
</div><!-- Fin de Mensaje Modal.-->

@push('scripts')
	<script type="text/javascript">
		//Se cierra la alerta a los 10 segundos.
		setTimeout(function() {
			$('.alert-flash').slideUp(500, function() {
				//$(this).alert('close');
			});
		}, 10 * (1000));

		//Si el mensaje es modal, se configura la ventana según el tipo de mensaje (success, warning y danger).
		@if ($modal = Session::get('modals'))
			$(function() {
				var modal = $('#messageModal');
				// El mensaje puede traer texto del usuario o de un error: solo se permiten etiquetas de formato, sin atributos
				modal.find('#message').html({!! json_encode(preg_replace('#<(/?)(b|strong|i|em|br|ul|ol|li|p|small)\b[^>]*>#i', '<$1$2>', strip_tags((string) $modal['msg'], '<b><strong><i><em><br><ul><ol><li><p><small>')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!});
				modal.find('.icon').addClass('{{ $modal['icon'] }}');
				modal.find('.modal-content')
					.addClass('panel-{{ $modal['type'] }}')
					.find('.modal-title').text('{{ $modal['title'] }}');
				modal.modal('show');
			})
		@endif
	</script>
@endpush

@php
	// Se eliminan los mensajes en la sesión
	Session::forget(['alerts', 'modals']);
@endphp