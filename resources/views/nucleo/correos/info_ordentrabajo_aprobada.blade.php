@extends('nucleo.correos.layout')
@section('title', '- Orden Trabajo')

@section('tituloMensaje')
	<td class="alert alert-warning"
		style="font-family: 'Helvetica Neue',Helvetica,Arial,sans-serif; box-sizing: border-box; font-size: 16px; vertical-align: top; color: #fff; font-weight: 500; text-align: center; border-radius: 3px 3px 0 0; background-color: #38913A; margin: 0; padding: 20px;"
		align="center" bgcolor="#FF9F00" valign="top">
		Orden Trabajo No. {{ str_pad($ordentrabajo->ORTR_ID, 6, '0', STR_PAD_LEFT) }} Aprobada (Valor: {{ '$' . format_number($ordentrabajo->insumos()->sum('MAIN_VALORTOTAL')) }})
	</td>
@endsection

@section('mensaje')

	<table width="100%" cellpadding="0" cellspacing="0"
		style="font-family: 'Helvetica Neue',Helvetica,Arial,sans-serif; box-sizing: border-box; font-size: 14px; margin: 0;">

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
								Unidad: {{ $insumo->MAIN_UNIDADMEDIDA }}, 
								Proveedor: {{ $insumo->proveedor->PROV_NIT . ' - ' . $insumo->proveedor->PROV_RAZONSOCIAL }}, 
								Cantidad Comprada: {{ numero($insumo->MAIN_CANTIDADCOMPRA) }}, 
								Valor Unitario: {{ medida($insumo->MAIN_VALORUNITARIO, 'MAIN_VALORUNITARIO') }}, 
								Valor IVA: {{ medida($insumo->MAIN_VALORIVA, 'MAIN_VALORIVA') }}, 
								Valor Total: {{ medida($insumo->MAIN_VALORTOTAL, 'MAIN_VALORTOTAL') }}, 
								Digitado Por: {{ $insumo->MAIN_CREADOPOR }}, 
							</div>
						</div>
					</li>
				@endforeach
				</ul>
				</p>

			</div>

		</tr>

		<tr>
			¡La Orden de Trabajo ha sido aprobada!
		</tr>

		<tr>
			<td class="content-block"
				style="font-family: 'Helvetica Neue',Helvetica,Arial,sans-serif; box-sizing: border-box; font-size: 14px; vertical-align: top; margin: 0; padding: 0 0 20px;"
				valign="top">
				*** esta es una notificación automática, por favor no responder este mensaje *** <strong
					style="font-family: 'Helvetica Neue',Helvetica,Arial,sans-serif; box-sizing: border-box; font-size: 14px; margin: 0;">
				</strong>.
			</td>
		</tr>

	</table>

@endsection
