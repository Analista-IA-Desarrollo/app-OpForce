@extends('nucleo.correos.layout')
@section('title', '- Orden Trabajo')

@section('tituloMensaje')
	<td class="alert alert-warning">
		Orden Trabajo No. {{ str_pad($ordentrabajo->ORTR_ID, 6, '0', STR_PAD_LEFT) }} Por Autorizar
	</td>
@endsection

@section('mensaje')
	<table>
		<tr>
			<div class="jumbotron text-center">
				<strong>Datos Generales</strong>
				<p>
				<ul class="list-group">

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Fecha Creación:</strong>
								{{ $ordentrabajo->ORTR_FECHACREADO }}
							</div>

						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Activo:</strong>
								{{ $ordentrabajo->activoficha->ACFI_DESCRIPCION }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Ciudad:</strong>
								{{ $ordentrabajo->activoficha->activolocacion->ciudad->CIUD_NOMBRE }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Creado Por:</strong>
								{{ $ordentrabajo->ORTR_CREADOPOR }}
							</div>
						</div>
					</li>

				</ul>
				</p>

			</div>

			<div class="jumbotron text-center">
				<strong>Insumos</strong>
				<p>
				<ul class="list-group">
				@foreach ($ordentrabajo->insumos->sortBy('MAIN_ID') as $insumo)
					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4">
								{{ $insumo->MAIN_DESCRIPCION }}, Marca: {{ $insumo->MAIN_MARCA }},
								Cantidad: {{ numero($insumo->MAIN_CANTIDAD) }}, 
								Unidad: {{ $insumo->MAIN_UNIDADMEDIDA }}
							</div>
						</div>
					</li>
				@endforeach
				</ul>
				</p>
			</div>
		</tr>

		<tr>
			<td class="content-block">
				Para aprobar o rechazar la orden de trabajo, presiona el siguiente enlace <strong>
					<a class="btn btn-small btn-basic btn-xs"
						href="{{ 
							Config::get('app.url') . 
							'/cnfg-activosfijos/activosfichas/'. $ordentrabajo->ACFI_ID .
							'?authorizeOrden='.$ordentrabajo->ORTR_ID 
						}}"
						data-tooltip="tooltip"
						title="Ver">
						Autorizar Orden
					</a>
				</strong>
			</td>
		</tr>

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
