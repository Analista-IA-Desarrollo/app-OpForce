@include('nucleo.ui.lib.jquery-ui')

@push('scripts')
	<script type="text/javascript">
		$(function() {
			$("#{{ $first }}").autocomplete({
				source: function(request, response) {
					$.ajax({
						url: '{!! URL::route($ruta) !!}',
						dataType: "json",
						data: {
							term: request.term
						},
						success: function(data) {
							response(data);
						}
					});
				},
				minLength: 1,
				select: function(e, ui) {
					$('#{{ $first }}').val(ui.item.value);
					@if (isset($cod))
						$('#{{ $cod }}').val(ui.item.cod);
					@endif
					@if (isset($id))
						$('#{{ $id }}').val(ui.item.id);
					@endif
				},
				autofocus: true
			});
		});
	</script>
@endpush
