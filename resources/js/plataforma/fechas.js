/* Campos de fecha (bootstrap-datetimepicker): idioma, íconos y cómo se lee cada campo .dttmpicker.
   Se incrusta desde nucleo.ui.lib.datetimepicker (resources/ está montado: los cambios se ven al recargar). */
$(function () {
	$.fn.datetimepicker.defaults.locale = 'es';
	$.fn.datetimepicker.defaults.icons  = {
		date:    'fas fa-calendar',
		time:    'fas fa-clock',
		up:      'fas fa-arrow-up',
		down:    'fas fa-arrow-down',
		previous:'fa fa-chevron-left',
		next:    'fas fa-chevron-right',
		today:   'glyphicon glyphicon-screenshot',
		clear:   'fas fa-trash',
		close:   'fas fa-times'
	};
	$.fn.datetimepicker.defaults.tooltips= {
		selectMonth: 'Seleccione Mes',
		prevMonth:   'Mes Anterior',
		nextMonth:   'Mes Siguiente',
		selectYear:  'Seleccione Año',
		prevYear:    'Año Anterior',
		nextYear:    'Año Siguiente',
		selectDecade:'Seleccione Década',
		prevDecade:  'Década Anterior',
		nextDecade:  'Década Siguiente',
		prevCentury: 'Siglo Anterior',
		nextCentury: 'Siglo Siguiente'
	}
	$.fn.datetimepicker.defaults.format= 'YYYY-MM-DD';
	$.fn.datetimepicker.defaults.allowInputToggle= true;
	// El calendario sale debajo del campo (si no cabe, arriba) y nunca tapa el encabezado de la página.
	$.fn.datetimepicker.defaults.widgetPositioning = { horizontal: 'left', vertical: 'auto' };
	
	window.initDateTimePicker = function () {
		$('.dttmpicker').each(function () {
			var sel = $(this);
			var type = sel.data('type');
			var formatos = { date: 'YYYY-MM-DD', time: 'HH:mm:ss', datetime: 'YYYY-MM-DD HH:mm', month: 'YYYY-MM' };
			var format = sel.data('format') || formatos[type];
			// Acepta los atributos de las dos formas de campo (data-step / data-stepping, data-minDate / data-min-date…)
			var attr = function () { for (var i = 0; i < arguments.length; i++) { var v = sel.attr(arguments[i]); if (v != null && v !== '') return v; } return undefined; };
			var vista = attr('data-view-mode') || (type === 'month' ? 'months' : 'days');

			sel.datetimepicker({
				date: moment(sel.children('input').val(), format),
				format: format,
				stepping: attr('data-stepping', 'data-step') || 5,
				minDate: attr('data-min-date', 'data-minDate'),
				maxDate: attr('data-max-date', 'data-maxDate'),
				sideBySide: type === 'datetime',
				viewMode: vista
			});
		});
	};
	window.initDateTimePicker();
});
