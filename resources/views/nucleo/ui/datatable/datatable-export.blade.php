@include('nucleo.ui.lib.datatable')

@push('scripts')
	@rinclude('datatable-footer')
	<script type="text/javascript">
		$(function() {
			window.tbIndex = $('#tabla, .datatable')
				.addClass('responsive').attr('width', '100%')
				.DataTable({
					scrollY: '50vh',
					columnDefs: [{
							searchable: false,
							targets: 'notFilter'
						},
						{
							orderable: false,
							targets: 'notOrder'
						}
					],
					drawCallback: function(settings) {
						@rinclude('datatable-filters-alert')
					}
				});
			@rinclude('datatable-filters')
			// Botón en datatables para filtro avanzado
			@rinclude('datatable-btn-filter')
		});
		
	</script>
@endpush
