@extends('nucleo.correos.layout')
@section('title', '- Prefacturación')

@section('tituloMensaje')
	<td class="alert alert-info">
		Prefactura No. {{ $prefact->PRFA_CODIGO }} por aprobar
	</td>
@endsection

@php
	$url = Config::get('app.url').'/prefacturacion/prefacturas/'.$prefact->PRFA_ID .'/'.$token->CLTK_TOKEN.'/';
@endphp

@section('mensaje')
	<table width="100%" cellpadding="0" cellspacing="0">
		<tr>
			<div class="jumbotron text-center">
				<strong>Datos Generales</strong>
				<ul class="list-group">
					@isset($prefact->contrato)
					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Contrato:</strong>
								{{ $prefact->contrato->CLCO_CODIGO }}
							</div>
						</div>
					</li>
					@endisset
					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Periodo:</strong>
								{{ $prefact->lote->PFLO_FECHADESDE->format('Y-m') }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Cantidad:</strong>
								{{ format_number($prefact->PRFA_COUNTAPUNTAMIENTOS) }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Total:
								${{ format_number($prefact->PRFA_SUMVALORVENTA) }}</strong>
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Observaciones:</strong>
								{{ $prefact->PRFA_OBSERVACIONES }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Creado por:</strong>
								{{ $prefact->PRFA_CREADOPOR }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Fecha Creación:</strong>
								{{ $prefact->PRFA_FECHACREADO }}
							</div>
						</div>
					</li>
				</ul>
			</div>
		</tr>

		<tr>
			<td class="content-block">
				Para aprobar o rechazar la prefactura, presiona el siguiente botón:
			</td>
		</tr>

		<tr style="display: flex; justify-content: space-evenly; align-items: center;">
			<td class="content-block">
				<a href="{{ $url.'approve' }}" class="btn btn-green" title="Aprobar" target="_blank">
					Aprobar
				</a>
			</td>
			<td class="content-block">
				<a href="{{ $url.'decline' }}" class="btn btn-red" title="Rechazar" target="_blank">
					Rechazar
				</a>
			</td>
		</tr>

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** Esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
