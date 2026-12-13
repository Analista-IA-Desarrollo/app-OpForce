{{-- Correo «Acta de mantenimiento preventivo de tu equipo …» (api_mantActaEnviar gs:6305, §4.6) --}}
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1f2937;line-height:1.5;max-width:620px">
	<h2 style="font-size:18px;margin:0 0 12px">Acta de mantenimiento preventivo</h2>
	<p>Hola {{ $nombre }}, el {{ $fecha }} se hizo el mantenimiento preventivo de tu equipo <b>{{ $equipo }}</b>.</p>
	<p>Adjuntamos el <b>acta de mantenimiento (FOR-TI-002)</b>. Por favor revísala, <b>fírmala</b> (a mano y escaneada, o con firma digital) y <b>respóndenos este correo con el PDF firmado</b>.</p>
	@if ($conFotos)<p>También va el documento con las <b>fotos del mantenimiento</b>.</p>@endif
	<p>Si algo no corresponde, cuéntanos en la respuesta y la corregimos. Gracias.</p>
</div>
