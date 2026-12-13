<script type="text/javascript">
	$(document).ready(function() {
		var nameConfigTable = 'DataTables_tabla_' + window.location.pathname;
		var tfoot = $('#tabla thead tr').clone();
		var state = JSON.parse(localStorage.getItem(nameConfigTable));

// Si el estado guardado corresponde a una versión anterior
// de la tabla con diferente cantidad de columnas, se descarta
// para evitar errores al restaurar los filtros.
if (state && (!Array.isArray(state.columns) || state.columns.length !== tfoot.find('th').length)) {
	state = null;
}

		tfoot.find('th').removeClass(function(index, className) {
				return (className.match(/\bcol-\S+/g) || []).join(' ');
			})
			.html(function(index, oldhtml) {
	            if (!oldhtml) {
	                return;
	            }

				var notFilter = $(this).hasClass('notFilter');
				var selectAll = $(this).hasClass('selectAll');
				if (selectAll) {
					return oldhtml;
				} else {
					var strSearch = '';
					if(state !== null){
						if(!notFilter && state.columns[index].search.search !== ''){
							strSearch = state.columns[index].search.search;
						} else {
							state.columns[index].search.search = '';
							localStorage.setItem(nameConfigTable, JSON.stringify(state));
						}
					}

					var input = '<input type="search" class="form-control input-sm" style="width:98%" name="filter' +
									oldhtml + '" title="' + oldhtml + '" placeholder="' + oldhtml + '" value="' + strSearch + '" ' +
									(notFilter ? 'disabled' : '') + ' />';
									
					if(strSearch.length){
						$(this).addClass('has-warning');
					}

					return input;
				}
			})
			.css('padding', '8px 0px');

		$('#tabla').append( $('<tfoot/>').append(tfoot) );
		tfoot.find('input').trigger('change');
	});
</script>
