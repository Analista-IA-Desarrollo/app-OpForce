<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="text" column="12 col-md-4"
		name="SELE_NAME" label="Código"
		textHelp="Corresponde al name y id del select. NO DEBE CONTENER ESPACIOS NI CARACTERES ESPECIALES."
		required readonly
	/>

	<x-forms.input type="text" column="12 col-md-8"
		name="SELE_LABEL" label="Label"
		textHelp="Texto desplegado en label"
		required
	/>

	<x-forms.input type="textarea" column="12"
		name="SELE_TEXTHELP" label="Texto de ayuda"
		textHelp="El texto que se mostrará en el select de la misma forma que se está mostrando este texto."
	/>

	<div class="col-xs-12 pull-right">
		<button type="button" 
				class="btn btn-xs btn-primary btn-add" 
				id="btn-add">
			<i class="fas fa-plus fa-fw" aria-hidden="true"></i> Nueva Opción
		</button>
	</div>

	<div id="opciones" class="col-xs-12 col-xs-offset-0 col-md-10 col-md-offset-1">
	@forelse($selector->opciones as $opc)
		<fieldset>
			<legend>Opción {{$loop->index + 1}}:</legend>
				<x-forms.input type="text" column="12 col-md-3" 
					name="{{$opc->SEOP_ID}}[SEOP_VALUE]" label="Código (Value)"
					:value="$opc->SEOP_VALUE" required readonly
				/>
				<x-forms.input type="text" column="12 col-md-8"
					name="{{$opc->SEOP_ID}}[SEOP_TEXT]" label="Texto (Text)"
					:value="$opc->SEOP_TEXT" required
				/>
				<x-forms.input type="checkbox" column="12 col-md-1"
					name="{{$opc->SEOP_ID}}[SEOP_ENABLED]" label="Habilitado"
					:value="$opc->SEOP_ENABLED"
				/>
		</fieldset>
	@empty
		<fieldset>
			<legend>Opción 1:</legend>
				<x-forms.input type="text" column="12 col-md-3" 
					name="new_1[SEOP_VALUE]" label="Código (Value)"
					required readonly
				/>
				<x-forms.input type="text" column="12 col-md-8"
					name="new_1[SEOP_TEXT]" label="Texto (Text)"
					required
				/>
				<x-forms.input type="checkbox" column="12 col-md-1"
					name="new_1[SEOP_ENABLED]" label="Habilitado"
				/>
		</fieldset>
	@endforelse
	</div>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>


@push('scripts')
<script type="text/javascript">
	$(function() {
		$('#btn-add').click(function() {

			$groupOpt = $('#opciones');
			$fieldset = $groupOpt.find('fieldset');
			numOpt = $fieldset.length+1;
			$newOpt = $fieldset.first().clone();
			$newOpt.find('legend').text(`Opción ${numOpt}:`);
			$newOpt.find(':input').each(function() {
				$input = $(this);

				let oldId = $input.attr('id') ?? $input.attr('name');   // Obtener el ID actual
				let newId = oldId.replace(/^(\d+|\bnew_\d+)\[/, `new_${numOpt}[`);
				$input.attr('name', newId);
				if($input.attr('type') !== 'hidden'){
					$input.attr('id', newId);
					$input.removeAttr('readonly')
						.val(null).trigger('change');
				}

				if($input.attr('type') === 'checkbox'){
					$input.attr('value','1');
					$input.prop('checked', true);
				}
			});

			$groupOpt.append($newOpt);
		});
	});
</script>
@endpush
