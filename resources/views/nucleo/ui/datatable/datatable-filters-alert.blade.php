//Mostrar alerta de filtro aplicado
var title = $('.page-header>.row>#titulo');
var alertFilter = title.find('small.badge-filtered');
var sSearch = $.trim(settings.oPreviousSearch.sSearch);
var aoPreSearchCols = settings.aoPreSearchCols.find(function(val) {
	return $.trim(val.sSearch)!='';
});

var iconFilter = $('div.dataTables_scrollFoot > .dataTables_scrollFootInner > .table > tfoot > tr > th:last-child');
if((sSearch!='' || aoPreSearchCols) && (alertFilter.length==0 || alertFilter=='undefined')){
	title.append(' <small class="btn badge badge-warning badge-filtered">Filtrado <i class="fas fa-times fa-fw" aria-hidden="true"></i></small>');
	iconFilter.css('color', 'black');
	if(aoPreSearchCols){
		$('.dataTables_scrollFoot').fadeIn();
	}
} else if(sSearch==='' && !aoPreSearchCols) {
	alertFilter.remove()
	iconFilter.css('color', 'gray');
}

//Quita todos los filtros
title.find('small.badge-filtered').click(function() {
	// inputSearch.each(function() {
	// 	if ($(this).val() !== '') {
	// 		$(this).val('').change();
	// 	}
	// });

	if(sSearch || aoPreSearchCols){
		inputSearch.val('').change();
	}

	window.tbIndex.search('');
	window.tbIndex.draw();
});
