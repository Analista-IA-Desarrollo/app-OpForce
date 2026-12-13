{{-- Contenedor del mapa + creación inmediata (no espera a jQuery ni al resto de la página).
     Variables: $datos (paquete de MapaDatos), $mapaId. Deja el mapa en window.CF_MAPA. --}}
@php($cfUrl = fn ($a) => \App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador::url($a))
<div id="{{ $mapaId ?? 'cf-mapa' }}" class="cfo-mapa" role="region" aria-label="Mapa del embalse"></div>
<script id="cf-datos" type="application/json">{!! json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ $cfUrl('leaflet.js') }}"></script>
<script src="{{ $cfUrl('mapa.js') }}"></script>
<script>
	(function () {
		var datos = JSON.parse(document.getElementById('cf-datos').textContent);
		window.CF_MAPA = CFMapa.crear(document.getElementById(@json($mapaId ?? 'cf-mapa')), { datos: datos });
	})();
</script>
