{{-- Sistema › Cargas masivas: todas las cargas por Excel que el usuario puede usar, con su historial. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cargas masivas')

@section('page_heading')
	<div class="row"><span id="titulo">Cargas masivas</span></div>
@endsection

@section('section')
	<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/carga-masiva.css')) !!}</style>
	<div class="col-xs-12 cm-hub">
		<p class="cm-hub__intro">Suba muchos registros a la vez desde Excel: descargue la plantilla, llénela (o descárguela con los datos actuales para corregirlos), súbala y revise qué se va a crear, qué se va a actualizar y qué tiene errores <b>antes</b> de guardar.</p>
		@if (! count($cargas))
			<div class="eg-empty"><i class="fas fa-file-excel"></i><p>No tiene permiso para ninguna carga masiva. Pídalo al administrador.</p></div>
		@endif
		@foreach (collect($cargas)->groupBy(fn ($i) => $i->area(), true) as $area => $grupo)
			<h3 class="cm-hub__area">{{ $area }}</h3>
			<div class="cm-hub__grid">
				@foreach ($grupo as $tipo => $i)
					<div class="cm-hub__card">
						<div class="cm-hub__ic"><i class="{{ $i->icono() }}"></i></div>
						<div class="cm-hub__txt">
							<b>{{ $i->titulo() }}</b>
							<span>{{ $i->descripcion() }}</span>
							<small>{{ $i->reglaActualizar() }}</small>
						</div>
						<div class="cm-hub__acts">
							<a class="eg-btn eg-btn--line" href="{{ route('nucleo.cargas.plantilla', $tipo) }}"><i class="fas fa-download"></i> Plantilla</a>
							@include('nucleo::carga-masiva.boton', ['tipo' => $tipo, 'clase' => 'eg-btn eg-btn--area', 'texto' => 'Subir Excel'])
						</div>
					</div>
				@endforeach
			</div>
		@endforeach

		@if ($historial->count())
			<h3 class="cm-hub__area">Últimas cargas</h3>
			<div class="cm-hub__tabla">
				<table class="cm-tabla">
					<thead><tr><th>Fecha</th><th>Carga</th><th>Archivo</th><th>Quién</th><th class="n">Filas</th><th class="n">Creados</th><th class="n">Actualizados</th><th class="n">Errores</th><th></th></tr></thead>
					<tbody>
						@foreach ($historial as $h)
							<tr>
								<td>{{ $h->CAMA_FECHACREADO?->format('d/m/Y H:i') }}</td>
								<td>{{ $h->CAMA_TITULO }}</td>
								<td class="cm-tabla__arch">{{ $h->CAMA_ARCHIVO }}</td>
								<td>{{ $h->CAMA_USUARIONOMBRE ?: $h->CAMA_CREADOPOR }}</td>
								<td class="n">{{ $h->CAMA_FILAS }}</td>
								<td class="n">{{ $h->CAMA_CREADOS }}</td>
								<td class="n">{{ $h->CAMA_ACTUALIZADOS }}</td>
								<td class="n {{ $h->CAMA_ERRORES ? 'cm-mal' : '' }}">{{ $h->CAMA_ERRORES }}</td>
								<td>@if ($h->CAMA_ERRORES)<a href="{{ route('nucleo.cargas.errores', $h->CAMA_ID) }}"><i class="fas fa-file-excel"></i> Errores</a>@endif</td>
							</tr>
						@endforeach
					</tbody>
				</table>
			</div>
		@endif
	</div>
@endsection
