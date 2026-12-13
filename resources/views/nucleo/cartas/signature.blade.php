@php
	$pathImages = 'assets/images/empleadores/' . $empleador->EMPL_ID . '/';
	$signature = isset($useSignatureCert) && $useSignatureCert && file_exists(public_path($pathImages . 'signaturecert.png')) ? 'signaturecert.png' : 'signaturerep.png';
@endphp

@section('signature')
	<div class="signature" style="font-family:Arial Narrow, Arial, sans-serif">
		@if (!isset($useBody) || $useBody == true)
			Cordialmente,
			<br>
			<div>
				@if (file_exists(public_path($pathImages . $signature)))
				<img src="{{ asset_pdf($pathImages . $signature) }}" height="120" />
				@endif
			</div>

			<div>
				@if ($signature == 'signaturecert.png')
					Gestión Humana<br>
					{{ ucwords(strtolower($empleador->EMPL_NOMBRECOMERCIAL)) }}
				@endif
				<br>
				<b>Pbx:</b> {{ $empleador->EMPL_TELEFONO }}
				<br>
				<br>
			</div>
		@endif

		@if (isset($certificado))
			<p align="justify" style="">
				<img src="data:image/svg+xml;base64, {!! base64_encode(QrCode::size(100)->generate($url)) !!}" style="float: right; padding: 0px 10px;" />
				<span><b>Nota:</b> Este documento fue generado de forma automática por nuestro sistema de información. Para verificar
					esta información, ingrese a la página web: <b>{{ $url }}</b>.</span>
			</p>
		@endif
	</div>
@endsection
