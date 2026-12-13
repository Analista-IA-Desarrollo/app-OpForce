@include('nucleo.ui.lib.datatable')

@push('scripts')
	<script type="text/javascript">
		$(function() {
			window.tbIndex = $('#tabla, .datatable')
				.addClass('responsive').attr('width', '100%')
				.DataTable({
					columnDefs: [{
							searchable: false,
							targets: 'notFilter'
						},
						{
							orderable: false,
							targets: 'notOrder'
						}
					],
					buttons: [],
					pageLength: 5,
					dom: "<rt>" +
						"<'col-xs-12 col-sm-4'<'pull-left' f>>" +
						"<'pull-right'<'form-inline'" +
						" <'col-sm-6' l>" +
						"<'col-sm-6' p>>>"
				});
		});
	</script>
@endpush
