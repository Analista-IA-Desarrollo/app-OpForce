{{-- 
	Modal con formulario para realizar carga de archivo excel con información para crear/actualizar registros.
	Las filas son procesadas por Javascript y enviadas una por una al controlador. -Shinseiki86-

		@include('nucleo.ui.modals.modal-import', ['model'=>'User'])
--}}

@can('app-model')
	@push('scripts')
		{{-- Librería para manejo de Excel --}}
		<script src="{{ asset('assets/scripts/js-xlsx/shim.min.js?v=20250112') }}"></script>
		<script src="{{ asset('assets/scripts/js-xlsx/xlsx.core.min.js?v=20250112') }}"></script>
		<script src="{{ asset('assets/scripts/momentjs/moment-with-locales.min.js') }}"></script>
		<script src="{{ asset('assets/ecogestion/nucleo/importar-excel.js?v=20250921') }}"></script>
		<script type="text/javascript">
			modalRoute = '{{ isset($modalRoute) ? route($modalRoute) : route('app.createFromAjax', [$model]) }}';
			model = '{{ $model }}';
			rowHeader = '{{ $rowHeader ?? 1 }}';
			$(function() {
				initImportModelFromExcel(model, modalRoute, '{{ csrf_token() }}');
			})
		</script>
	@endpush

	<button type="button" 
		class="btn btn-{{ isset($class) ? $class : 'success' }}"
		data-toggle="modal"
		data-target="{{ '#pregModalImport' . $model }}"
		data-tooltip="tooltip"
		title="{{ isset($title) ? $title : 'Importar desde Excel' }}">
		<i class="fas fa-file-excel" aria-hidden="true"></i>
	</button>


	@push('modals')
		<div class="modal fade" id="pregModalImport{{ $model }}" role="dialog" tabindex="-1" data-backdrop="static">
			<div class="modal-dialog">
				{{ html()->form('POST')->id('formImport'.$model)->open() }}
					<div class="modal-content panel-{{ isset($class) ? $class : 'success' }}">

						<div class="modal-header panel-heading" style="border-top-left-radius: inherit; border-top-right-radius: inherit;">

							<button type="button" class="close" data-dismiss="modal" aria-label="Close">
								<span aria-hidden="true">&times;</span>
							</button>
							<span class="pull-right" style="padding-right: 10px;">
								<a class='btn btn-info btn-xs' role='button'
									href="{{ route('eco.plantilla', isset($template) ? $template : $model) }}" download>
									<i class="fas fa-download" aria-hidden="true"></i> Descargar plantilla
								</a>
							</span>

							<h4 class="modal-title">
								{{ isset($title) ? $title : 'Importar XLS' }}
							</h4>

						</div>

						<div class="modal-body">

							<div class="row forms">
								<x-forms.input type="file"
									name="archivo" label="Archivo"
									accept=".xls*" required
								/>
							</div>

							@if (isset($forms))
								@foreach ($forms as $form)
									<div class="row forms form_{{ $form }}">
										@yield ('modal_form_'.$form)
									</div>
								@endforeach
							@endif

							<div class="progress">
								<div class="progress-bar progress-bar-primary" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
									style="width: 0%;">
									<span class="valuePorcent"></span>
								</div>
							</div>

						</div>

						<div class="modal-footer">

							<div class="btn btn-link pull-left">
								<label>
									<input type="checkbox" id="scrollLog" checked> Scroll log
								</label>
							</div>

							@if (!(isset($hidden_only_update) && $hidden_only_update))
								<div class="btn btn-link pull-left">
									<label>
										<input type="checkbox" id="only_update"> Actualizar datos
										<i class="fas fa-question-circle" aria-hidden="true" data-tooltip="tooltip" data-container="body"
											title="El archivo no requiere todos los campos, solo los que se desea actualizar."></i>
									</label>
								</div>
							@endif

							<input type="hidden" 
								name="force_create"
								value="{{ (int) (isset($force_create) && $force_create) }}">

							<button type="button" class="btn btn-default" data-dismiss="modal" id="cancelLoad">
								<i class="fa fa-times" aria-hidden="true"></i> Cancelar
							</button>

							<button type="button" class="btn btn-success" data-dismiss="modal" id="cargarExcel" disabled>
								<i class="fa fa-save" aria-hidden="true"></i> Cargar
							</button>

							<ul id="resultadosCarga" class="list-group"
								style="max-height: 150px; overflow-y: auto; margin-top: 10px;text-align: left;">
							</ul>

						</div>
					</div>
				{{ html()->form()->close() }}
			</div>
		</div>
	@endpush

@endcan
