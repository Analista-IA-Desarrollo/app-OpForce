window.filterRequired = null;
window.title = 'App';

	$(function () {

		var formRep = $('#formRep');
		var btnViewForm = $('#btnViewForm');
		var fieldsForm = $('#fieldsForm');

		var dataJson = null;

		var tabsReport = $('#tabsReport');
		var tbQuery = $('#tbQuery');

		var divErr = $('#err');

		window.chart['chart'] = null;
		var columnChart = $('#columnChart');
		var typeChart = $('#typeChart');

		//Selects para formularios
		columnChart.change(function() {
			if($(this).val() != null)
				buildChartFromJson();
		});
		typeChart.change(function() {
			if($(this).val() != null)
				buildChartFromJson();
		});

		//Select para formularios
		$('#REPO_ID').change(function() {
			clearTable();
			fieldsForm.html('<i class="fas fa-cog fa-spin fa-fw" aria-hidden="true"></i>Cargando filtros...');
			var id_selected = $(this).val();
			if(id_selected != null && id_selected != ''){
				//título de ventana, afecta nombre de archivo exportado
				$(document).attr('title', window.title+' / Rep '+$(this).find(':selected').text());

				formRep
					.attr('action', 'reportes/getData/'+id_selected)
					.removeClass('hide');

				//Si el formulario tiene filtros obligatorios, muestra campos de filtro y no permite ocultarlos.
				btnViewForm.parent().removeClass('hide');
				if(window.filterRequired[id_selected] === true){
					btnViewForm
						.addClass('disabled')
						.find('.iconBtn')
						.addClass('fa-caret-up')
						.removeClass('fa-caret-down');
					fieldsForm.removeClass('hide');
				} else {
					btnViewForm
						.removeClass('disabled');
				}

				//Ajax para obtener campos de filtro
				$.ajax({
					type: 'GET',
					url: 'reportes/viewForm/'+id_selected,
					dataType: 'json',
				}).done(function( data, textStatus, jqXHR ) {
					fieldsForm.html(data);
					initComponents();
					select2Init();
					checkInputWithData();
				})
				.fail(function( jqXHR, textStatus, errorThrown ) {
					var msgErr = 'Error: '+jqXHR.responseText;
					divErr.html(msgErr).removeClass('hide');
				})
				.always(function( data, textStatus, jqXHR ) {
				});

			} else {
				formRep.addClass('hide'); //form
				btnViewForm.parent().addClass('hide');
				$(document).attr('title', 'App / Reportes');
			}
		});

		//Oculta/muestra el formulario para filtrar los resultados.
		$('#btnViewForm').click(function() {
			var btn = $(this);
			if(!btn.hasClass('disabled')){
				btn.find('.iconBtn')
					.toggleClass('fa-caret-up')
					.toggleClass('fa-caret-down');

				fieldsForm.toggleClass('hide');
				initComponents();
			}
		});

		//Reset de formulario
		$('#formRep').on('reset', function() {
			clearTable();
		});

		//Realiza la solicitud del formulario via ajax y construye el datatable.
		formRep.submit(function(e) {
			e.preventDefault();
			clearTable();
			var url = formRep.attr('action');

			$.ajax({
				type: 'POST',
				url: url,
				data: formRep.serialize(),
				dataType: 'json',
			}).done(function( data, textStatus, jqXHR ) {
				if ( data.data.length > 0 ){
					dataJson = data;
					buildDataTable();
					$('a[href="#tabTable"]').tab('show');
				} else {
					divErr.html('No se encontraron registros.').removeClass('hide');
				}
			})
			.fail(function( jqXHR, textStatus, errorThrown ) {
				//var header = jqXHR.getAllResponseHeaders();
				var contentType = jqXHR.getResponseHeader('content-type');
				var contentFileName = jqXHR.getResponseHeader('content-filename');
				if(contentType.includes('text/plain')){
					downloadFile(jqXHR.responseText, contentFileName)
				} else {
					if (jqXHR.statusText === 'Forbidden')
						msgErr = 'Error en la conexión con el servidor. Presione F5.';
					else if (jqXHR.statusText === 'Unauthorized')
						msgErr = 'Sesión ha caducado. Presione F5.';
					else
						msgErr = 'Error: '+jqXHR.responseText;
					divErr.html(msgErr).removeClass('hide');
				}
			})
			.always(function( data, textStatus, jqXHR ) {
				formRep.find("button[type=submit]").attr('disabled', false);
				$('body').css('cursor', 'auto');
				if(window.filterRequired[$('#REPO_ID').val()] != true){
					fieldsForm.addClass('hide');
				}

				//Init all components
				initComponents();

				//hide modal
				$('#msgModalLoading').modal('hide');
			});

		});



		//Descarga la data del ajax como archivo
		function downloadFile(data, fileName){
			var blob = new Blob([data]);
			var a = document.createElement('a');
			var url = window.URL.createObjectURL(blob);
			a.href = url;
			a.download = fileName;
			a.click();
			window.URL.revokeObjectURL(url);
		}

		//Construye la tabla con el Json recibido
		function buildDataTable(){
			clearTable();

			var columns = [];
			for(var i in dataJson.keys){
				columns.push({title: dataJson.keys[i]});
			}

			columnChart.find('option').remove();
			$.each(columns, function(i, col) {   
				columnChart
					.append($("<option/>", {
						value: i,
						text: col.title
					}));

				if(dataJson.columnChart == col.title)
					columnChart.val(i);
			});

			tabsReport.removeClass('hide');

			window.tbIndex = $('#tbQuery')
								.addClass('responsive').attr('width','100%')
								.DataTable({
									scrollY: '50vh',
									data: dataJson.data,
									columns: columns
								});
		}

		function buildChartFromJson() {
			$('.ctrlChart').removeClass('hidden');

			if(window.chart['chart'] != null)
				window.chart['chart'].destroy();


			var arr = jQuery.map( dataJson.data, function( n, i ) {
			  return n[columnChart.val()];
			});

			var labelsChart = $.grep(arr,function(v,k){
								return $.inArray(v,arr) === k;
							});
			var dataChart = [];

			$(labelsChart).each(function (index, value) {
				var nbOcc = 0;
				for (var i = 0; i < arr.length; i++) {
				  if (arr[i] == value) {
					nbOcc++;
				  }
				}
				dataChart.push({column: value, count: nbOcc});
			});

			optPanel = {
				panelTitle: '',
				title: 		'',
				idCanvas: 	'chart',
				nameX:      'column',
				nameY:      'count',
				type: 		typeChart.val()
			};

			buildChart(dataChart, null, null, optPanel);
		}

		//Destruye la tabla y limpia el log de errores.
		function initComponents(){
			$('[data-tooltip="tooltip"]').tooltip('hide');
			window.initDateTimePicker();
		}

		//Destruye la tabla y limpia el log de errores.
		function clearTable(){

			if ( $.fn.dataTable.isDataTable( '#tbQuery' ) ) {
				tbQuery = $('#tbQuery').DataTable().destroy();
			}
			$('#tbQuery').empty();

			tabsReport.addClass('hide');

			$('.ctrlChart').addClass('hidden');
			if(window.chart['chart'] != null)
				window.chart['chart'].destroy();

			divErr.html('').addClass('hide');
		}

		//Reajusta el ancho de las columnas al activar #tabTable
		//(Al redimensionar la ventana, thead no se redimensiona).
		$('a[href="#tabTable"]').on( 'shown.bs.tab', function (e) {
			$('.ctrlChart').addClass('hidden');
			tbQuery.columns.adjust().draw();
		});
		//Cambia el alto del canvas al activar #tabGraf
		//(al ocultar el tab, el canvas queda con height=0).
		$('a[href="#tabGraf"]').on( 'shown.bs.tab', function (e) {
			buildChartFromJson();
			$('#chart').css('height', '500px');
		});

	});