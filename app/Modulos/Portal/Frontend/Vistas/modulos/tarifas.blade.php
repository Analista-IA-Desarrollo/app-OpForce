@if ($lista->isEmpty())
	<div class="eg-empty"><i class="{{ $modulo['icon'] }}"></i> No hay tarifas registradas para este cliente.</div>
@else
	<div class="pm-card">
		<table class="pm-tabla">
			<thead><tr><th>Servicio</th><th>Zona</th><th>Recurso / cargo</th><th>Contrato</th><th>Unidad</th><th class="num">Valor de venta</th></tr></thead>
			<tbody>
				@foreach ($lista as $t)
					<tr>
						<td data-t="Servicio"><b>{{ $t->servicio->SERV_DESCRIPCION ?? '—' }}</b>@if ($t->TARI_OBSERVACIONES)<small>{{ $t->TARI_OBSERVACIONES }}</small>@endif</td>
						<td data-t="Zona">{{ $t->zona->ZONA_DESCRIPCION ?? 'Todas' }}</td>
						<td data-t="Recurso">{{ $t->recurso->RECU_DESCRIPCION ?? ($t->cargo->CARG_DESCRIPCION ?? '—') }}@if ($t->recurso?->RECU_TIPO)<small>{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($t->recurso->RECU_TIPO)) }}</small>@endif</td>
						<td data-t="Contrato">{{ $t->clientecontrato->CLCO_CODIGO ?? 'General' }}</td>
						<td data-t="Unidad">{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($t->unidadmedida->UNME_DESCRIPCION ?? '—')) }}</td>
						<td data-t="Valor de venta" class="num"><b>$ {{ numero($t->TARI_VALORVENTA, 0) }}</b></td>
					</tr>
				@endforeach
			</tbody>
		</table>
	</div>
	<p class="pm-nota"><i class="fas fa-circle-info"></i> Valores antes de impuestos, por unidad de medida.</p>
@endif
