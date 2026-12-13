{{-- Control Fluvial · recursos de las pantallas de oficina. El mapa se crea apenas llega su contenedor
     (ver _mapa.blade.php): Leaflet y mapa.js van en <head> con preload y caché inmutable. --}}
@php($cfUrl = fn ($a) => \App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador::url($a))
@push('head')
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<link rel="preload" href="{{ $cfUrl('leaflet.js') }}" as="script">
	<link rel="stylesheet" href="{{ $cfUrl('leaflet.css') }}">
	<link rel="stylesheet" href="{{ $cfUrl('mapa.css') }}">
	<link rel="stylesheet" href="{{ $cfUrl('oficina.css') }}">
@endpush
@push('scripts')
	<script src="{{ $cfUrl('oficina.js') }}"></script>
	@foreach ($cfScripts ?? [] as $s)
		<script src="{{ $cfUrl($s) }}"></script>
	@endforeach
@endpush
