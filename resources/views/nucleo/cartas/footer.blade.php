<footer class="footer">
	@if(file_exists(public_path('assets/images/empleadores/' . $empleador->EMPL_ID . '/footer.png')))
	<div>
		<img src="{{ asset_pdf('assets/images/empleadores/' . $empleador->EMPL_ID . '/footer.png') }}" height="40" />
	</div>
	@endif
	<div>
		Dirección <b>{{ $empleador->EMPL_DIRECCION }}</b> | Teléfono <b>{{ $empleador->EMPL_TELEFONO }}</b> | Fax:
		<b>{{ $empleador->EMPL_FAX }}</b> - {{ config('areas.brand.name', 'OpForce') }}© powered by diheke
	</div>
</footer>
