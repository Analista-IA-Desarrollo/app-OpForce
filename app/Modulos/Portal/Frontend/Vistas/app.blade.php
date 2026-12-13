{{-- Aplicación del cliente dentro de EcoGestion. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$def['label'])

@section('section')
	<div class="col-xs-12 eg-full" style="--c: {{ $area['color'] }};">
		<div class="eg-appframe">
			<header>
				<a href="{{ route('eco.clientes.show', $key) }}" class="eg-btn eg-btn--line"><i class="fas fa-arrow-left"></i> Portal {{ Str::before($cfg['nombre'], ' ·') }}</a>
				<strong><i class="{{ $def['icon'] }}"></i> {{ $def['label'] }}</strong>
				<a href="{{ $src }}" target="_blank" rel="noopener" class="eg-link">Abrir en pestaña nueva <i class="fas fa-arrow-up-right-from-square"></i></a>
			</header>
			<iframe src="{{ $src }}" title="{{ $def['label'] }}" allow="camera; microphone; clipboard-write; fullscreen" referrerpolicy="strict-origin-when-cross-origin"></iframe>
		</div>
	</div>
@endsection
