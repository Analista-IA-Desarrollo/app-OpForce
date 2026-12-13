{{-- Plataforma TI · Resumen ejecutivo para gerencia (§3.8): la misma hoja que el PDF, con el detalle de cada índice. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Resumen ejecutivo de TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Resumen ejecutivo de TI</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-primary" href="{{ route('tic.pti.ejecutivo.pdf', ['ym' => $ym]) }}"><i class="fas fa-file-pdf"></i> Descargar PDF</a>
		</span>
	</div>
@endsection

@section('section')
	@include('tic::indicadores._estilos')
	<div class="col-xs-12 ki">
		<p class="ki-intro">Para gerencia: cómo está el área (índice de salud hecho con los indicadores que tienen meta), el valor que han devuelto los proyectos, la conformidad de los usuarios, qué se repite y qué equipos hay que renovar.</p>
		<div class="ki-barra">
			<label class="ki-small ki-muted" for="ki-mes-ej">Mes</label>
			<select id="ki-mes-ej" onchange="location.href = this.value">
				@foreach ($meses as $k => $txt)<option value="{{ route('tic.pti.ejecutivo', ['ym' => $k]) }}" @selected($k === $ym)>{{ ucfirst($txt) }}</option>@endforeach
			</select>
			<a class="eg-link" href="{{ route('tic.pti.indicadores.index', ['ym' => $ym]) }}">Ver los indicadores del mes <i class="fas fa-arrow-right"></i></a>
		</div>
		<div class="ki-hoja" style="background:#ffffff;color:#1c2430;border:1px solid var(--border,#e3e7ee);border-radius:14px;padding:22px 18px;overflow-x:auto">
			@include('tic::ejecutivo._hoja', ['R' => $R, 'pdf' => false, 'graficas' => true])
		</div>
	</div>
@endsection
