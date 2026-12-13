<header class="header">
	<div>
		<img src="{{ asset_pdf('assets/images/empleadores/' . $empleador->EMPL_ID . '/logo.png') }}" height="120" />

		<span class="encabezadoEmpl">
			{!! $empleador->EMPL_CARTA_ENCABEZADO_HTML !!}
		</span>
		<hr>
	</div>
</header>
