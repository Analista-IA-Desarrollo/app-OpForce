@php
	$colores = ['iniciado' => '#0b7fab', 'pendiente' => '#b7791f', 'finalizado' => '#1f8a4c', 'cancelado' => '#c8343a'];
	$nombres = ['pendiente' => 'Pendientes', 'finalizado' => 'Aprobadas', 'iniciado' => 'Sin enviar'];
	$f = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('es')->isoFormat('D MMM YYYY') : '—';
@endphp
<div class="pm-filtros">
	<a href="{{ url()->current() }}" class="{{ $estado ? '' : 'is-on' }}">Todas <b>{{ $conteo->sum() }}</b></a>
	@foreach ($nombres as $k => $n)
		@if (($conteo[$k] ?? 0) > 0)
			<a href="{{ url()->current() }}?estado={{ $k }}" class="{{ $estado === $k ? 'is-on' : '' }}">{{ $n }} <b>{{ $conteo[$k] }}</b></a>
		@endif
	@endforeach
</div>

@if ($lista->isEmpty())
	<div class="eg-empty"><i class="{{ $modulo['icon'] }}"></i>
		{{ $modulo['key'] === 'facturas' ? 'Aún no hay prefacturas con número de factura electrónica.' : 'No hay prefacturas para mostrar.' }}
	</div>
@else
	<div class="pm-card">
		<table class="pm-tabla">
			<thead>
				<tr>
					<th>Prefactura</th>
					<th>Periodo</th>
					<th>Contrato</th>
					<th class="num">Apuntamientos</th>
					<th class="num">Valor</th>
					<th>Estado</th>
					@if ($modulo['key'] === 'facturas')<th>Factura DIAN</th>@endif
					<th class="num">Documentos</th>
				</tr>
			</thead>
			<tbody>
				@foreach ($lista as $p)
					@php($st = mb_strtolower($p->status[1]))
					<tr>
						<td data-t="Prefactura"><b>{{ $p->PRFA_CODIGO ?: 'Sin código' }}</b><small>{{ $p->cliente->CLIE_RAZONSOCIAL ?? '' }}</small></td>
						<td data-t="Periodo">{{ $f($p->lote?->PFLO_FECHADESDE) }} – {{ $f($p->lote?->PFLO_FECHAHASTA) }}<small>Enviada {{ $f($p->PRFA_FECHAPREFACTURADO) }}</small></td>
						<td data-t="Contrato">{{ $p->contrato->CLCO_CODIGO ?? 'Sin contrato' }}</td>
						<td data-t="Apuntamientos" class="num">{{ numero($p->PRFA_COUNTAPUNTAMIENTOS ?? 0, 0) }}</td>
						<td data-t="Valor" class="num"><b>$ {{ numero($p->PRFA_SUMVALORVENTA, 0) }}</b></td>
						<td data-t="Estado"><span class="pm-estado" style="--e: {{ $colores[$st] ?? '#6b7685' }};">{{ $st === 'finalizado' ? 'Aprobada' : ($st === 'iniciado' ? 'Sin enviar' : $p->status[1]) }}</span>
							@if ($p->PRFA_FECHAACEPTACION)<small>{{ $f($p->PRFA_FECHAACEPTACION) }}</small>@endif</td>
						@if ($modulo['key'] === 'facturas')<td data-t="Factura DIAN"><b>{{ $p->PRFA_CODIGO_DIAN }}</b></td>@endif
						<td data-t="Documentos">
							<div class="pm-acc">
								@if ($p->PRFA_CODIGO)
									<a href="{{ route('eco.clientes.documento', [$key, $p->PRFA_ID, 'pdf']) }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> PDF</a>
								@endif
								<a href="{{ route('eco.clientes.documento', [$key, $p->PRFA_ID, 'excel']) }}"><i class="fas fa-file-excel"></i> Detalle</a>
							</div>
						</td>
					</tr>
				@endforeach
			</tbody>
		</table>
	</div>
	<p class="pm-nota"><i class="fas fa-circle-info"></i>
		El PDF resume los servicios del periodo; el Excel trae cada apuntamiento.
		@if ($esInterno) Como personal interno también ves las prefacturas que aún no se han enviado al cliente; el cliente solo ve las enviadas. @endif
	</p>
@endif
