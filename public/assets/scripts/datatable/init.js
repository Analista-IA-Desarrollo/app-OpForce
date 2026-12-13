// Variable global para almacenar las columnas que no se deben mostrar (las que no tienen clase all)
window.hiddenColumns = null;
window.noneColumns = null;
window.toggleColumns = function (event) {
	var table = window.tbIndex;
	var btn = $(event.currentTarget); //Botón que disparó el evento

	if (!window.hiddenColumns) {
		window.hiddenColumns = $(table.columns().header()).not('.all');
	}
	if (!window.noneColumns) {
		window.noneColumns = $(table.columns().header()).filter('.none');
	}
	window.hiddenColumns.toggleClass('all');
	window.noneColumns.toggleClass('none');
	btn.find('i').toggleClass('fa-eye').toggleClass('fa-eye-slash');
	table.responsive.rebuild();
	table.responsive.recalc();
	table.columns.adjust().draw();
}

$.extend( true, $.fn.dataTable.defaults, {
	lengthMenu: [[5,10,25,50,-1], [5,10,25,50,'Todos']],
	//retrieve: true,
	pagingType: 'simple_numbers',
	stateSave:  true,
	stateSaveParams: function (settings, data) {
		let order = $('#tabla').data('order');
		if(order != null || order != undefined){
			data.order = order;
		}
	},
	language: { 
		sProcessing:     'Procesando...', 
		sLengthMenu:     'Mostrar _MENU_ registros', 
		sZeroRecords:    'No se encontraron resultados', 
		sEmptyTable:     'Ningún dato disponible en esta tabla', 
		sInfo:           'Mostrando _START_ a _END_ de _TOTAL_ registros', 
		sInfoEmpty:      'Sin registros', 
		sInfoFiltered:   '(filtrado de un total de _MAX_ registros)', 
		sSearch:         'Buscar:', 
		sInfoThousands:  ',', 
		sLoadingRecords: 'Cargando...', 
		oPaginate: {
			sFirst:    '<i class="fas fa-angle-double-left" aria-hidden="true"></i>',
			sLast:     '<i class="fas fa-angle-double-right" aria-hidden="true"></i>',
			sNext:     '<i class="fas fa-chevron-right" aria-hidden="true"></i>',
			sPrevious: '<i class="fas fa-chevron-left" aria-hidden="true"></i>'
		}
	},
	dom: "<'row' <'pull-left datatable-filter' f <'btn-filter'>> <'pull-right' B>>"
		 +"<rt>"
		 +"<'row'<'form-inline'"
		 +" <'pull-left'l> <'pull-right'p> <'text-center'i> >>",
	buttons: [{
			name: 'toggleColumns',
			titleAttr: 'Mostrar todas las columnas',
			text:  '<i class="fas fa-eye"></i>',
			className: 'btn-secondary btn-columns',
			action: toggleColumns
		},{
			extend: 'csvHtml5',
			text:  '<i class="fas fa-file-alt text-primary"></i>',
			//exportOptions: { columns: ':visible' },
			titleAttr: 'CSV',
			action: function(e, dt, button, config) {
				$('#msgModalLoading').modal('show');
				var me = this;
				setTimeout(function(){
					$.fn.dataTable.ext.buttons.csvHtml5.action.call(me, e, dt, button, config); 
					$('#msgModalLoading').modal('hide');
				}, 500);
			},
			exportOptions: {
				//columns: ':visible',
				customizeData: function ( data ) {
					data['page'] = 'all';
				}
			}
		},{
			extend: 'excelHtml5',
			text:   '<i class="fas fa-file-excel text-success"></i>',
			titleAttr: 'Excel',
			action: function(e, dt, button, config) {
				$('#msgModalLoading').modal('show');
				var me = this;
				setTimeout(function(){
					$.fn.dataTable.ext.buttons.excelHtml5.action.call(me, e, dt, button, config);
					$('#msgModalLoading').modal('hide');
				}, 500);
			},
			exportOptions: {
				//columns: ':visible',
				customizeData: function ( data ) {
					data['page'] = 'all';
				}
			}
		},{
			extend: 'pdfHtml5',
			text:   '<i class="fas fa-file-pdf text-danger"></i>',
			//exportOptions: { columns: ':visible' },
			titleAttr: 'PDF',
			action: function(e, dt, button, config) {
				$('#msgModalLoading').modal('show');
				var me = this;
				setTimeout(function(){
					$.fn.dataTable.ext.buttons.pdfHtml5.action.call(me, e, dt, button, config);
					$('#msgModalLoading').modal('hide');
				}, 500);
			},
			exportOptions: {
				//columns: ':visible',
				customizeData: function ( data ) {
					data['page'] = 'all';
				}
			}
		},//{
		// 	extend: 'colvis',
		// 	text:  '<i class="fas fa-columns"></i>',
		// 	titleAttr: 'Ver Columnas'
		// }
	]
});

function datatableBtnAction(e, dt, node, config) {
	$('#msgModalLoading').modal('show');
	var me = this;
	var button = config.text.toLowerCase();
	if (typeof $.fn.dataTable.ext.buttons[button] === "function") {
		button = $.fn.dataTable.ext.buttons[button]();
	}
	setTimeout(function(){
		$.fn.dataTable.ext.buttons[button].action.call(me, e, dt, node, config);
		$('#msgModalLoading').modal('hide');
	}, 1);
}
