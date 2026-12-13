modales = [];

$(function() {
	var modalDelWithRel = $('#deleteWithRelations');
	if(modalDelWithRel.length){
		modalDelWithRel.modal('show');
	}


	$('#pregModalAction').on('hide.bs.modal', function (event) {
		var modal = $(this);
		modal.find('.modal-body>.row.forms')
			.addClass('hidden')
			.find(':input[req], .dttmpicker[req]').removeAttr('required');

		return !window.processing;
	});


	//Carga de datos a mensajes modales para eliminar registros	
	$('#pregModalAction,#pregModalForm').on('show.bs.modal', function (event) {
		var modal = $(this);
		var button = $(event.relatedTarget); // Button that triggered the modal

		var alertType = button.data('class') ?? 'primary';
		modal.find('.modal-content').removeClass().addClass('modal-content panel-'+alertType);

		var iconBtn = button.find('i').attr('class');
		var btnSubmit = modal.find('.btn-submit');
		btnSubmit.removeClass().addClass('btn btn-xs btn-submit btn-'+alertType)
				.prop('disabled', false);
		if(iconBtn){
			btnSubmit.find('i').removeClass().addClass(iconBtn);
		}	

		let reload = button.data('reload');
		btnSubmit.data('reload', reload ?? false);
		btnSubmit.data('ajax', button.data('ajax') ?? false);
		$('.btn-no').prop('disabled', false);

		modal.find('.title').html(button.data('title') ?? button.data('originalTitle'));
		modal.find('.id').text(button.data('id') ? 'registro '+button.data('id') : '');
		modal.find('.model').html(button.data('model'));
	});

	$('#pregModalAction').on('show.bs.modal', function (event) {
		window.processing = false;

		var modal = $(this);
		var button = $(event.relatedTarget); // Button that triggered the modal
		var alertType = button.data('class') ?? 'primary';
		var btnSubmit = modal.find('.btn-submit');

		var form = modal.find('.modal-body>.row.form_'+button.data('form'));// OK
		var bodyDesc = modal.find('.modal-body>.row.descripcion');

		modalDialg = modal.find('.modal-dialog').removeClass('modal-lg modal-sm');
		if(button.data('size')){
			modalDialg.addClass('modal-'+button.data('size'));
		}

		//Carga de datos en formulario
		if(button.data('form') && form.length){
			bodyDesc.addClass('hidden');
			form.removeClass('hidden');

			if(button.data('form')==='show'){
				$('#msgModalLoading').modal('show');
				form.empty();
				form.load(button.data('action')+'/edit?modal=true', function(response, status, xhr) {
					if (status === 'error') {
						console.warn('Error al cargar el contenido del modal.');
					} else {
						// Abrir el modal después de cargar el contenido
						form.find(':input, .dttmpicker').attr('disabled','disabled').addClass('with-data');
						form.find('.btn-save').hide();
						$('#msgModalLoading').modal('hide');
					}
				});
				modal.find('.modal-footer').hide();
			} else {
				form.find(':input[req], .dttmpicker[req]').attr('required',true);
				btnSubmit.attr('disabled', true);
				fillForm(form, button);
				validateInput(btnSubmit);
			}
		} else {
			bodyDesc.removeClass('hidden');
			modal.find('.modal-footer').show();
			modal.find('.modal-body>.row.forms')
				.addClass('hidden')
				.find(':input[req], .dttmpicker[req]').removeAttr('required');
			
			modal.find('.modal-descripcion.label').removeClass().addClass('modal-descripcion label label-'+alertType);
		}
		
		modal.find('.forms:not(.hidden) input[type="hidden"][id$="_ID"]').trigger('change')

		modal.find('#btn-delete-mult-ok').addClass('hidden');
		modal.find(':submit').removeClass('hidden');
		modal.find('.progress').addClass('hidden');
		modal.find('.log').addClass('hidden');


		modal.find('[name="textBtnOk"]').text(button.data('textBtnOk') ? button.data('textBtnOk') : 'SI');
		btnSubmit.data('waitResponse', button.data('waitResponse') ?? true);

		if(button.hasClass('btn-delete-mult')){
			if(window.selectRows.length>0){
				var count = window.selectRows.length;
				var descripcion = count+' registro'+(count>1?'s':'')+' seleccionado'+(count>1?'s':'');
				modal.find('.modal-descripcion').html(descripcion);

				modal.find('.frmModal').attr('action', '#');

				modal.find('.progress').removeClass('hidden');
				modal.find('#btn-delete-mult-ok').removeClass('hidden');
				modal.find(':submit').addClass('hidden');
				modal.find('.log').removeClass('hidden');
				window.csrfToken = modal.find('input[name="_token"]').val();
			} else {
				toastr['warning']('No hay registros seleccionados.');
				return false;
			}
		} else {
			var descripcion = button.data('descripcion');
			modal.find('.modal-descripcion').html(descripcion);

			var urlForm = button.data('action');
			modal.find('.frmModal').attr('action', urlForm);

			// se agrega 16/07/2026
			console.log(button.data('method'));
			console.log(button.hasClass('btn-edit'));
			console.log(form.length);

			var methodForm = button.data('method');
			modal.find('input._method')
				.attr('value', methodForm ? methodForm : 'PUT')
				.attr('name',form.length && !button.hasClass('btn-edit') ? '__method' : '_method');

				console.log(modal.find('input._method').attr('name'));
				console.log(modal.find('input._method').val());
		}

	});


	$('#pregModalForm').on('show.bs.modal', function (event) {
		var modal = $(this);
		var button = $(event.relatedTarget); // Button that triggered the modal

		var path = button.data('path');
		modal.attr('path', path);

		var form = button.data('form') ?? path;
		var data = button.data('data');

		var btnCreate = modal.find('.btn-create');
		btnCreate.data('action', path).data('form', form);
		buildTable( modal.find('#tablaModal'), path ?? data);
	});



	$('#frmModalAction').submit(function(event) {
		var btnSubmit = $(event.submitter);

		console.log('ENTRO AL SUBMIT');

		var btnSubmit = $(event.submitter);

		console.log(btnSubmit);
		console.log(btnSubmit.data('ajax'));
		console.log(btnSubmit.data('reload'));

		var modalLoading = $('#msgModalLoading');
		var modalBackdrop = modalLoading.data('bs.modal').$backdrop;
		
		modalBackdrop.css('z-index', 3040);
		modalLoading.css('z-index', 3050);

		if(btnSubmit.data('ajax')){
			event.preventDefault();
			var form = $(this);
			var actionUrl = form.attr('action');
			var method = form.attr('method');
			var reload = btnSubmit.data('reload');

			ajaxGetData(actionUrl, 'getResponseSubmit', new FormData(this), method, null, reload);
			$('#msgModalLoading').modal('hide');
			btnSubmit.removeAttr('disabled')
		}

		if(btnSubmit.data('waitResponse')==false){
			$('#msgModalLoading').modal('hide');
			$('#pregModalAction').modal('hide');
			$('body').css('cursor', 'auto')
		}
	});


	$('#btn-delete-mult-ok').on('click', function (event) {
		window.processing = true;
		$(this).prop('disabled', true);
		$('.btn-no').prop('disabled', true);
		deleteMultiple();
	});


	//Valida si todos los campos del formulario están completos
	$(document).on('change keyup dp.change',
	'.row.forms :not(.hidden) :input[required]:visible, .row.forms :not(.hidden) .dttmpicker[required]',
	function(){
		validateInput($(this));
	});

})

function validateInput($input) {
	inputAll = $('.row.forms :not(.hidden) :input[required]');
	inputEmpty = inputAll.filter(function (i) {
		return $.trim($(this).val()).length == 0
	});
	var isValid = inputEmpty.length==0;
	btnSubmit = $input.parents('.frmModal').find('.btn-submit:submit');
	btnSubmit.attr('disabled', !isValid);
}

function fillForm( $form, $button ) {
	if($button.attr('name')=='edit'){
		var row = $button.parents('tr');

		$form.find('label').each(function () {
			$label = $(this);
			const $cell = row.find('td[class*="-'+$label.text().replace(' *','').trim()+'-"]');
			$input = $label.prev();

			let type = $input.prop('nodeName');

			// Definir el tipo y el input
			switch(type){
				case 'SPAN': //select2
					var select = $input.prev('select');
					if(select.length){
						type = 'SELECT';
						$input = $input.prev('select');
					}
					break;
				case 'DIV':
					type = 'INPUT';
					$input = $input.children();
					if($input.hasClass('number-container')){
						$input = $input.find('input, span.number-display');
					}
					break;
			}

			//Seleccionar un valor dependiendiendo del tipo
			switch(type){
				case 'SELECT': 
					if(!$input.attr('ajax')){
						setValueOptionInSelect($input, $cell);
					} else {
						// Escuchar el evento 'dropdown-filled' lanzado al finalizar la carga por ajax
						$input.on('dropdown-filled', function (event, $select) {
							setValueOptionInSelect($select, $cell);
						});
					}
					break;
				case 'INPUT': 
				case 'TEXTAREA': 
					let text = $cell.text();
					if($input.prop('type') === 'checkbox'){
						// Lista de valores que representan "true"
						const trueValues = ['TRUE', 'SI', 'ON', 'YES', '1', 'VERDADERO', 'ACTIVO'];
						// Verificar si el texto está en la lista de valores "true"
						$input.prop('checked', trueValues.includes(text));
					} else {
						$input.val(text).trigger('change');
						if($input.parent().hasClass('number-container')){
							// Actualiza el span donde se visualiza el número con separador de miles
							window.setCurrencyFormatInput($input.attr('id'));
						}
					}
					break;
				default:
					console.warn('Tipo '+type+' no definido.', $input, $label);
			}
		});
	}
}

function setValueOptionInSelect( $input, $cell ) {
	opt = $input.find('option')
				.filter((i, opt) => {
					const optionText = $(opt).text().trim().replace(/\s+/g, ' ');
					const cellText = $cell.text().trim().replace(/\s+/g, ' ');
					return optionText === cellText;
				}).val();
	$input.val(opt).trigger('change');
}

function buildTable( $table, $path ) {
	if($table.length){
		//$('#msgModalLoading').modal('show');
		var thead = $table.find('thead > tr');
		var tbody = $table.find('tbody');
		if ( $.fn.DataTable.isDataTable( $table ) ) {
			$table.DataTable().destroy();
		}
		thead.empty();
		tbody.empty();

		if(Array.isArray($path)){
			setDataTable($path, null, null, $table);
		} else {
			ajaxGetData($path+'/getDataJson', 'setDataTable', {}, 'POST', $table);
		}
	}
}

function setDataTable($data, textStatus, jqXHR, $table) {
	$data = $data.original ? $data.original.data : $data;
console.log($data);
console.log(textStatus);


	if($data.length>0){
		var thead = $table.find('thead > tr');
		var tbody = $table.find('tbody');
		var cols = [];
		var keys = $data.length==0 ? [] : Object.keys($data[0]);
		let countBtns = $($data[0].action).length;
		let size = (countBtns<=3 ? countBtns*29.34 : 89)+'px';

		$.each( keys, function( key, value ) {
console.log('++++++++++++++++++++++++++++++++++++++++++++++');
			thead.append('<th class="'+(value=='action'?'all':(value.includes('_')?' never':''))+'">'+
							(value=='action'?'':value)+
						'</th>'
			);
console.log(value);

			cols.push({ 
				data: value,
				className: '-'+value+'-',
				width: (value=='action' ? size : null)
			});
		});

		$table.DataTable({
			destroy: true,
			searching: false,
			buttons: [],
			pageLength: 5,
			lengthChange: false,
			data: $data,
			columns: cols
		});
	} else {
		toastr['info']('No se encontraron registros.');
	}

	$('#msgModalLoading').modal('hide');
}


function getResponseSubmit($data, textStatus, jqXHR) {
	if(jqXHR.responseJSON.reload===true){
		location.reload();
	} else {
		var table = $('#tablaModal');

		if(table.length){
			buildTable(table, $('#pregModalForm').attr('path'));
		} else if (typeof window.savedSuccess === "function"){
			window.savedSuccess($data, textStatus, jqXHR);
		}

		// var table = $('#tablaModal');
		// if ($.fn.DataTable.isDataTable( table )) {
		// 	table.DataTable()
		// 		.row( $(this).parents('tr') )
		// 		.remove()
		// 		.draw();
		// }

		$('#frmModalAction').find(':input:visible').each(function () {
			$(this).val('');
		});
		$('#pregModalAction').modal('hide');
		toastr['success'](jqXHR.responseJSON['msg']);
	}
}


function deleteMultiple( i=0 ) {
	var id = window.selectRows[i];
	var route = modales.route+'/'+id+'/delete';
	i++;
	var cantRows = window.selectRows.length;
	var porcent = (i/cantRows*100).toFixed(0);

	$.ajax({
			async:	true, 
			url: 	route,
			type:	'POST',
			headers:{ 'X-CSRF-TOKEN': window.csrfToken }
		})
		.done(function( data, textStatus, jqXHR ) {
		})
		.fail(function( jqXHR, textStatus, errorThrown ) {
		})
		.always(function( data, textStatus, jqXHR ) {
			if (jqXHR === 'Forbidden') {
				updateBarProgress(100, 'danger');
				addLog(0, 'Error en la conexión con el servidor. Presione F5.');
			} else {
				if (i == cantRows) {
					processing = false;
					updateBarProgress(100);
					refreshTable();
				} else {
					if(typeof data['csrfToken'] === 'string'){
						window.csrfToken = data['csrfToken'];
					}
					updateBarProgress(porcent);
					deleteMultiple(i);
				}

				if (typeof jqXHR.responseJSON === 'undefined')
					addLog(i, 'NetworkError: 500 Internal Server Error.');
				else
					addLog(i, data);
			}
		});
}


function updateBarProgress(porcent, bar_class) {
	if (typeof bar_class === 'undefined') {var bar_class = 'primary';}

	var progBar = $('.progress-bar');

	progBar
		.css('width', porcent+'%')
		.css('min-width', '2em')
		.attr('aria-valuenow', porcent);

		if(bar_class == 'danger'){
			progBar.addClass('progress-bar-danger');
				//.find('.valuePorcent').append('<span> Error</span>');
		} else {
			if(porcent == 100){
				progBar.addClass('progress-bar-success');
			}
			progBar.find('.valuePorcent').text(porcent+' %');
		}
}

function addLog(row, log) {
	var status;
	var logMsg;
	if(typeof log === 'string'){
		logMsg = log;
	} else if(typeof log === 'object'){
		status = log['status'];
		logMsg = log['msg'];
	}

	var alert_class = '';
	switch(status){
		case 'OK':
			alert_class = 'success';
			break;
		case 'ERR':
			alert_class = 'danger';
			break;
		default:
			if(typeof status === 'string')
				alert_class = status;
			else
			alert_class = 'danger';
			break;
	}

	var resultados = $('.resultadosCarga');
	resultados.append(
			'<li class="list-group-item list-group-item-'+alert_class+'" style="padding: 0px 15px;">'+
				'<strong>'+row+': </strong>'+logMsg+
			'</li>'
		);
	if( $('.scrollLog').is(':checked') ){
		resultados.scrollTop(resultados.prop('scrollHeight'));
	}
}

function refreshTable() {
	$('.btn-no').prop('disabled', false);
	window.processing = false;
	tbIndex.ajax.reload( function(){
		$('#select_all').prop('checked', false);
		if($.isFunction(window.parent.initCompleteTable))
			window.parent.initCompleteTable();

	});
}