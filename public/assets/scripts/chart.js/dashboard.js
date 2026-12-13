moment.locale('es');
window.panels = [];
window.chart = [];
window.urlGetDataPills = 'dashboard/getDataPills';
window.filters = '';
window.chartsLoaded = 0;
window.loadFinish = false;
window.chartData = [];
window.hiddenPanels = localStorage['hiddenPanels'] ? JSON.parse(localStorage.hiddenPanels) : [];
window.navActive = localStorage['navActive'] ? localStorage.navActive : '#dash0';


$('#nav-dashboard li').removeClass('active')
	.find('a[href="'+window.navActive+'"]')
	.parent().addClass('active');
$('#tab-dashboard div.tab-pane').removeClass('in active');
$(window.navActive).addClass('in active');


// Construye una cadena de variables para filtrar los resultados de los componentes.
function updateFiltersAndLoadPanels() {
	let params = [];

	$('#filters').find('input, select').each(function() {
		let name = $(this).attr('name');
		let value = $(this).val();

		if (value) {
			params.push(name + '=' + encodeURIComponent(value));
		}
	});

	window.filters = params.join('&');

	if(!window.loadFinish){
		panelLength = $('.panel-chart').length;
		window.loadFinish = panelLength>0 && window.chartsLoaded==panelLength
	}

	getDataPills();
	loadCharts();
}


$(function () {


	$('#filters .dttmpicker, #filters :input:not(.dttmpicker :input)').each(function() {
		const $input = $(this);
		const id = $input.attr('id');
		const value = localStorage.getItem('filter_'+id);

		if($input.hasClass('selectpickerAjax')){
			try {
				const dataJson = JSON.parse(value);

				dataJson.forEach(function(data) {
		            const option = new Option(data.text, data.id, true, true);
		            $input.append(option);
		        });

		        $input.val(dataJson.map(opt => opt.id)).trigger('change');
	        } catch(e) {
	            console.error("Error al procesar select:", e);
	        }
		} else if($input.hasClass('dttmpicker')){
			$input.data('DateTimePicker').date(value)
		} else {
			$input.val(value);
		}
	});
 

	if(window.panels.length){
		addPanels();
		updateFiltersAndLoadPanels();
		resizablePanels();
	}
	
	//Actualiza la cadena de filtro en window.filters
	$('#dttmpicker_fechaIni, #dttmpicker_fechaFin, #filters :input')
	.on('dp.change select2:select select2:unselect', function(e) {
		const $input = $(this);
		const id = $input.attr('id');

		const value = $input.hasClass('selectpickerAjax')  
			? JSON.stringify($input.select2('data')) 
			: $input.hasClass('dttmpicker') 
				? $input.find('input').val() 
				: $input.val();

		localStorage.setItem('filter_'+id, value);
		updateFiltersAndLoadPanels();
	});

	//Habilita botón btn-recoveryPanels para restaurar páneles ocultos
	if(window.hiddenPanels.length > 0){
		buildBtnRecoveryPanels();
	}



	//Guarda opción de refresco seleccionada
	$('.btn-panel.btn-refresh>ul>li>').on('click', function(e){
		let panel = $(this).parents('.panel-chart');
		let idCanvas = panel.find('.canvas-chart').attr('id');

		let time = $(this).text().trim();
		let btn = $(this).parents('.btn-panel.btn-refresh').find('.timeRefresh').text(time.replace(/ /g,''));

		//Guardar tipo en cache
		setParam(idCanvas, 'time', time.replace(/[^0-9]/g,''));
		//setRefresh(panel, cnfgChart);
	});

	//Elimina un panel para que no sea cargado
	$('.btn-panel.btn-close').on('click', function(e){
		let panel = $(this).closest('.panel-chart, .panel-pill');

		let idPanel = panel.find('.canvas-chart, span.value').attr('id');
		let namePanel = panel.find('.panel-title').text().trim();
		
		if(window.hiddenPanels.indexOf(idPanel+','+namePanel) === -1){
			window.hiddenPanels.push(idPanel+','+namePanel);
			localStorage.setItem('hiddenPanels', JSON.stringify(window.hiddenPanels));
		}
		buildBtnRecoveryPanels();
		panel.parent().hide('slow', function(){ $(this).remove(); });
	});

	//Contruye listado de páneles eliminados para ser recuperados en el botón btn-recoveryPanels
	function buildBtnRecoveryPanels() {
		let listHiddenPanels = $('#listHiddenPanels');
		listHiddenPanels.children('li.chart').remove();
		$.each(window.hiddenPanels, function( i , val) {
			let panel = val.split(',');
			listHiddenPanels.append('<li class="chart"><a href="#"><span class="hidden">'+panel[0]+',</span>'+panel[1]+'</a></li>');
		});


		//Evento parar recuperar un panel eliminado
		$('#listHiddenPanels>li').off('click').on('click', function(e){
			let panel = $(this).text();
			if(panel=='Todos'){
				localStorage.removeItem('hiddenPanels');
				//localStorage.clear();
			} else {
				window.hiddenPanels.splice($.inArray(panel, window.hiddenPanels), 1);
				localStorage.setItem('hiddenPanels', JSON.stringify(window.hiddenPanels));
			}
			location.reload();
		});

		$('.btn-recoveryPanels').removeClass('hidden');
	}
	
	if (typeof window.initDateTimePicker === 'function') { 
		window.initDateTimePicker();
	}
});

//Guardar en cache la pestaña activa
$('#nav-dashboard a').click(function (e) {
	localStorage.setItem('navActive', $(this).attr('href'));
	window.navActive = localStorage['navActive'];
});


//
function getParametersPanel($panel) {
	filter = $panel.find('.panel-control .form-group.filter input').val() ?? '';
	return {
		panelTitle: $panel.find('.panel-heading>span').text(),
		route: 		$panel.data('url'),
		title: 		$panel.data('title')+($panel.data('stack') ? ' '+filter : ''),
		stack: 		$panel.data('stack'),
		nameX: 		$panel.data('columnX'),
		nameY: 		$panel.data('columnY'),
		idCanvas: 	$panel.find('.canvas-chart').attr('id'),
		type: 		$panel.data('typeDefault')
	};
}

	

//Agregar paneles en su respectivo tab
function addPanels() {
	let pageIdentifier = window.location.pathname.split('/').pop();
	$.each(window.panels, function (id, panel)  {
		let panelsOrder = JSON.parse(localStorage['dash'+pageIdentifier+panel.tab] || '{}');
		let cnfgChart = getParams('chart'+panel.id);
		window.panels[id].order = $.inArray( 'panel_'+panel.id, panelsOrder );

		//Recuperar el tamaño del panel guardado en cache
		if(col = cnfgChart['col']){
			window.panels[id].column = 'col-xs-'+col;
		}
		//Recuperar el tipo de gráfico guardado en cache
		if(type = cnfgChart['type']){
			window.panels[id].chart.type = type;
		}
		//Recuperar el orden guardado en cache
		window.panels[id].order = $.inArray( 'panel_'+panel.id, panelsOrder );
	});

	//Ordenar paneles
	if ( $.isFunction($.fn.sort) ) {
		window.panels.sort((a,b) => a.order - b.order);
	}

	$.each(window.panels, function (i, panelData)  {
		let container = $('#dash'+panelData.tab+' > .container-dragable');

		layoutPanel = $('#layoutPanel-'+panelData.type).clone();

		panel = layoutPanel.find('.panel');
		panel.data('title', panelData.title);
		layoutPanel.prop('id','panel_'+panelData.id);
		switch(panelData.type){
			case 'pill-sm':
			case 'pill-lg':
				layoutPanel.addClass('panel-'+(panelData.color || 'blue'));
				layoutPanel.find('.panel-title').text(panelData.title);
				layoutPanel.find('.panel-pill-icon .fas').addClass('fa-'+(panelData.icon || 'chart-line'));
				layoutPanel.find('.value').data('data', panelData.func).prop('id', panelData.func);
				break;
			case 'chart':
				panel.data('url', panelData.chart.url)
					.data('stack', panelData.chart.stack)
					.data('columnX', panelData.chart.columnX)
					.data('columnY', panelData.chart.columnY)
					.data('typeDefault', panelData.chart.type)
					.addClass('panel-chart');
				layoutPanel.addClass(panelData.column || 'col-xs-12 col-sm-6 col-md-4');
				layoutPanel.find('canvas').prop('id', 'chart'+panelData.id);
				layoutPanel.find('.typeChart').val(panelData.chart.type);
				if(panelData.filter!='date'){
					layoutPanel.find('.panel-control .form-group.filter').remove();
				} else {
					layoutPanel.find('.panel-control .form-group.filter input')
						.val(moment(new Date).format('YYYY-MM'));
				}
				break;
		}

		layoutPanel.find('.panel-title').text(panelData.title);

		container.append(layoutPanel);
	});

	if ( $.isFunction($.fn.sortable) ) {
		let panelList = $('.container-dragable');
		panelList.sortable({
			handle: '.panel-heading',
			stop: function (event, ui) {
				let $tabPanel = $(this).parent().attr('id');
				let panelsOrder = $(this).sortable('toArray');
				localStorage[$tabPanel] = JSON.stringify(panelsOrder);
			}
		});
	}
}


function resizablePanels() {
	let columns = 12, columnWidth = null;

	let updateClass = function(el, col) {
		//Límites para tamaño del panel
		if(col>columns){ col = columns; }
		else if(col<2){ col = 2; }

		el.css('width', '');
		el.removeClass(function(index, className) {
			return (className.match(/(^|\s)col-\S+/g) || []).join(' ');
		}).addClass('col-panel col-xs-' + col);

		//Guardar tamaño columna en cache
		let idChart = el.find('.canvas-chart').attr('id');
		setParam(idChart, 'col', col);
	};

	// jQuery UI Resizable
	if ( $.isFunction($.fn.resizable) ) {
		$('.resizable').resizable({
			handles: 'e',
			start: function(event, ui) {
				let target = ui.element;
				let fullWidth = $(this).parent().width();
				columnWidth = fullWidth / columns;
			},
			resize: function(event, ui) {
				let target = ui.element,
					targetColumnCount = Math.round(target.width() / columnWidth);
				updateClass(target, targetColumnCount);
			},
		});
	}
}


//
function setRefresh($panel, $cnfgChart, $optPanel=null) {
	if($optPanel==null){
		$optPanel = getParametersPanel($panel);
	}
	if($cnfgChart==null){
		$cnfgChart = JSON.parse(localStorage.getItem($optPanel['idCanvas']));
	}

	if( $cnfgChart!=null && ('setRefresh' in $cnfgChart) ) {
		clearTimeout( $cnfgChart['setRefresh'] );
	}

	if($cnfgChart!=null && $cnfgChart['time']>0){
		$cnfgChart['setRefresh'] = setTimeout(function() { newChart($panel, $optPanel); }, $cnfgChart['time']*1000);
		localStorage.setItem($optPanel['idChart'], JSON.stringify($cnfgChart));
	}
}

async function getDataPills(){
	let count = window.panels.filter(function(panel) {
		return panel.type && panel.type.startsWith('pill-');
	}).length;

	if(count){
		let hiddenPanels = localStorage['hiddenPanels'] ? JSON.parse(localStorage.hiddenPanels) : [];
		$('#tab-dashboard .panel-pill').each(function() {
			idPanel = $(this).find('.value').attr('id');
			textPanel = $(this).find('.panel-title').text().trim();
			if(hiddenPanels.indexOf(idPanel+','+textPanel) === -1){
				$(this).parent().removeClass('hidden');
			}
		});
		ajaxGetData(window.urlGetDataPills+'?'+window.filters, 'fillPills', null, 'GET', null);
	}
}
function fillPills($data, textStatus, jqXHR) {
	let hiddenPanels = localStorage['hiddenPanels'] ? JSON.parse(localStorage.hiddenPanels) : [];
	$('#tab-dashboard .panel-pill').each(function() {
		idPanel = $(this).find('.value').attr('id');
		textPanel = $(this).find('.panel-title').text().trim();
		val = $(this).find('.value');
		val.html($data[val.data('data')]);
	});
}

//Inicializa y carga los paneles de gráficos con datos.
function loadCharts(){
	//Inicializa los paneles con Chart.js
	$('.panel-chart').each(function(e){
		let panel = $(this);
		newChart( panel );
	});
}

function newChart($panel, $optPanel=null){
	if($optPanel==null){
		$optPanel = getParametersPanel($panel);
	}

	let hiddenPanels = localStorage['hiddenPanels'] ? JSON.parse(localStorage.hiddenPanels) : [];

	let time = 0;
	if(time = getParam($optPanel['idCanvas'], 'time')){
		$panel.find('.timeRefresh').text( time ? time+'min' : 'Off' );
	}

	if(hiddenPanels.indexOf($optPanel['idCanvas']+','+$optPanel['panelTitle']) === -1){
		$panel.parent().removeClass('hidden');
		//let filter = $panel.find('.panel-control .form-group.filter input').val() ?? '';
		if($optPanel['route']){
			let route = $optPanel['route']
			let separator = route.includes('?') ? '&' : '?';
			ajaxGetData(route + separator + window.filters, 'buildChart', null, 'GET', $optPanel);
			$panel.find('.typeChart').val($optPanel['type']).removeAttr('disabled');
		}
	} else {
		$panel.remove();
	}
}


function buildChart($result, textStatus, jqXHR, $optPanel){
	let $labels=[], $data=[], $colors=[];

	// Procesar los datos recibidos
	$result.forEach(function(packet) {
		$labels.push({
			stack: packet[$optPanel['stack']],
			label: packet[$optPanel['nameX']]
		});
		$data.push(parseFloat(packet[$optPanel['nameY']]));
		$colors.push(packet['COLOR']);
	});

	// Obtener los datos del gráfico según el tipo
	let chartData = getChartData($labels, $data, $colors, $optPanel['idCanvas'], $optPanel['type']);

	// Verifica si $labels está vacío antes de acceder a $labels[0].stack
	const withStack = !$labels || $labels.length === 0 ? false : $labels[0].stack === undefined;
	let $opcs = getOptionsChart($optPanel['type'], withStack);

	$opcs.plugins.title.text = $optPanel['title'];

	// Crear o actualizar el gráfico
	if(!window.loadFinish){
		let canvas = document.getElementById($optPanel['idCanvas']).getContext('2d');
		window.chart[$optPanel['idCanvas']] = new Chart(canvas, {
			plugins: [ChartDataLabels],
			type: $optPanel['type'],
			data: chartData,
			options: $opcs
		});
		window.chartsLoaded++;
	} else {
		window.chart[$optPanel['idCanvas']].data = chartData;
	}

	window.chart[$optPanel['idCanvas']].update();
}


//Retorna json con las opciones para construir el gráfico según el tipo.
function getOptionsChart($type, $withStack=false) {
	switch($type){
	case 'line':
		return {
			tension: 0.5,
			maintainAspectRatio: false,
			responsive: true,
			scales: {
				x: {
					ticks: {font: { size: 16 }}
				},
				y: {
					beginAtZero: false, //$withStack,
					grace: '5%',
					ticks: {font: { size: 16 }}
				}
			},
			plugins: {
				title: {
					display: true,
					font: { size: 20 },
					padding: {top: -3, left: 0, right: 0, bottom: 4}
				},
				legend: {
					display: !$withStack, 
					position:'bottom',
					labels: {
						font: function(context) {
							return { size: '16px', family: 'Helvetica Nueue' };
						}
					}
				},
				datalabels: {
					display: $withStack,
					color: '#333',
					anchor: 'start',
					align: 'start',
					formatter: function(value, context) { return value; },
					font: function(context) {
						return { size: '16px', family: 'Helvetica Nueue' };
					}
				}
			}
		};

	case 'bar':
		return {
			elements: {bar: {borderWidth: 2, borderSkipped: 'bottom'}},
			scales: {
				x: {
					skipNull: true,
					ticks: { font: { size: 16 } }
				},
				y: {
					beginAtZero: true,
					ticks: { font: { size: 16 } }
				}
			},
			maintainAspectRatio: false,
			responsive: true,
			plugins: {
				title: {
					display: true,
					font: { size: 20 },
					padding: {top: -3, left: 0, right: 0, bottom: 4}
				},
				legend: {position:'bottom'},
				datalabels: {
					color: function(context) {
						let barColor = context.dataset.borderColor ?? context.dataset.backgroundColor;
						let textColor = getTextColorForBackground(barColor);
						return textColor;
					},
					anchor: 'end',
					align: 'start',
					offset: '-4',
					formatter: function(value, context) {
						return value
					},
					font: function(context) {
						return {
							size: 20,
							family: 'Helvetica Nueue',
							weight: 'bold'
						}
					}
				}
			}
		};
	
	case 'pie':
		return {
			maintainAspectRatio: false,
			responsive: true,
			plugins: {
				title: {
					display: true,
					font: { size: 20 },
					padding: {top: 0, left: 0, right: 0, bottom: 5}
				},
				legend: {
					position: 'bottom',
					onClick: null,
					labels: {fontSize: 16}
				},
				datalabels: {
					color: function(context) {
						let barColor = context.dataset.backgroundColor[context.dataIndex];
						let textColor = getTextColorForBackground(barColor);
						return textColor;
					},
					anchor: 'end',
					align: 'start',
					// offset: -5,
					formatter: function(value, context) {
						let sum = context.dataset.data.reduce((a, b) => a + b, 0);
						let percentage = (value * 100 / sum).toFixed(1);
						return percentage + '%';
					},
					font: function(context) {
						return {
							size: 20,
							family: 'Helvetica Nueue',
							weight: 'bold'
						}
					}
				}
			}
		};
	}
}// Fin function getOptionsChart


//Retorna json con las opcines para construir el gráfico según el tipo.
function getChartData($labels, $data, $colors, $idCanvas, $type){
	let $datasets = [];
	window.chartData[$idCanvas] = [];


	//Json para barras
	let stacks = [...new Set($labels.map(item => item.stack).filter(Boolean))];

	if (!stacks.length) stacks = [''];

	$labels.forEach(function ($label, $index) {
		if($colors[$index]==null){
			$colors[$index] = getColor($index);
		}

		if($label['stack']==undefined){
			data = [$data[$index]];
		} else {
			let keyStack = $.inArray($label['stack'], stacks);
			let data = Array.from({ length: stacks.length }, () => null);
			data[keyStack] = $data[$index];
		}

		let bgcolor = $colors.length != 0 ? $colors[$index] : getColor($index);
		let odd = $index % 2;
		$datasets.push( {
			label: $label['label'],
			borderColor: bgcolor,
			backgroundColor: odd ? window.pattern.draw('dot', bgcolor) : bgcolor,
			stack: $label['stack'],
			data: data
		});
	});
	window.chartData[$idCanvas]['bar'] = {
		labels: stacks,
		datasets: $datasets
	};


	//Json para lineas
	if(stacks[0]==='' && stacks.length===0){
		window.chartData[$idCanvas]['line'] = {
			labels: jQuery.map( $labels, function( $l ) {return $l['label'];}),
			datasets: [{
				label: 'Registros',
				fill: false,
				borderColor:     $colors,
				backgroundColor: $colors,
				data: $data,
			}]
		};
	} else {
		let $datasets = [];
		// Agrupar los datos por "stack" (que podría ser 'TISE_TURNO' o cualquier otra categoría)
		let groupedData = {};
		let count=0;
		$labels.forEach(function ($label, $index) {
			const stack = $label.stack;  // Agrupar por el campo stack
			if (!groupedData[stack]) {
				groupedData[stack] = { 
					label: stack,
					data: [],
					borderColor: $colors[$index],
					backgroundColor: $colors[$index],
					borderDash: getBorderDash(count++),
					fill: false
				};
			}
			// Agregar el valor de y
			groupedData[stack].data.push($data[$index]);
		});
		// Convertir los grupos de datos en datasets de Chart.js
		Object.keys(groupedData).forEach(function(stack) {
			$datasets.push(groupedData[stack]);
		});
		// Obtener las etiquetas únicas (fechas) para el eje X
		let uniqueLabels = [...new Set($labels.map($l => $l['label']))];
		// Devolver la estructura de datos para Chart.js
		window.chartData[$idCanvas]['line'] = {
			labels: uniqueLabels,  // Valores únicos en el eje X
			datasets: $datasets    // Cada stack como una serie de datos
		};
	}
	
	//Json para torta
	if($colors.length === 0){
		$labels.forEach(function ($label, $index) {
			if($colors[$index]==null){
				$colors[$index] = getColor($index);
			}
		});
	}
	window.chartData[$idCanvas]['pie'] = {
		labels: jQuery.map( $labels, function( $l ) {return $l['label'];}),
		datasets: [{
			backgroundColor: $colors,
			data: $data,
		}]
	};

	return window.chartData[$idCanvas][$type];
}// Fin function getChartData


//Cambia el tipo de gráfico
$(document).on('change', '.typeChart', function(){
	let idCanvas = $(this).closest('.panel-chart').find('.canvas-chart').attr('id');

	let type = $(this).find(':selected').val();
	let chart = window.chart[idCanvas];
	let chartData = window.chartData[idCanvas][type];
	let opcs = getOptionsChart(type);
	opcs.plugins.title.text = chart.config.options.plugins.title.text;
	
	window.chart[idCanvas].destroy();
	let canvas = document.getElementById(idCanvas).getContext('2d');
	window.chart[idCanvas] = new Chart(canvas, {
		plugins: [ChartDataLabels],
		type: type,
		data: chartData,
		options: opcs
	});// Fin window.chart
	window.chart[idCanvas].update();

	//Guardar tipo en cache
	setParam(idCanvas, 'type', type);
});

//Evento al cambiar el filtro del gráfico
$(document).on('dp.change', '.filter .dttmpicker', function(e){
	if(e.oldDate){
		let idCanvas = $(this).closest('.panel-chart').find('.canvas-chart').attr('id');
		let panel = $(this).closest('.panel-chart');
		let filter = panel.find('.panel-control .form-group.filter input').val();
		let route = panel.data('url');
		objs = {chart: window.chart[idCanvas], panel: panel};
		ajaxGetData(route+'?filter='+filter, 'updateChart', null, 'GET', objs);
	}
});

//Actualizar los datos del gráfico
function updateChart($result, textStatus, jqXHR, $objs){
	let chart = $objs['chart'],
		panel = $objs['panel'],
		optPanel = getParametersPanel(panel),
		labels=[], data=[], colors=[];

	$result.forEach(function(packet) {
		labels.push({ stack: packet[optPanel['stack']], label: packet[optPanel['nameX']] });
		data.push(parseInt(packet[optPanel['nameY']]));
		colors.push(packet['COLOR']);
	});

	chart.options.title.text = optPanel['title'];
	chart.data = getChartData(labels, data, colors, optPanel['idCanvas'], optPanel['type']);
	chart.update();
}


//Guardar configuración en cache
function setParam($idChart, $param, $value){
	let cnfgChart = getParams($idChart);
	cnfgChart[$param] = $value;
	localStorage.setItem($idChart, JSON.stringify(cnfgChart));
}

//Guardar configuración en cache
function getParam($idChart, $param){
	let cnfgChart = getParams($idChart);
	return cnfgChart[$param];
}

//Recuperar configuraciones en cache
function getParams($idChart){
	return JSON.parse(localStorage.getItem($idChart) || '{}');
}


//Definir tipo de linea para gráficos tipo line
function getBorderDash($i=0){
	$i = $i % 5;
	let borderDash = [
		[],     //sólida
		[5, 5], //punteada
		[20, 2],//con guiones largos
		[1, 2], //con puntos pequeños
		[20, 3, 3, 3, 3, 3, 3, 3], //con tres puntos
	];
	return borderDash[$i];
}


//Muestra mensaje cuando no hay datos para construir el gráfico.
Chart.register({
	id: 'dashboard',
	afterDraw: function(chart) {
		if (chart.data.datasets.length === 0 || chart.data.datasets[0].data.length === 0) {
			let ctx = chart.ctx || chart.chart.ctx;
			if (ctx) {
				let width = chart.width || chart.chart.width;
				let height = chart.height || chart.chart.height;
				let titulo = $(ctx.canvas).parent().siblings().find('span.panel-title').text();

				chart.clear();
				ctx.save();
				ctx.fillStyle = '#666666'
				ctx.textAlign = 'center';
				ctx.textBaseline = 'middle';

				ctx.font = 'bold 20px "Helvetica Neue", sans-serif';
				ctx.fillText(titulo, width / 2, 10);

				ctx.font = '16px "Helvetica Neue", sans-serif';
				ctx.fillText('No hay datos para mostrar', width / 2, height / 2);

				ctx.restore();
			}
		}
	}
});
