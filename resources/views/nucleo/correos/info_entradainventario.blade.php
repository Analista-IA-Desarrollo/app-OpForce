{{-- Correo de una entrada de inventario. $estado: por_autorizar | confirmada | rechazada (NotificarEntradaInventario). --}}
@php
	$avisos = [
		'por_autorizar' => ['texto' => 'Por Confirmar', 'alerta' => 'warning'],
		'confirmada' => ['texto' => 'Confirmada', 'alerta' => 'success'],
		'rechazada' => ['texto' => 'Rechazada', 'alerta' => 'danger'],
	];
	$aviso = $avisos[$estado];
@endphp
@extends('nucleo.correos.layout')
@section('title', '- Entrada Inventario')

@section('tituloMensaje')
	<td class="alert alert-{{ $aviso['alerta'] }}">
		Entrada de Inventario No. {{ str_pad($entradaInventario->INVE_ID, 6, '0', STR_PAD_LEFT) }} {{ $aviso['texto'] }}
	</td>
@endsection

@section('mensaje')
	<table>
		<tr>
			<div class="jumbotron text-center">
				<strong>Datos Generales</strong>
				<p>
				<ul class="list-group">
					@foreach ([
						'Fecha Creación' => $entradaInventario->INVE_FECHACREADO,
						'Tipo Movimiento' => $entradaInventario->INVE_TIPOMOVIMIENTO,
						'Bodega' => $entradaInventario->bodega->BODE_NOMBRE,
						'Item' => $entradaInventario->producto->PROD_DESCRIPCION,
						'Cantidad' => numero($entradaInventario->INVE_CANTIDAD),
						'Creado Por' => $entradaInventario->INVE_CREADOPOR,
					] as $etiqueta => $valor)
					<li class="list-group-item">
						<div class="row">
							<div class="col-lg-4"><strong>{{ $etiqueta }}:</strong>
								{{ $valor }}
							</div>
						</div>
					</li>
					@endforeach
				</ul>
				</p>
			</div>
		</tr>

		@if ($estado === 'por_autorizar')
		<tr>
		  <td style="padding: 10px; text-align: center;">
		    Para aprobar o rechazar la entrada de inventario, haz clic en el siguiente enlace:<br><br>
		    <a href="{{ url('cnfg-dotacion/inventarios/' . $entradaInventario->INVE_ID . '/edit') }}"
		       style="display: inline-block; background-color: #28a745; color: #ffffff; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
		      Gestionar Entrada
		    </a>
		  </td>
		</tr>
		@endif

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
