@include('nucleo.ui.lib.datatable')

@push('head')
	<style type="text/css">
		th.col-id>input[type="checkbox"] {
			width: 20px;
			height: 20px;
		}

		td.col-id>input[type="checkbox"] {
			width: 25px;
			height: 25px;
		}
	</style>
@endpush

@push('scripts')
	@rinclude('datatable-footer')
	<script type="text/javascript">
		$(document).ready(function() {
			$('#msgModalLoading').modal('show');
			window.selectRows = [];

			@if (isset($select) && $select)

				window.validateIfSelectRows = function() {
					window.selectRows = [];
					$('td.col-id > :checkbox:checked').each(function(i) {
						selectRows[i] = $(this).val();
					});
				}


				window.enableBtnDeleteMultiple = function() {
					var checkCount = $('td.col-id > :checkbox:checked').length == 0;
					$('.dt-buttons>.btn-delete-mult').toggleClass('disabled', checkCount);
					if (checkCount) {
						window.selectRows = [];
					}
				}

				window.initCompleteTable = function() {
					//SelectALL th.col-id > input[type="checkbox"]
					$('#select_all').on('click', function(event) {
						var rows = tbIndex.rows({
							'search': 'applied'
						}).nodes();
						$('td.col-id > input[type="checkbox"]', rows).prop('checked', this.checked);
						enableBtnDeleteMultiple();
					});


					$('td.col-id > input[type="checkbox"]').on('click', function(event) {
						event.stopPropagation();
					});


					$('td.col-id > input[type="checkbox"]').on('change', function() {
						if (!this.checked) {
							//If checkbox is not checked
							var selectAll = $('#select_all').get(0);
							if (selectAll && selectAll.checked && ('indeterminate' in selectAll)) {
								//If selectAll is checked and has 'indeterminate' property
								selectAll.indeterminate = true;
							}
						}
						enableBtnDeleteMultiple();
					});

					enableBtnDeleteMultiple();
				}

				var btns = [{
					name: 'deleteMult',
					text: '<i class="far fa-trash-can" ></i>',
					className: 'btn-delete-mult btn-danger disabled',
					action: validateIfSelectRows,
					init: function(api, node, config) {
						$(node)
							.attr('data-toggle', 'modal')
							.attr('data-target', '#pregModalAction')
							.attr('data-tooltip', 'tooltip')
							.attr('data-title', 'Borrar')
							.attr('data-class', 'danger')
							.attr('data-id', 'multiples')
							.attr('data-method', 'DELETE')
							.removeClass('btn-default');
					}
				}];

				btns.push($.fn.dataTable.defaults.buttons)
			@else
				var btns = $.fn.dataTable.defaults.buttons;
			@endif

			$.each(btns, function(i, btn) {
				if (btn.extend !== 'colvis' && btn.name !== 'toggleColumns' && btn.name !== 'deleteMult') {
					btn.action = exportActionDataTable;
				}
			});

			/* For Export Buttons available inside jquery-datatable "server side processing" - Start
			- due to "server side processing" jquery datatble doesn't support all data to be exported
			- below function makes the datatable to export all records when "server side processing" is on */
			function exportActionDataTable(e, dt, button, config) {
				var self = this;
				var oldStart = dt.settings()[0]._iDisplayStart;
				dt.one('preXhr', function(e, s, data) {
					// Just this once, load all data from the server...
					data.start = 0;
					data.length = 2147483647;
					dt.one('preDraw', function(e, settings) {
						// Call the original action function
						if (button[0].className.indexOf('buttons-copy') >= 0) {
							$.fn.dataTable.ext.buttons.copyHtml5.action.call(self, e, dt, button,
								config);
						} else if (button[0].className.indexOf('buttons-excel') >= 0) {
							$.fn.dataTable.ext.buttons.excelHtml5.available(dt, config) ?
								$.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e, dt, button,
									config) :
								$.fn.dataTable.ext.buttons.excelFlash.action.call(self, e, dt, button,
									config);
						} else if (button[0].className.indexOf('buttons-csv') >= 0) {
							$.fn.dataTable.ext.buttons.csvHtml5.available(dt, config) ?
								$.fn.dataTable.ext.buttons.csvHtml5.action.call(self, e, dt, button,
									config) :
								$.fn.dataTable.ext.buttons.csvFlash.action.call(self, e, dt, button,
									config);
						} else if (button[0].className.indexOf('buttons-pdf') >= 0) {
							$.fn.dataTable.ext.buttons.pdfHtml5.available(dt, config) ?
								$.fn.dataTable.ext.buttons.pdfHtml5.action.call(self, e, dt, button,
									config) :
								$.fn.dataTable.ext.buttons.pdfFlash.action.call(self, e, dt, button,
									config);
						} else if (button[0].className.indexOf('buttons-print') >= 0) {
							$.fn.dataTable.ext.buttons.print.action(e, dt, button, config);
						}
						dt.one('preXhr', function(e, s, data) {
							// DataTables thinks the first item displayed is index 0, but we're not drawing that.
							// Set the property to what it was before exporting.
							settings._iDisplayStart = oldStart;
							data.start = oldStart;
						});
						// Reload the grid with the original page. Otherwise, API functions like table.cell(this) don't work properly.
						setTimeout(dt.ajax.reload, 0);
						// Prevent rendering of the full data to the DOM
						return false;
					});
				});
				// Requery the server with the new one-time export settings
				dt.ajax.reload();
			};
			//For Export Buttons available inside jquery-datatable "server side processing" - End

			window.tbIndex = $('#tabla')
				.addClass('responsive').attr('width', '100%')
				.DataTable({
					processing: true,
					serverSide: true,
					// Sin scrollX/scrollY: con «responsive» el encabezado quedaba en otra tabla y se desalineaba
					// del cuerpo, y la tabla se salía de su tarjeta. Ahora es una sola tabla; las columnas que no
					// caben pasan al detalle de la fila (botón ⌄) y, si aun así no cabe, se desplaza dentro de su caja.
					// select: {--!! isset($select) && $select ? '{ style:\'multi+shift\', selector: \'td:first-child\' }' : 'false' !!--},
					ajax: {
						url: '{{ isset($urlAjax) ? $urlAjax : route($route . '.getData', (isset($trash) ? compact('trash') : null)) }}',
						type: '{{ isset($action) ? $action : 'POST' }}',
						headers: {
							'X-CSRF-TOKEN': '{{ csrf_token() }}'
						}
					},
					buttons: btns,
					columnDefs: [{
							searchable: false,
							targets: 'notFilter'
						},
						{
							orderable: false,
							targets: 'notOrder'
						}
					],
					columns: [
						@php
							$is_route_auth = isset($route) && explode('.', $route)[0] == 'auth';
						@endphp
						@foreach ($columns as $i => $col)
							@php
								$is_colId = isset($select) && $select && preg_match('/^\w{4}\_ID$/', $col) && $i == 0;
								//ctype_upper permite excluir la columna que tenga minúsculas o termina con '_count' para no realizar búsquedas,
								//excepto si comienza por 'f_' o es una ruta del grupo Auth
								$is_var = (ctype_upper(str_replace(['_', '.'], '', $col)) || strpos($col, 'f_') == 0 || $is_route_auth) && !$is_colId && substr($col, -6) != '_count';
							@endphp {
								data: '{{ Arr::last(explode('.', $col)) }}',
								name: '{{ $col }}',
								@if ($is_colId)
									className: 'col-id',
									render: function(data, type, full, meta) {
										return '<input type="checkbox" name="id[]" value="' + $('<div/>')
											.text(data).html() + '">';
									},
								@endif
								searchable: {{ $is_var ? 'true' : 'false' }}
							},
						@endforeach {
							data: 'action',
							orderable: false,
							searchable: false
						}
					],
					drawCallback: function(settings) {
						@if (isset($select) && $select)
							initCompleteTable();
						@endif
						@rinclude('datatable-filters-alert')
						window.activateTooltips();
					},
					initComplete: function(settings, json) {
						$('#msgModalLoading').modal('hide');
					}
				});

			@rinclude('datatable-filters')

			$(window).on('resize', function() {
				window.tbIndex.columns.adjust();
				if (window.tbIndex.responsive) window.tbIndex.responsive.recalc();
				//window.tbIndex.draw()
			});

			window.tbIndex.on('processing.dt', function(e, settings, processing) {
				if (!processing) {
					window.tbIndex.columns.adjust();
					if (window.tbIndex.responsive) window.tbIndex.responsive.recalc();
				}
			});

			// Botón en datatables para filtro avanzado
			@rinclude('datatable-btn-filter')
		});

		function getHeight(){
			var height = $(window).height();
			var nav = $('.navbar-fixed-top').height();
			var foot = $('.navbar-fixed-bottom').height();
			var head = $('#page-wrapper > .row.page-head').height();
			return height - (nav+foot+head) - 160;
		}
	</script>
@endpush
