{{-- TIC · Lectura de un manual o guía --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$a->TIAR_TITULO)

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $a->TIAR_TITULO }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.conocimiento.index') }}"><i class="fas fa-book-open"></i> Biblioteca</a>
			@if ($gestiona)<a class="btn btn-primary" href="{{ route('tic.conocimiento.edit', $a->TIAR_ID) }}"><i class="fas fa-pen"></i> Editar</a>@endif
		</span>
	</div>
@endsection

@section('section')
	@php($d = $procesos[$a->TIAR_PROCESO] ?? null)
	<div class="col-xs-12">
		<div class="tic-show">
			<article class="eg-card tic-doc" style="--c: {{ $d['color'] ?? '#1b6aa8' }};">
				<span class="tic-art__tipo"><i class="{{ $tipos[$a->TIAR_TIPO]['icon'] ?? 'fas fa-book' }}"></i> {{ $tipos[$a->TIAR_TIPO]['label'] ?? '' }}@if ($d) · {{ $d['name'] }}@endif</span>
				@if ($a->TIAR_RESUMEN)<p class="tic-doc__lead">{{ $a->TIAR_RESUMEN }}</p>@endif
				<div class="tic-doc__body">{!! $html !!}</div>
				@if ($a->TIAR_ARCHIVO)
					<a class="cp-file" href="{{ route('tic.conocimiento.archivo', $a->TIAR_ID) }}" target="_blank"><i class="fas fa-paperclip"></i> {{ $a->TIAR_ARCHIVONOMBRE }}</a>
				@endif
				<footer class="tic-doc__foot">Escrito por {{ $a->autor->name ?? 'TIC' }} · actualizado {{ ($a->TIAR_FECHAMODIFICADO ?? $a->TIAR_FECHACREADO)?->diffForHumans() }} · {{ $a->TIAR_VISTAS }} lecturas</footer>
			</article>
			<aside class="tic-show__side">
				<section class="eg-card">
					<h3 class="tic-side-h"><i class="fas fa-circle-question"></i> ¿No resolvió tu duda?</h3>
					<p class="cp-muted cp-small">Pide ayuda a TIC y cuéntanos qué faltó; mejoraremos el manual.</p>
					<a class="eg-btn eg-btn--area tic-full" href="{{ route('tic.pti.casos.create') }}"><i class="fas fa-headset"></i> Pedir ayuda</a>
				</section>
				@if ($relacionados->isNotEmpty())
					<section class="eg-card">
						<h3 class="tic-side-h"><i class="fas fa-layer-group"></i> Del mismo proceso</h3>
						@foreach ($relacionados as $r)<a class="cp-file" href="{{ route('tic.conocimiento.show', $r->TIAR_ID) }}"><i class="{{ $tipos[$r->TIAR_TIPO]['icon'] ?? 'fas fa-book' }}"></i> {{ $r->TIAR_TITULO }}</a>@endforeach
					</section>
				@endif
			</aside>
		</div>
	</div>
@endsection
