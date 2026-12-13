@extends('nucleo.correos.layout')
@section('title', '- Trámite Radicado')

@section('tituloMensaje')
	<td class="alert alert-info">
		Trámite Radicado No. {{ $tramRadicado->getKey() }} finalizado
	</td>
@endsection

@section('mensaje')
	<table width="100%" cellpadding="0" cellspacing="0">
		<tr>
			<div class="jumbotron text-center">
				<strong>Datos Generales</strong>
				<ul class="list-group">

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Trámite:</strong>
								{{ $tramRadicado->tramite->TRAM_NOMBRE }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Creado por:</strong>
								{{ $tramRadicado->TRRA_CREADOPOR }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Fecha Creación:</strong>
								{{ $tramRadicado->TRRA_FECHACREADO }}
							</div>
						</div>
					</li>
				</ul>
			</div>
		</tr>
	</table>

	@if($datosAlert->isNotEmpty())
	<table width="100%" cellpadding="0" cellspacing="0">
		<tr>
			<strong>Campos con alerta</strong>
			<ul class="list-group" style="color:red">
				@foreach($datosAlert as $dato)
				<li class="list-group-item">
					<div class="row">
						<div class="col-lg-4">
							<strong>
								{{$dato->tramitecampo->TRCA_LABEL}}
							</strong>
						</div>
					</div>
				</li>
				@endforeach
			</ul>
		</tr>
		@endif

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** Esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
