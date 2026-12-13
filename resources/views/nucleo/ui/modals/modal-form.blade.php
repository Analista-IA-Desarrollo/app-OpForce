@include('nucleo.ui.lib.datatable')
@include('nucleo.ui.modals.modal-withaction', [
	'fullscreen' => false,
	'ajax' => true,
	'forms' => $forms ?? null,
])

@push('scripts')
	<script type="text/javascript">
		$(function() {
			$("#pregModalAction").css('z-index', '2051');
			$("#deleteWithRelations").css('z-index', '2052');
			$("#msgModalLoading").css('z-index', '2052');
		});

		Pace.on('done', function() {
			$('.btn-form').removeAttr('disabled');
		});
	</script>
@endpush

@push('modals')
	<div class="modal fade {{ isset($fullscreen) && $fullscreen ? 'modal-fullscreen' : '' }}" id="pregModalForm" path=''
		role="dialog" tabindex="-1">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header panel-heading" style="border-top-left-radius: inherit; border-top-right-radius: inherit;">
					<h4 class="modal-title">
						<span class="title"></span>
						<span class="pull-right">
							<button type="button" 
								class="btn btn-xs btn-default btn-no"
								data-dismiss="modal"
							>
								<i class="fas fa-times" aria-hidden="true"></i> Salir
							</button>

							@if (!isset($buttonCreate) || $buttonCreate)
								<button type="button" 
									name="create"
									class="btn btn-xs btn-primary btn-create"
									data-toggle="modal"
									{{-- data-size="lg" --}}
									data-class="primary"
									data-ajax="true"
									data-method="POST"
									data-target="#pregModalAction"
									data-tooltip="tooltip"
									data-title="Crear"
									data-text-btn-ok="Guardar"
								>
									<i class="fas fa-plus" aria-hidden="true"></i> Nuevo
								</button>
							@endif
						</span>
					</h4>
				</div>
				<div class="modal-body">
					<div class="row test">
						<table id="tablaModal" class="table-striped responsive table" width="100%">
							<thead>
								<tr></tr>
							</thead>
							<tbody>
							</tbody>
						</table>
					</div>
				</div>
				<div class="modal-footer"></div>
			</div>
		</div>
	</div>
@endpush
