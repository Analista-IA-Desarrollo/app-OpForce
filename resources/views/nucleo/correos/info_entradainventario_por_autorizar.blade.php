@extends('nucleo.correos.layout')
@section('title', '- Orden Trabajo')

@section('tituloMensaje')
	<td class="alert alert-warning">
		Entrada de Inventario No. {{ str_pad($entradaInventario->INVE_ID, 6, '0', STR_PAD_LEFT) }} Por Confirmar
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
								{{ $entradaInventario->INVE_FECHACREADO }}
							</div>

						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Tipo Movimiento:</strong>
								{{ $entradaInventario->INVE_TIPOMOVIMIENTO }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Bodega:</strong>
								{{ $entradaInventario->bodega->BODE_NOMBRE }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Item:</strong>
								{{ $entradaInventario->producto->PROD_DESCRIPCION }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Cantidad:</strong>
								{{ numero($entradaInventario->INVE_CANTIDAD) }}
							</div>
						</div>
					</li>

					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>Creado Por:</strong>
								{{ $entradaInventario->INVE_CREADOPOR }}
							</div>
						</div>
					</li>

				</ul>
				</p>

			</div>

		</tr>

		<tr>
		  <td style="padding: 10px; text-align: center;">
		    Para aprobar o rechazar la entrada de inventario, haz clic en el siguiente enlace:<br><br>
		    <a href="{{ url('cnfg-dotacion/inventarios/' . $entradaInventario->INVE_ID . '/edit') }}"
		       style="display: inline-block; background-color: #28a745; color: #ffffff; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
		      Gestionar Entrada
		    </a>
		  </td>
		</tr>

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
