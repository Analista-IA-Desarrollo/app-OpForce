@extends('nucleo.correos.layout')
@section('title', '- Entrada Inventario por lote')

@section('tituloMensaje')
	<td class="alert alert-success">
		Entradas de Inventario
	</td>
@endsection

@section('mensaje')
	<table>
		<tr>
			<div class="jumbotron text-center">
				Se regitraron {{ $inventarios->count() }} registros de inventario. Se adjunta archivo de Excel con el detalle.
			</div>
		</tr>

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
