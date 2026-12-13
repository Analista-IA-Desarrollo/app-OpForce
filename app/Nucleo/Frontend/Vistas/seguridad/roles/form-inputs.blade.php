<div class='col-row col-xs-12 col-xs-offset-0 col-md-10 col-md-offset-1'>
	<x-forms.input type="text" column="12 col-md-4 col-lg-2"
		name="name" label="Nombre clave"
		maxlength="15" required :readonly="current_route_action()==='edit'"
	/>

	<x-forms.input type="text" column="12 col-md-8 col-lg-10"
		name="display_name" label="Nombre para mostrar"
		maxlength="50" required
	/>

	<x-forms.input type="select" column="12 col-md-6"
		name="PLNT_ID" label="Planta (restringe el rol a esta planta)"
		:data="$arrPlantas"
	/>

	<x-forms.input type="select"
		name="users" label="Usuarios"
		:data="$arrUsers" multiple="true"
		data-close-on-select="false"
	/>

	@include('nucleo::seguridad.roles._permisos')

	<x-forms.input type="textarea"
		name="description" label="Descripción"
		size="20x5" maxlength=600 required
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'auth/roles'])
</div>
