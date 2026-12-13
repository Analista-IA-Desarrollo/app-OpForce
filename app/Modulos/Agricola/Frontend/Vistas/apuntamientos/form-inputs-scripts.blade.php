@push('scripts')
<script type="text/javascript">
	function toggleSelect2Multiple(select, isMultiple) {
		const $select = $(select);
		
		// Guardar la configuración actual sin la configuración múltiple
		const currentConfig = $select.data('select2').options;
		delete currentConfig.multiple;

		//Valor actual para restaurarlo al final.
		const currentValue = $select.val();

		// Destruir Select2 actual
		$select.select2('destroy');
		
		// Cambiar atributo multiple
		if (isMultiple) {
			$select.attr('multiple', 'multiple');
		} else {
			$select.removeAttr('multiple');
		}
		
		// Recrear Select2 con la configuración guardada
		$select.select2(currentConfig);
		
		// Restaurar valor si existe
		if (currentValue) {
			$select.val(currentValue).trigger('change');
		}
	}


	$(function() {
		var horasLabDiaMax = {{ $horasLabDiaMax }};
		var recursoId = {{ old('ORRE_ID') ?? 'null' }};

		if(recursoId){
			window.runSelect2AjaxORRE_ID();
		}

		$('#ORRE_ID').change(function() {
			let optSel = $(this).find(':selected');
			let grp = optSel.parent();

			let metricaLast = optSel.data('metricaLast');
			$('#APUN_METRICAANTERIOR').val(metricaLast).change();

			let tariTipo = grp.attr('label');
			let esMaquinaria = tariTipo === '{{ \App\Modulos\Agricola\Backend\Modelos\Recurso::TIPOS['MAQUINARIA'] }}';

			// Si es maquinaria, se habilitan las métricas
			$('#APUN_METRICAACTUAL').prop('disabled', !esMaquinaria).prop('required', esMaquinaria).change();

			// Si es maquinaria, se deshabilita select múltiple para Tercero y Proveedor
			toggleSelect2Multiple('#TERC_ID', !esMaquinaria);
			toggleSelect2Multiple('#PROV_ID', !esMaquinaria);
		});

		// Mantenimiento: «Máquina usada» filtrada a las máquinas del recurso elegido.
		var maquinasPorRecurso = @json($arrMaquinasPorRecurso ?? []);
		var maquinaOld = @json(old('ACFI_ID'));
		$('#ORRE_ID').change(function() {
			let recuId = $(this).find(':selected').data('recuId');
			let maquinas = (recuId && maquinasPorRecurso[recuId]) ? maquinasPorRecurso[recuId] : [];
			let $sel = $('#ACFI_ID');
			$sel.empty().append(new Option('', '', false, false));
			$.each(maquinas, function(i, m) {
				let opt = new Option(m.texto, m.id, false, String(m.id) === String(maquinaOld));
				$(opt).attr('data-lectura', m.lectura === null ? '' : m.lectura);
				$sel.append(opt);
			});
			// Sin elección previa: la única máquina o la enlazada al recurso.
			let sugerida = maquinas.length === 1 ? maquinas[0] : maquinas.find(m => m.aliado);
			if (sugerida && !maquinaOld) {
				$sel.val(String(sugerida.id));
			}
			$sel.closest('.input-select').toggleClass('hidden', maquinas.length === 0);
			$sel.prop('disabled', maquinas.length === 0).trigger('change');
		});

		$('#ACFI_ID').change(function() {
			// Horómetro anterior: el de la máquina elegida (si ya tiene lectura) o el del recurso.
			let lectura = $(this).find(':selected').data('lectura');
			$('#APUN_METRICAANTERIOR').val(lectura !== undefined && lectura !== '' ? lectura : $('#ORRE_ID').find(':selected').data('metricaLast'));
		});

		$('#APUN_ESPROVEEDOR').change(function() {
			let esProv = $(this).is(":checked");

			let selTerc = $('#TERC_ID');
			let selProv = $('#PROV_ID');
			
			// Limpiar completamente ambos selects antes de cambiar
			selTerc.val([]).trigger('change');
			selProv.val([]).trigger('change');
			
			// Configurar TERCERO
			selTerc.prop('disabled', esProv)
				   .prop('required', !esProv);
			selTerc.closest('.input-select').toggleClass('hidden', esProv);

			// Configurar PROVEEDOR
			selProv.prop('disabled', !esProv)
				   .prop('required', esProv);
			selProv.closest('.input-select').toggleClass('hidden', !esProv);

			let inpMetricaAct = $('#APUN_METRICAACTUAL');
			inpMetricaAct.prop('required', esProv).trigger('change');
		});


		$('#ORSE_ID').change(function() {
			$('#dttmpicker_APUN_FECHA').trigger('dp.change')
			const zona = $(this).find('option:selected').data('zona');
			$('#ZONA_ID').val(zona).trigger('change');
		});

		$('#ORRE_ID').change(function() {
			$('#dttmpicker_APUN_FECHA').trigger('dp.change')
		});

		function validarHorasLaborales() {
			var divInicial = $('#dttmpicker_APUN_FECHADESDE').closest('.form-group');
			var divFinal = $('#dttmpicker_APUN_FECHAHASTA').closest('.form-group');
			
			// Obtener pickers de forma segura
			var pickerInicial = $('#dttmpicker_APUN_FECHADESDE').data('DateTimePicker');
			var pickerFinal = $('#dttmpicker_APUN_FECHAHASTA').data('DateTimePicker');
			
			if (!pickerInicial || !pickerFinal) return;

			var fechaInicial = pickerInicial.date();
			var fechaFinal = pickerFinal.date();

			if (!fechaInicial || !fechaFinal) return;

			// Validar horas laborales
			const diferenciaHoras = fechaFinal.diff(fechaInicial, 'hours');
			
			if (diferenciaHoras > horasLabDiaMax) {
				divInicial.addClass('has-error');
				$(`<span class="help-block">
					<strong>Se superan las ${horasLabDiaMax} horas</strong>		
				</span>`).appendTo(divInicial);
			} else {
				// Limpiar errores
				divInicial.removeClass('has-error');
				divInicial.find('.help-block').remove();
			}

			if (!fechaInicial.isSame(fechaFinal, 'day')) {
				toastr['warning'](
					'La fecha de inicio y final se encuentran en días diferentes, asegúrate de que esto es correcto.', 
					'¡Advertencia!'
				);
			}

		}

		// Aplicar a ambos controles
		$('#dttmpicker_APUN_FECHADESDE, #dttmpicker_APUN_FECHAHASTA').on('dp.hide', validarHorasLaborales);


		$('#dttmpicker_APUN_FECHA').on('dp.change', function(e) {
			const fecha = $('#APUN_FECHA').val();
			const $tarifasTerceros = $('#TATE_ID');
			const $ordenServ = $('#ORSE_ID');
			const unidad = $('#ORRE_ID option:selected').data('unidad');
			var esProveedor = $('#APUN_ESPROVEEDOR').is(':checked');
			
			if(fecha && $ordenServ.val() && unidad==='D' && esProveedor == false){
				$tarifasTerceros.closest('.input-select').removeClass('hidden');
				$tarifasTerceros.prop('required', true);
				const $ordenServOpt = $ordenServ.find('option:selected');
				const cliente = $ordenServOpt.data('cliente');
				const contrato = $ordenServOpt.data('contrato');
				let urlTarifasTerceros = `{{ route('cnfg-organizacionales.tarifasterceros.index') }}/getTarifas/${fecha}/${cliente}/${contrato ?? ''}`;
				ajaxGetData(urlTarifasTerceros, 'loadTarifasTerceros', null, 'GET', null);
			} else {
				$tarifasTerceros.prop('disabled', true)
					.prop('required', false)
					.empty();
				$tarifasTerceros.closest('.form-group.has-error').removeClass('has-error');
				$tarifasTerceros.closest('.input-select').addClass('hidden');
			}

			var horaPorDefecto = '00:00:00';
			function updateSelectorDttime(selector){
			  var $inp = $(selector);
			  var val = $inp.val();               // p.ej. "2025-04-19 15:30:00"
			  var partes = val.split(' ');
			  var hora = partes[1] || horaPorDefecto;
			  $inp.val( fecha + ' ' + hora ).trigger('change');
			}

			updateSelectorDttime('#APUN_FECHADESDE');
			updateSelectorDttime('#APUN_FECHAHASTA');
		});

	});

	/**
	 * Función asíncrona llamada desde ajaxGetData para procesar resultado de urlTarifasTerceros
	 * 
	 * @param {Object} $data Contiene los datos para cargar en la tabla.
	 */
	function loadTarifasTerceros(data, textStatus, jqXHR) {
		const $tarifasTerceros = $('#TATE_ID');
		$tarifasTerceros.empty();
		if (Object.keys(data).length==0) {
			toastr['warning']('No se encontraron datos de Tarifas Terceros con los criterios de búsqueda.', 'No hay tarifas');
		} else {
			$.each(data, function( index, value ) {
				let opt = $(`<option value="${index}">${value}</option>`);
				$tarifasTerceros.append(opt);
			});
			$tarifasTerceros.prop('disabled', false);
			$tarifasTerceros.val([]).trigger('change');
		}
	};
</script>
@endpush

