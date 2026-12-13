{{--
	Símbolo OpForce: cuatro arcos (Siamo, Proservis, Affine, Anfibia) que rodean a la persona en
	movimiento. Archivos originales: OpForce_logos/Simbolo (SVG, textos en curvas).
	tono: 'negativo' (por defecto; para la barra superior y los fondos azul noche), 'color' (fondos
	claros) o 'app' (ícono con fondo azul noche).
--}}
@php
	$tono = $tono ?? 'negativo';
	$c = $tono === 'color' ? ['#18509E', '#EABC00', '#BC244A', '#4E9381', '#17243D'] : ['#4A86D6', '#EABC00', '#E0457A', '#96BE3A', '#FFFFFF'];
@endphp
<svg class="eg-logo px-logo op-logo {{ $class ?? '' }}" viewBox="0 0 {{ $tono === 'app' ? 120 : 128 }} {{ $tono === 'app' ? 120 : 128 }}" width="{{ $size ?? 36 }}" height="{{ $size ?? 36 }}" role="img" aria-label="OpForce" focusable="false">
	@if ($tono === 'app')<rect width="120" height="120" rx="27" fill="#17243D"/><g transform="translate(16 16) scale(0.7333)">@else<g transform="translate(4 4)">@endif
		<g transform="rotate(-80 60 60)" fill="none" stroke-width="15" stroke-linecap="round">
			<circle cx="60" cy="60" r="44" stroke="{{ $c[0] }}" stroke-dasharray="44 232.46" stroke-dashoffset="0"/>
			<circle cx="60" cy="60" r="44" stroke="{{ $c[1] }}" stroke-dasharray="44 232.46" stroke-dashoffset="-69.11"/>
			<circle cx="60" cy="60" r="44" stroke="{{ $c[2] }}" stroke-dasharray="44 232.46" stroke-dashoffset="-138.23"/>
			<circle cx="60" cy="60" r="44" stroke="{{ $c[3] }}" stroke-dasharray="44 232.46" stroke-dashoffset="-207.34"/>
		</g>
		<path d="M42.8 40.3 L59.6 78.9 M78 40.3 L66 69.7" fill="none" stroke="{{ $c[4] }}" stroke-width="7" stroke-linecap="round"/>
		<circle cx="60.4" cy="45.3" r="5.8" fill="{{ $c[4] }}"/>
	</g>
</svg>
