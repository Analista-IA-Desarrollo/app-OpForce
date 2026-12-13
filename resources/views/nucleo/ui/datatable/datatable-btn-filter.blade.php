var link = $('<a>', {
	href: '#',
	class: 'btn btn-xs btn-default',
	title: 'Filtro avanzado',
	'data-tooltip': 'tooltip',
});

var icon = $('<i>', {
	class: 'fas fa-filter fa-fw',
	'aria-hidden': 'true',
});

link.append(icon);
$('div.btn-filter').append(link);

link.click(function(argument) {
	var footF = $('.dataTables_scrollFoot');
	var title = $('h1.page-header');
	var isVisible = !footF.is(':visible');
	
	footF.slideToggle();
	title.animate({
		marginTop: isVisible ? '2px' : '10px',
		marginBottom: isVisible ? '2px' : '20px'
	});
});