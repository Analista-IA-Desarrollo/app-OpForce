//Filtro con input
window.tbIndex.columns(':not(.notFilter)').every( function () {
	var column = this;
	var delayTimer;

	$( 'input', this.footer() ).on( 'keyup change', function () {
		clearTimeout(delayTimer);
		var input = this;

		delayTimer = setTimeout(function() {
			if ( column.search() !== input.value ) {
				column.search( input.value ).draw();
			}
			$(column.footer()).find('input').val(column.search());
		}, 500); //Delay en milisegundos
	});
});

//Marca los input de búsqueda que tienen datos
var inputSearch = $('#tabla_wrapper').find('input[type="search"]');
inputSearch.change(function() {
	$(this).parent().toggleClass('has-warning', $(this).val()!='');
});
