{{-- Página no encontrada: explica qué pasó y sugiere a dónde ir. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Página no encontrada')

@section('section')
	<div class="col-xs-12 eg-full">
		<section class="eg-404">
			<div class="eg-404__art" aria-hidden="true">
				<svg viewBox="0 0 120 90" width="160" height="120"><path d="M10 80A50 50 0 0 1 60 30V80z" fill="#E2EBF7"/><rect x="65" y="30" width="45" height="50" rx="10" fill="#7FA6DB"/><circle cx="87" cy="55" r="9" fill="#FFFFFF"/><circle cx="30" cy="16" r="9" fill="#B98900"/></svg>
			</div>
			<span class="eg-404__code">404</span>
			<h1>Este enlace ya no existe</h1>
			<p>La dirección <code>/{{ $ruta }}</code> no corresponde a ninguna opción de {{ config('areas.brand.name') }}. Puede que el enlace sea antiguo o que la opción haya cambiado de lugar.</p>
			<div class="eg-404__actions">
				<a class="btn btn-primary" href="{{ url('') }}"><i class="fas fa-house"></i> Ir al inicio</a>
				<button type="button" class="btn btn-default" data-sui-command><i class="fas fa-magnifying-glass"></i> Buscar una opción <kbd>Ctrl K</kbd></button>
				<button type="button" class="btn btn-link" onclick="history.length > 1 ? history.back() : location.assign('{{ url('') }}')"><i class="fas fa-arrow-left"></i> Volver</button>
			</div>

			@if (count($sugerencias))
				<h2>¿Buscabas alguna de estas?</h2>
				<div class="eg-404__list">
					@foreach ($sugerencias as $s)
						<a class="eg-404__item" href="{{ $s['href'] }}" style="--c: {{ $s['color'] }}; --i: {{ $loop->index }};">
							<span class="eg-404__icon"><i class="{{ $s['icon'] }}"></i></span>
							<span><b>{{ $s['label'] }}</b><small>{{ $s['area'] }}</small></span>
							<i class="fas fa-arrow-right"></i>
						</a>
					@endforeach
				</div>
			@endif
		</section>
	</div>
@endsection
