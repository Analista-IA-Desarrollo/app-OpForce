{{-- Control Fluvial · Detalle de una jornada: mapa con recorrido y paradas, totales, línea de tiempo por viaje
     con la auditoría de cada conteo, novedades y fotos del horómetro. El supervisor confirma/descarta y ajusta. --}}
@extends('nucleo.layouts.menu')
@php
	$j = $jornada;
	$num = fn ($n) => number_format((float) $n, 0, ',', '.');
	$iconos = ['PERSONAS' => 'fa-person', 'SEMOVIENTES' => 'fa-cow', 'MOTOS' => 'fa-motorcycle', 'BULTOS_REMESA' => 'fa-box', 'BULTOS_AGRICOLA' => 'fa-seedling', 'BULTOS_CONSTRUCCION' => 'fa-trowel-bricks'];
	$estados = ['ABIERTA' => 'En curso', 'CERRADA' => 'Cerrada', 'CONSOLIDADA' => 'Consolidada'];
	$estParada = config('control_fluvial.estados_parada', []);
	$gravedades = config('control_fluvial.gravedades', []);
	$hora = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->format('H:i') : '—';
	$ruta = $j->ruta ? trim(($j->ruta->RUTA_SERVICIO ? $j->ruta->RUTA_SERVICIO.' · ' : '').$j->ruta->RUTA_NOMBRE) : null;
	$hayConteos = collect($totales)->flatten()->filter()->isNotEmpty();
	$totParada = [];
	$zonaParada = [];
	foreach ($viajes as $v) {
		foreach ($v['paradas'] as $p) {
			$totParada[$p['id']] = $p['totales'];
			$zonaParada[$p['id']] = $p['zona_id'];
		}
	}
@endphp
@section('title', '/ Jornada '.$j->JORN_FECHA?->format('d/m/Y').' · '.$lancha_nombre)
@section('page_heading')
	<div class="row cfo-titulo">
		<span>Jornada {{ $j->JORN_FECHA?->format('d/m/Y') }} · {{ $lancha_nombre }}</span>
		<span class="pull-right cfo-titulo__btns">
			<a class="btn btn-default" href="{{ route('cf.jornadas') }}"><i class="fas fa-arrow-left"></i> Jornadas</a>
			@if ($puedeSupervisar)<a class="btn btn-default" href="{{ route('cf.bandeja') }}"><i class="fas fa-clipboard-check"></i> Bandeja</a>@endif
			@if ($puedeSupervisar && $j->JORN_ESTADO === 'CERRADA')
				<button type="button" class="btn btn-primary" data-cfo-consolidar><i class="fas fa-file-import"></i> Pasar a Viajes registrados</button>
			@endif
		</span>
	</div>
@endsection
@include('control-fluvial::oficina._recursos', ['cfScripts' => ['oficina-jornadas.js']])

@section('section')
<div class="col-xs-12">
	<div class="cfo-pend cfo-det eg-sin-mejora" data-cfo-jornada data-supervisa="{{ $puedeSupervisar ? 1 : 0 }}" data-url-jornada="{{ url('control-fluvial/jornadas/'.$j->JORN_ID) }}" data-url-parada="{{ url('control-fluvial/paradas') }}" data-url-novedad="{{ url('control-fluvial/novedades') }}">
		<div class="cfo-pend__mapa">
			@include('control-fluvial::oficina._mapa', ['datos' => $datos])
			<div class="cfo-det__leyenda" aria-hidden="true">
				<span><i class="cfo-l cfo-l--rastro"></i> Recorrido</span>
				<span><i class="cfo-l cfo-l--ok"></i> Confirmada</span>
				<span><i class="cfo-l cfo-l--sin"></i> Sin confirmar</span>
				<span><i class="cfo-l cfo-l--desc"></i> Descartada</span>
				<span><i class="cfo-l cfo-l--nov"></i> Novedad</span>
			</div>
		</div>

		<div class="cfo-grupos">
			{{-- Encabezado --}}
			<section class="cfo-grupo">
				<div class="cfo-det__cab">
					<span class="cfo-estado cfo-estado--j{{ strtolower($j->JORN_ESTADO) }}">{{ $estados[$j->JORN_ESTADO] ?? $j->JORN_ESTADO }}</span>
					<span class="cfo-ayuda">{{ $j->JORN_ABIERTA?->format('d/m/Y H:i') }} @if ($j->JORN_CERRADA) – {{ $j->JORN_CERRADA->format('H:i') }} ({{ number_format($j->JORN_ABIERTA->diffInMinutes($j->JORN_CERRADA) / 60, 1, ',', '.') }} h) @endif</span>
				</div>
				<div class="cfo-datos">
					<span>Ruta <b>{{ $ruta ?: '—' }}</b></span>
					<span>Registró <b>{{ $j->usuario?->name ?: $j->usuario?->username }}</b></span>
					@foreach ($j->JORN_TRIPULACION ?? [] as $t)
						<span>{{ config('control_fluvial.roles_tripulacion.'.($t['rol'] ?? ''), ucfirst($t['rol'] ?? 'Tripulante')) }} <b>{{ $t['nombre'] ?? '' }}</b></span>
					@endforeach
				</div>
				<div class="cfo-horo">
					@foreach (['inicio' => ['Horómetro al abrir', $j->JORN_HOROMETROINI, $j->JORN_FOTOINI, $j->JORN_SINFOTOINI], 'fin' => ['Horómetro al cerrar', $j->JORN_HOROMETROFIN, $j->JORN_FOTOFIN, $j->JORN_SINFOTOFIN]] as $cual => [$tit, $valor, $foto, $sinFoto])
						<div class="cfo-horo__item">
							@if ($foto)
								<a href="{{ route('cf.jornadas.foto', [$j->JORN_ID, $cual]) }}" target="_blank" rel="noopener"><img src="{{ route('cf.jornadas.foto', [$j->JORN_ID, $cual]) }}" alt="Foto: {{ strtolower($tit) }}" loading="lazy"></a>
							@else
								<div class="cfo-horo__sin" title="{{ $sinFoto ? 'Sin foto: '.$sinFoto : 'Sin foto' }}"><i class="fas fa-camera"></i></div>
							@endif
							<div><small>{{ $tit }}</small><b>{{ $valor !== null ? number_format($valor, 1, ',', '.') : '—' }}</b>
								@if (! $foto && $sinFoto)<small class="text-warning">Sin foto: {{ $sinFoto }}</small>@endif</div>
						</div>
					@endforeach
					@if ($j->JORN_HOROMETROINI !== null && $j->JORN_HOROMETROFIN !== null)
						<div class="cfo-horo__item cfo-horo__dif"><div><small>Horas de motor</small><b>{{ number_format($j->JORN_HOROMETROFIN - $j->JORN_HOROMETROINI, 1, ',', '.') }} h</b></div></div>
					@endif
				</div>
				@if ($j->JORN_NOTA)<p class="cfo-ayuda"><i class="fas fa-note-sticky"></i> {{ $j->JORN_NOTA }}</p>@endif
				@if ($j->JORN_ESTADO === 'CONSOLIDADA')
					<div class="cfo-consol is-ok">
						<i class="fas fa-circle-check"></i>
						<div><b>En Viajes registrados</b> desde el {{ $j->JORN_CONSOLIDADA?->format('d/m/Y H:i') }} · {{ $j->JORN_CONSOLIDADAPOR }}.
							<span class="cfo-ayuda">Para corregir paradas o conteos hay que revertir la consolidación.</span></div>
						<span class="cfo-acciones">
							<a class="btn btn-default btn-sm" href="{{ url('gestion-operativa/tiemposfluviales') }}"><i class="fas fa-list-ul"></i> Ver</a>
							@if ($puedeRevertir)<button type="button" class="btn btn-default btn-sm text-danger" data-cfo-revertir><i class="fas fa-rotate-left"></i> Revertir</button>@endif
						</span>
					</div>
				@elseif ($j->JORN_ESTADO === 'CERRADA')
					<div class="cfo-consol">
						<i class="fas fa-file-import"></i>
						<div><b>Pendiente de pasar a Viajes registrados.</b>
							<span class="cfo-ayuda">Revisa paradas y conteos; luego «Pasar a Viajes registrados» crea una fila por viaje (horómetro repartido por duración).</span></div>
					</div>
				@endif
				@php($hist = collect($j->JORN_CONSOLIDACION ?? [])->where('accion', 'REVERTIR'))
				@if ($hist->count())
					<p class="cfo-ayuda"><i class="fas fa-rotate-left"></i> Revertida {{ $hist->count() }} {{ $hist->count() === 1 ? 'vez' : 'veces' }}; la última por {{ $hist->last()['por'] }}: {{ $hist->last()['motivo'] }}</p>
				@endif
			</section>

			{{-- Totales --}}
			<section class="cfo-grupo">
				<div class="cfo-grupo__cab"><i class="fas fa-calculator"></i> Totales de la jornada <small class="cfo-ayuda">(conteos + ajustes; sin paradas descartadas)</small></div>
				@if (! $hayConteos)
					<p class="cfo-ayuda">Todavía no hay conteos.</p>
				@else
					<div class="cfo-tot__caja"><table class="table cfo-tot">
						<thead><tr><th></th>@foreach ($categorias as $k => $c)<th class="text-right" title="{{ $c[0] }}"><i class="fas {{ $iconos[$k] ?? 'fa-box' }}"></i> {{ $c[1] }}</th>@endforeach</tr></thead>
						<tbody>
							@foreach (['SUBE' => 'Suben', 'BAJA' => 'Bajan'] as $tipo => $tt)
								<tr><th>{{ $tt }}</th>@foreach ($categorias as $k => $c)<td class="text-right">{{ $num($totales[$tipo][$k] ?? 0) }}</td>@endforeach</tr>
							@endforeach
						</tbody>
					</table></div>
				@endif
			</section>

			{{-- Novedades --}}
			@if (count($novedades))
				<section class="cfo-grupo">
					<div class="cfo-grupo__cab"><i class="fas fa-triangle-exclamation"></i> Novedades</div>
					@foreach ($novedades as $n)
						<div class="cfo-nov" data-novedad="{{ $n['id'] }}">
							<span class="cfo-grav cfo-grav--{{ strtolower($n['gravedad']) }}">{{ $gravedades[$n['gravedad']] ?? $n['gravedad'] }}</span>
							<div class="cfo-nov__txt">
								<b>{{ $novedadesCfg[$n['tipo']] ?? $n['tipo'] }}</b> · {{ $hora($n['hora']) }} · {{ $n['autor'] }}
								@if ($n['descripcion'])<p>{{ $n['descripcion'] }}</p>@endif
								<span class="cfo-acciones">
									@if ($n['foto'])<a class="btn btn-link btn-sm" href="{{ route('cf.novedades.foto', $n['id']) }}" target="_blank" rel="noopener"><i class="fas fa-image"></i> Foto</a>@endif
									@if ($n['lat'])<button type="button" class="btn btn-link btn-sm" data-accion="ver-novedad"><i class="fas fa-crosshairs"></i> Ver en el mapa</button>@endif
									@if ($n['revisada'])<span class="text-success"><i class="fas fa-circle-check"></i> Revisada</span>
									@elseif ($puedeSupervisar)<button type="button" class="btn btn-default btn-sm" data-accion="revisar-novedad"><i class="fas fa-check"></i> Marcar revisada</button>@endif
								</span>
							</div>
						</div>
					@endforeach
				</section>
			@endif

			{{-- Línea de tiempo --}}
			@forelse ($viajes as $v)
				<section class="cfo-grupo cfo-viaje">
					<div class="cfo-grupo__cab"><i class="fas fa-route"></i> Viaje {{ $v['numero'] }}
						<small class="cfo-ayuda">{{ $hora($v['inicio']) }} – {{ $v['fin'] ? $hora($v['fin']) : 'en curso' }}@if ($v['km']) · {{ number_format($v['km'], 1, ',', '.') }} km @endif</small>
						@if ($v['tifl'])<a class="cfo-estado cfo-estado--activa" href="{{ url('gestion-operativa/tiemposfluviales/'.$v['tifl'].'/edit') }}" title="Fila en Viajes registrados">Viaje registrado #{{ $v['tifl'] }}</a>@endif
					</div>
					@forelse ($v['paradas'] as $p)
						<article class="cfo-par cfo-par--{{ strtolower($p['estado']) }}" id="parada-{{ $p['id'] }}" data-parada="{{ $p['id'] }}">
							<div class="cfo-par__hora">{{ $hora($p['llegada']) }}<small>{{ $p['minutos'] !== null ? $p['minutos'].' min' : '' }}</small></div>
							<div class="cfo-par__cuerpo">
								<div class="cfo-par__tit">
									<b>{{ $p['zona'] ?: ($p['sitio'] ?: 'Sitio sin zona') }}</b>
									<span class="cfo-estado cfo-estado--p{{ strtolower($p['estado']) }}">{{ $estParada[$p['estado']] ?? $p['estado'] }}</span>
									@if ($p['origen'] === 'MANUAL')<span class="cfo-chip" title="Marcada a mano por la tripulación"><i class="fas fa-hand-pointer"></i> Manual</span>@endif
									@if ($p['sospechoso'])<span class="cfo-chip is-error" title="{{ implode(', ', $p['indicios']) }}"><i class="fas fa-user-secret"></i> Revisar ubicación</span>@endif
								</div>
								<span class="cfo-chips">
									@foreach (['SUBE' => 'fa-arrow-up', 'BAJA' => 'fa-arrow-down'] as $tipo => $ic)
										@foreach (array_filter($p['totales'][$tipo] ?? []) as $cat => $n)
											<span class="cfo-chip cfo-chip--{{ strtolower($tipo) }}" title="{{ $tipo === 'SUBE' ? 'Suben' : 'Bajan' }} · {{ $categorias[$cat][0] ?? $cat }}"><i class="fas {{ $ic }}"></i><i class="fas {{ $iconos[$cat] ?? 'fa-box' }}"></i> {{ $num($n) }}</span>
										@endforeach
									@endforeach
									@if (! collect($p['totales'])->flatten()->filter()->count())<span class="cfo-ayuda">Sin conteos</span>@endif
								</span>
								@if ($p['revisado_por'])<p class="cfo-ayuda"><i class="fas fa-user-check"></i> {{ $p['revisado_por'] }} · {{ \Illuminate\Support\Carbon::parse($p['revision'])->format('d/m H:i') }}@if ($p['nota_revision']) · {{ $p['nota_revision'] }}@endif</p>@endif
								<span class="cfo-acciones">
									<button type="button" class="btn btn-link btn-sm" data-accion="ver"><i class="fas fa-crosshairs"></i> Mapa</button>
									@if (count($p['movimientos']))<button type="button" class="btn btn-link btn-sm" data-accion="auditoria" aria-expanded="false"><i class="fas fa-list-check"></i> Detalle de conteos ({{ count($p['movimientos']) }})</button>@endif
									@if ($puedeSupervisar && $p['estado'] !== 'DESCARTADA' && $j->JORN_ESTADO !== 'CONSOLIDADA')
										@if ($p['estado'] !== 'CONFIRMADA')<button type="button" class="btn btn-primary btn-sm" data-accion="confirmar"><i class="fas fa-check"></i> Confirmar</button>@endif
										<button type="button" class="btn btn-default btn-sm" data-accion="ajustar"><i class="fas fa-pen-to-square"></i> Ajuste</button>
										@if ($p['estado'] !== 'CONFIRMADA' && ! collect($p['totales'])->flatten()->filter()->count())<button type="button" class="btn btn-default btn-sm text-danger" data-accion="descartar"><i class="fas fa-xmark"></i> Descartar</button>@endif
									@endif
								</span>
								@if (count($p['movimientos']))
									<div class="cfo-audit" hidden>
										<table class="table">
											<thead><tr><th>Hora</th><th>Movimiento</th><th class="text-right">Cant.</th><th>Origen</th><th>Quién</th></tr></thead>
											<tbody>
											@foreach ($p['movimientos'] as $m)
												<tr class="{{ $m['origen'] === 'AJUSTE' ? 'cfo-fila--aviso' : '' }}">
													<td>{{ $hora($m['hora_dispositivo']) }}</td>
													<td>{{ $m['tipo'] === 'SUBE' ? 'Sube' : 'Baja' }} · {{ $categorias[$m['categoria']][0] ?? $m['categoria'] }}</td>
													<td class="text-right">{{ $m['cantidad'] > 0 && $m['origen'] === 'AJUSTE' ? '+' : '' }}{{ $num($m['cantidad']) }}</td>
													<td>{{ $m['origen'] === 'AJUSTE' ? 'Ajuste ('.($m['donde'] === 'OFICINA' ? 'oficina' : 'campo').')' : 'Conteo' }}@if ($m['motivo'])<br><small>{{ $m['motivo'] }}</small>@endif</td>
													<td>{{ $m['autor'] }}</td>
												</tr>
											@endforeach
											</tbody>
										</table>
									</div>
								@endif
							</div>
						</article>
					@empty
						<p class="cfo-ayuda">Viaje sin paradas.</p>
					@endforelse
				</section>
			@empty
				<section class="cfo-grupo cfo-vacio"><i class="fas fa-ship"></i><p>Aún no hay viajes en esta jornada.</p></section>
			@endforelse
		</div>
	</div>
</div>
<script id="cf-jornada" type="application/json">{!! json_encode([
	'rastro' => $rastro, 'paradas' => $paradas_mapa,
	'novedades' => collect($novedades)->filter(fn ($n) => $n['lat'])->map(fn ($n) => ['id' => $n['id'], 'lat' => $n['lat'], 'lng' => $n['lng'], 'tipo' => $novedadesCfg[$n['tipo']] ?? $n['tipo'], 'gravedad' => $n['gravedad']])->values(),
	'totales' => (object) $totParada, 'zonasParada' => (object) $zonaParada,
	'categorias' => $categorias,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@include('control-fluvial::oficina._dialogos-parada', ['categorias' => $categorias])
@if ($puedeSupervisar)
	@include('control-fluvial::oficina._dialogos-consolidar', ['j' => $j, 'rutasLista' => $rutasLista])
@endif
@endsection
