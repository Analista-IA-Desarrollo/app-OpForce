@php
	$f = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('es')->isoFormat('D MMM YYYY') : '—';
@endphp
@if ($lista->isEmpty())
	<div class="eg-empty"><i class="{{ $modulo['icon'] }}"></i> No hay contratos registrados para este cliente.</div>
@else
	<div class="pm-card">
		<table class="pm-tabla">
			<thead><tr><th>Contrato</th><th>Celebrado</th><th>Vigencia</th><th>Estado</th><th>Notificaciones</th></tr></thead>
			<tbody>
				@foreach ($lista as $c)
					@php
						$ini = $c->CLCO_FECHAINICIO ? \Carbon\Carbon::parse($c->CLCO_FECHAINICIO) : null;
						$fin = $c->CLCO_FECHAFIN ? \Carbon\Carbon::parse($c->CLCO_FECHAFIN) : null;
						if ($ini && $hoy->lt($ini)) { $e = ['Por iniciar', '#0b7fab']; }
						elseif ($fin && $hoy->gt($fin)) { $e = ['Vencido', '#6b7685']; }
						elseif ($fin && $hoy->diffInDays($fin, false) <= 60) { $e = ['Por vencer', '#b7791f']; }
						else { $e = ['Vigente', '#1f8a4c']; }
					@endphp
					<tr>
						<td data-t="Contrato"><b>{{ $c->CLCO_CODIGO }}</b><small>{{ $c->cliente->CLIE_RAZONSOCIAL ?? '' }}</small></td>
						<td data-t="Celebrado">{{ $f($c->CLCO_FECHACELEBRACION) }}</td>
						<td data-t="Vigencia">{{ $f($ini) }} – {{ $fin ? $f($fin) : 'sin fecha final' }}
							@if ($fin && $hoy->lte($fin))<small>{{ numero(max(0, (int) $hoy->diffInDays($fin)), 0) }} días restantes</small>@endif</td>
						<td data-t="Estado"><span class="pm-estado" style="--e: {{ $e[1] }};">{{ $e[0] }}</span></td>
						<td data-t="Notificaciones">{{ $c->CLCO_EMAILNOTIFICACION ? str_replace(',', ', ', $c->CLCO_EMAILNOTIFICACION) : '—' }}
							@if ($c->CLCO_OBSERVACIONES)<small>{{ $c->CLCO_OBSERVACIONES }}</small>@endif</td>
					</tr>
				@endforeach
			</tbody>
		</table>
	</div>
@endif
