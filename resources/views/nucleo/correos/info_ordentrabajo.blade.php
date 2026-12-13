{{-- Correo de una orden de trabajo. $estado: por_autorizar | confirmada | aprobada (SendEmailOrdenTrabajo*). --}}
@php
	$avisos = [
		'por_autorizar' => ['texto' => 'Por Autorizar', 'color' => '#FF9F00', 'cierre' => null],
		'confirmada' => ['texto' => 'Confirmada', 'color' => '#FF9F00', 'cierre' => '¡La Orden de Trabajo ha sido confirmada!'],
		'aprobada' => ['texto' => 'Aprobada (Valor: $'.format_number($ordentrabajo->insumos()->sum('MAIN_VALORTOTAL')).')', 'color' => '#38913A', 'cierre' => '¡La Orden de Trabajo ha sido aprobada!'],
	];
	$aviso = $avisos[$estado];
@endphp
@extends('nucleo.correos.layout')
@section('title', '- Orden Trabajo')

@section('tituloMensaje')
	<td class="alert alert-warning"
		style="font-family: 'Helvetica Neue',Helvetica,Arial,sans-serif; box-sizing: border-box; font-size: 16px; vertical-align: top; color: #fff; font-weight: 500; text-align: center; border-radius: 3px 3px 0 0; background-color: {{ $aviso['color'] }}; margin: 0; padding: 20px;"
		align="center" bgcolor="{{ $aviso['color'] }}" valign="top">
		Orden Trabajo No. {{ str_pad($ordentrabajo->ORTR_ID, 6, '0', STR_PAD_LEFT) }} {{ $aviso['texto'] }}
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
					@foreach ([
						'Fecha Creación' => $ordentrabajo->ORTR_FECHACREADO,
						'Activo' => $ordentrabajo->activoficha->ACFI_DESCRIPCION,
						'Ciudad' => $ordentrabajo->activoficha->activolocacion->ciudad->CIUD_NOMBRE,
						'Creado Por' => $ordentrabajo->ORTR_CREADOPOR,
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
								Unidad: {{ $insumo->MAIN_UNIDADMEDIDA }}@if ($estado === 'aprobada'),
								Proveedor: {{ $insumo->proveedor->PROV_NIT . ' - ' . $insumo->proveedor->PROV_RAZONSOCIAL }},
								Cantidad Comprada: {{ numero($insumo->MAIN_CANTIDADCOMPRA) }},
								Valor Unitario: {{ medida($insumo->MAIN_VALORUNITARIO, 'MAIN_VALORUNITARIO') }},
								Valor IVA: {{ medida($insumo->MAIN_VALORIVA, 'MAIN_VALORIVA') }},
								Valor Total: {{ medida($insumo->MAIN_VALORTOTAL, 'MAIN_VALORTOTAL') }},
								Digitado Por: {{ $insumo->MAIN_CREADOPOR }}
								@endif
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
			<td class="content-block">
				Para aprobar o rechazar la orden de trabajo, presiona el siguiente enlace <strong>
					<a class="btn btn-small btn-basic btn-xs"
						href="{{ Config::get('app.url') . '/cnfg-activosfijos/activosfichas/' . $ordentrabajo->ACFI_ID . '?authorizeOrden=' . $ordentrabajo->ORTR_ID }}"
						data-tooltip="tooltip" title="Ver">
						Autorizar Orden
					</a>
				</strong>
			</td>
		</tr>
		@endif

		@if ($aviso['cierre'])
		<tr>
			{{ $aviso['cierre'] }}
		</tr>
		@endif

		<tr>
			<td class="content-block" style="font-weight: 600; font-size: 12px; text-align: center; padding-top: 15px;">
				*** esta es una notificación automática, por favor no responder este mensaje ***
			</td>
		</tr>
	</table>
@endsection
