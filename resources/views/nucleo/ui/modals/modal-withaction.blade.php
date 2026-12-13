@push('scripts')
	<script src="{{ asset('assets/scripts/bootstrap/bootstrap-modal-fullscreen.js') }}"></script>
	<script src="{{ asset('assets/ecogestion/nucleo/modales.js?v=20250304') }}"></script>
	<script type="text/javascript">
		modales.route = '{{ isset($route) ? route($route . '.index') : '' }}';
	</script>
@endpush

@push('modals')
	<!-- Mensaje Modal para confirmar borrado de registro-->
	<div class="modal fade {{ isset($fullscreen) && $fullscreen ? 'modal-fullscreen' : '' }}" id="pregModalAction"
		role="dialog" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header panel-heading" style="border-top-left-radius: inherit; border-top-right-radius: inherit;">
					<h4 class="modal-title"><span class="title"></span> <span class="id"></span></h4>
				</div>

				<form id="frmModalAction" method="POST" action="" accept-charset="UTF-8" class="frmModal" enctype="multipart/form-data">
					<div class="modal-body">
						<div class="row descripcion">
							<div class="col-xs-1 col-md-offset-1">
							</div>
							
							<div class="col-xs-10 col-xs-offset-1 col-md-9">
							
						</div>
						</div>

						@if (isset($forms))
							@foreach ($forms as $form)
								<div class="row forms form_{{ $form }} hidden">
									@yield ('modal_form_'.$form)
								</div>
							@endforeach
						@endif

						<div class="row forms form_show hidden">
						</div>

						<div class="progress hidden" style="margin-top: 20px;">
							<div class="progress-bar progress-bar-primary" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
								style="width: 0%;">
								<span class="valuePorcent"></span>
							</div>
						</div>

					</div>

					<div class="log hidden">
						<div>
							<ul class="resultadosCarga list-group"
								style="max-height: 150px; overflow-y: auto; margin-top: 10px;text-align: left;">
							</ul>
						</div>

						<div class="btn btn-link pull-left">
							<label>
								<input type="checkbox" name="scrollLog" class="scrollLog" checked> Scroll log
							</label>
						</div>
					</div>

					<div class="modal-footer">
						<div class="pull-right">
							@csrf
							<input type="hidden" name="_method" value="" class="_method">

							{{ html()->button('<i class="fas fa-times" aria-hidden="true"></i> NO')
								->class('btn btn-xs btn-default btn-no')
								->attribute('type', 'button')
								->attribute('data-dismiss', 'modal')
							}}

							{{ html()->button('<i class="fas fa-save fa-fw" aria-hidden="true"></i> SI')
								->class('btn btn-xs btn-submit hidden')
								->attribute('type', 'button')
								->id('btn-delete-mult-ok' . ($name ?? ''))
							}}

							{{ html()->button('<i class="fas fa-save fa-fw" aria-hidden="true"></i> <span name="textBtnOk">SI</span>')
								->class('btn btn-xs btn-submit')
								->type('submit')
								->attribute('data-toggle', 'modal')
								->attribute('data-ajax', isset($ajax) && $ajax ? 'true' : 'false')
								->attribute('data-reload', isset($reload) && $reload ? 'true' : 'false')
								->attribute('data-backdrop', 'static')
								->attribute('data-keyboard', 'false')
								->attribute('data-target', '#msgModalLoading')
							}}
						</div>
					</div>
				</form>
			</div>
		</div>
	</div><!-- Fin de Mensaje Modal confirmar borrado de registro.-->

	@if (Session::has('deleteWithRelations'))
		<!-- Mensaje Modal para confirmar borrado de registro-->
		<div class="modal fade" id="deleteWithRelations" role="dialog" tabindex="-1">
			<div class="modal-dialog">
				<div class="modal-content panel-danger">
					<div class="modal-header panel-heading" style="border-top-left-radius: inherit; border-top-right-radius: inherit;">
						<h4 class="modal-title"><span class="nameClass">Registro</span> con relaciones</h4>
					</div>

					<div class="modal-body">
						<div class="row">
							<div class="col-xs-2">
								<i class="fas fa-exclamation-triangle fa-3x fa-fw"></i>
							</div>
							<div class="col-xs-10">
								<h4>
									<span class="nameClass">{{ Session::get('deleteWithRelations')['nameClass'] }}</span> tiene las siguientes
									relaciones:
								</h4>
								<ul>
									@foreach (Session::get('deleteWithRelations')['strRelations'] as $rel)
									<li>{{ $rel }}</li>
									@endforeach
								</ul>
								No es posible borrar el registro.
							</div>
						</div>
					</div>

					<div class="modal-footer">
						<button type="button" class="btn btn-xs btn-default" data-dismiss="modal">
							<i class="fas fa-times" aria-hidden="true"></i> OK
						</button>
					</div>
				</div>
			</div>
		</div><!-- Fin de Mensaje Modal confirmar borrado de registros masivos.-->
	@endif

@endpush
