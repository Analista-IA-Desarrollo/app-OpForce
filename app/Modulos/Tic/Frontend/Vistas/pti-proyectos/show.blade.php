{{-- Plataforma TI · Ficha del proyecto (§3.5): datos, tareas, requerimientos, horas y riesgo (Desarrollo), ROI y comentarios. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$p->codigo.' '.\Illuminate\Support\Str::limit($p->TIPR_NOMBRE, 40))

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $p->codigo }} · {{ $p->TIPR_NOMBRE }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.proyectos.index') }}"><i class="fas fa-diagram-project"></i> Portafolio</a>
			@if ($edita)<a class="btn btn-primary" href="{{ route('tic.pti.proyectos.edit', $p->TIPR_ID) }}"><i class="fas fa-pen"></i> Editar</a>@endif
		</span>
	</div>
@endsection

@section('section')
	@php($S = \App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio::class)
	@php($C = \App\Modulos\Tic\Backend\Controladores\Proyectos\TareasControlador::class)
	@php($T = \App\Modulos\Tic\Backend\Servicios\Motor\Texto::class)
	@php($prio = $S::prioridadTexto($p->TIPR_PRIORIDAD))
	@php($fechaTxt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—')
	@php($nomResp = fn ($id, $correo) => $nombres[$id] ?? ($correo ?: null))
	@php($riesgoTone = ['Atrasado' => 'bad', 'Sobre presupuesto' => 'bad', 'Cerca del límite' => 'warn', 'Sin capacidad' => 'warn'])
	<div class="col-xs-12 pp">
		@include('tic::pti-proyectos._nav', ['actual' => 'portafolio', 'empresa' => '', 'sinEmpresa' => true])

		<div class="pp-show">
			<div class="pp-show__main">
				<section class="eg-card pp-head" style="--c: {{ $S::COLOR_ESTADO_PROYECTO[$p->TIPR_ESTADO] ?? '#566577' }}">
					<div class="pp-head__tags">
						<span class="pp-tag">{{ $p->TIPR_ESTADO }}</span>
						@if ($atrasado)<span class="pp-tag pp-tag--bad"><i class="fas fa-triangle-exclamation"></i> Atrasado</span>@endif
						<span class="pp-tag" style="--c: {{ $S::COLOR_PRIORIDAD[$prio] ?? '#566577' }}">Prioridad {{ mb_strtolower($prio) }}</span>
						@if ($p->TIPR_OBLIGATORIO)<span class="pp-tag pp-tag--mu">Obligatorio</span>@endif
						<span class="pp-small pp-muted">{{ $p->TIPR_EMPRESA }} · {{ $p->TIPR_LINEA }} · fase {{ $p->TIPR_FASE }}</span>
					</div>
					<h2>{{ $p->TIPR_NOMBRE }}</h2>
					<div class="pp-bar" style="max-width:420px"><span class="pp-bar__t"><i style="--w: {{ $avance }}%"></i></span><em>{{ $avance }} % de avance</em></div>
					<div class="pp-stats" style="margin-top:12px">
						<div class="pp-stat"><small>Responsable</small><b style="font-size:14px">{{ $nomResp($p->TIPR_RESPONSABLE, $p->TIPR_RESPONSABLECORREO) ?? 'Sin responsable' }}</b></div>
						<div class="pp-stat"><small>Inicio</small><b style="font-size:14px">{{ $fechaTxt($p->TIPR_FECHAINICIO) }}</b></div>
						<div class="pp-stat"><small>Compromiso</small><b style="font-size:14px" class="{{ $atrasado ? 'pp-bad' : '' }}">{{ $fechaTxt($p->TIPR_FECHAFINPLAN) }}</b>
							@if ($p->TIPR_REPROGRAMACIONES)<span>Original {{ $fechaTxt($p->TIPR_FECHAFINPLANORIGINAL) }} · {{ $p->TIPR_REPROGRAMACIONES }} reprogramaciones</span>@endif</div>
						<div class="pp-stat"><small>{{ $p->TIPR_ESTADO === 'Completado' ? 'Cierre' : 'Fin pronosticado' }}</small>
							<b style="font-size:14px">{{ $p->TIPR_ESTADO === 'Completado' ? $fechaTxt($p->TIPR_FECHAFINREAL) : ($dev && $dev['fin'] ? $fechaTxt($dev['fin']) : '—') }}</b>
							@if ($p->TIPR_ESTADO !== 'Completado' && $dev && ! $dev['fin'] && $dev['horasEst'] > 0)<span>Sin capacidad del equipo asignado</span>@endif</div>
					</div>
					@if ($p->TIPR_DESCRIPCION)<p class="pp-desc">{{ $p->TIPR_DESCRIPCION }}</p>@endif
				</section>

				<section class="eg-card pp-card" id="tareas">
					<h3><i class="fas fa-list-check"></i> Tareas <span class="pp-muted pp-small">{{ $tareas->where('TIPT_ESTADO', 'Hecha')->count() }} de {{ $tareas->count() }} hechas</span><span class="pp-sp"></span>
						<a class="eg-btn eg-btn--line" href="{{ route('tic.pti.tareas.index', ['proyecto' => $p->TIPR_ID]) }}"><i class="fas fa-table-columns"></i> Tablero</a>
						@if ($edita)<button type="button" class="eg-btn eg-btn--area" data-pp-tarea="" data-pp-proyecto="{{ $p->TIPR_ID }}"><i class="fas fa-plus"></i> Tarea</button>@endif
					</h3>
					<div class="pp-table"><table>
						<thead><tr><th>ID</th><th>Tarea</th><th class="pp-hide-sm">Fase</th><th class="pp-hide-sm">Responsable</th><th>Estado</th><th>Compromiso</th><th class="n">Horas est. / reales</th></tr></thead>
						<tbody>
							@forelse ($tareas as $t)
								@php($venc = $S::tareaVencida($t, $hoy))
								<tr class="is-link" data-pp-tarea="{{ $t->TIPT_ID }}">
									<td class="pp-mono">{{ $t->codigo }}</td>
									<td><b>{{ $t->TIPT_NOMBRE }}</b></td>
									<td class="pp-hide-sm">{{ $t->TIPT_FASE ?: '—' }}</td>
									<td class="pp-hide-sm">{{ $nomResp($t->TIPT_RESPONSABLE, $t->TIPT_RESPONSABLECORREO) ?? '—' }}</td>
									<td><span class="pp-tag" style="--c: {{ $S::COLOR_ESTADO_TAREA[$t->TIPT_ESTADO] ?? '#566577' }}">{{ $t->TIPT_ESTADO }}</span></td>
									<td class="{{ $venc ? 'pp-bad' : '' }}" style="white-space:nowrap">{{ $t->TIPT_FECHALIMITE?->format('d/m/Y') ?? '—' }}</td>
									@php($hr = $horasTarea[$t->TIPT_ID] ?? 0)
									<td class="n {{ $t->TIPT_HORASEST > 0 && $hr > $t->TIPT_HORASEST ? 'pp-bad' : '' }}">{{ $T::num((float) $t->TIPT_HORASEST) }} / {{ $T::num($hr) }}</td>
								</tr>
							@empty
								<tr><td colspan="7"><div class="pp-empty">Este proyecto aún no tiene tareas.</div></td></tr>
							@endforelse
						</tbody>
					</table></div>
				</section>

				@if ($req['total'])
					<section class="eg-card pp-card" id="requerimientos">
						<h3><i class="fas fa-clipboard-check"></i> Requerimientos <span class="pp-sp"></span><span class="pp-tag {{ $req['pct'] >= 100 ? 'pp-tag--ok' : '' }}">{{ $req['hechos'] }} de {{ $req['total'] }} cumplidos</span></h3>
						<div class="pp-bar" style="margin-bottom:10px"><span class="pp-bar__t"><i style="--w: {{ $req['pct'] }}%"></i></span><em>{{ $req['pct'] }} %</em></div>
						<div class="pp-table"><table>
							<thead><tr><th>Código</th><th>Requerimiento</th><th class="pp-hide-sm">Tipo</th><th class="pp-hide-sm">Prioridad</th><th>Tarea</th></tr></thead>
							<tbody>
								@foreach ($req['filas'] as $q)
									<tr @if($q['tareaId']) class="is-link" data-pp-tarea="{{ $q['tareaId'] }}" @endif>
										<td class="pp-mono">{{ $q['Codigo'] }}</td>
										<td><b>{{ $q['Titulo'] }}</b>
											@if ($q['Criterio'])<span class="pp-small pp-muted" style="display:block">Criterio: {{ $q['Criterio'] }}</span>@endif</td>
										<td class="pp-hide-sm">{{ $q['Tipo'] }}@if($q['Categoria'])<span class="pp-small pp-muted" style="display:block">{{ $q['Categoria'] }}</span>@endif</td>
										<td class="pp-hide-sm">{{ $q['Prioridad'] }}</td>
										<td><span class="pp-tag" style="--c: {{ $S::COLOR_ESTADO_TAREA[$q['estado']] ?? '#566577' }}">{{ $q['estado'] }}</span>
											@if ($q['TareaID'])<span class="pp-small pp-muted pp-mono" style="display:block">{{ $q['TareaID'] }}</span>@endif</td>
									</tr>
								@endforeach
							</tbody>
						</table></div>
					</section>
				@endif

				<section class="eg-card pp-card" id="comentarios">
					<h3><i class="fas fa-comments"></i> Comentarios <span class="pp-muted pp-small">{{ $notas->count() }}</span></h3>
					@if ($edita)
						<form method="POST" action="{{ route('tic.pti.proyectos.comentar', $p->TIPR_ID) }}" class="pp-form" style="margin-bottom:14px">
							@csrf
							<div class="pp-full"><label for="cTexto">Nuevo comentario</label><textarea id="cTexto" name="texto" rows="3" maxlength="2000" required placeholder="Avance, decisión o bloqueo…"></textarea></div>
							<div>
								<label for="cTarea">Sobre</label>
								<select id="cTarea" name="tarea"><option value="">El proyecto</option>@foreach ($tareas as $t)<option value="{{ $t->TIPT_ID }}">{{ $t->codigo }} · {{ \Illuminate\Support\Str::limit($t->TIPT_NOMBRE, 60) }}</option>@endforeach</select>
							</div>
							<div style="display:flex;align-items:flex-end;gap:10px;justify-content:space-between;flex-wrap:wrap">
								<label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" name="interna" value="1" style="width:auto"> Nota interna</label>
								<button type="submit" class="eg-btn eg-btn--area"><i class="fas fa-paper-plane"></i> Comentar</button>
							</div>
						</form>
					@endif
					@php($tareaCod = $tareas->pluck('codigo', 'TIPT_ID'))
					@forelse ($notas as $n)
						<article class="pp-note {{ $n->TIPN_PUBLICO ? '' : 'is-int' }} {{ $n->TIPN_EVENTO ? 'is-evt' : '' }}">
							<header><b>{{ $n->TIPN_AUTORNOMBRE ?: 'Sistema' }}</b><span>{{ $n->TIPN_FECHACREADO?->format('d/m/Y H:i') }}</span>
								@if ($n->TIPT_ID)<span class="pp-tag pp-tag--mu">{{ $tareaCod[$n->TIPT_ID] ?? 'Tarea' }}</span>@endif
								@unless ($n->TIPN_PUBLICO)<span class="pp-tag pp-tag--mu">Interna</span>@endunless
								@if ($n->TIPN_EVENTO === 'reprogramacion')<span class="pp-tag pp-tag--warn">Reprogramación</span>@endif</header>
							<p>{{ $n->TIPN_TEXTO }}</p>
						</article>
					@empty
						<div class="pp-empty">Sin comentarios todavía.</div>
					@endforelse
				</section>
			</div>

			<aside class="pp-show__side">
				@if ($dev)
					<section class="eg-card pp-card">
						<h3><i class="fas fa-gauge-high"></i> Horas y riesgo <span class="pp-sp"></span>
							@if ($dev['riesgo'])<span class="pp-tag pp-tag--{{ $riesgoTone[$dev['riesgo']] ?? 'ok' }}">{{ $dev['riesgo'] }}</span>@elseif($dev['activo'])<span class="pp-tag pp-tag--ok">En camino</span>@endif</h3>
						@php($pct = $dev['pctHoras'])
						<div class="pp-bar {{ $pct !== null && $pct > 100 ? 'pp-bar--b' : ($pct !== null && $pct >= 80 ? 'pp-bar--w' : '') }}"><span class="pp-bar__t"><i style="--w: {{ min(100, $pct ?? 0) }}%"></i></span><em>{{ $pct !== null ? $pct.' %' : '—' }}</em></div>
						<div class="pp-tec" style="margin-top:10px;border-top-width:1px">
							<div><span>Horas estimadas</span><b>{{ $T::num($dev['horasEst']) }} h</b></div>
							<div><span>Horas reales (automáticas)</span><b>{{ $T::num($dev['horasReal']) }} h</b></div>
							@if ($costos && isset($dev['costoEst']))
								<div><span>Costo estimado</span><b>{{ $T::dinero($dev['costoEst']) }}</b></div>
								<div><span>Costo real</span><b>{{ $T::dinero($dev['costoReal']) }}</b></div>
								<div><span>Desviación</span><b class="{{ ($dev['desviacion'] ?? 0) > 0 ? 'pp-bad' : '' }}">{{ $dev['desviacion'] !== null ? $dev['desviacion'].' %' : '—' }}</b></div>
							@endif
						</div>
						@if ($dev['porTec'])
							<div class="pp-small pp-muted" style="margin:12px 0 4px;font-weight:700">Por persona (reales / estimadas)</div>
							@foreach ($dev['porTec'] as $x)
								@php($w = $x['horasEst'] > 0 ? min(100, $x['horasReal'] / $x['horasEst'] * 100) : ($x['horasReal'] > 0 ? 100 : 0))
								<div class="pp-hb"><div class="pp-hb__l"><b>{{ $x['nombre'] }}</b><span>{{ $T::num($x['horasReal']) }} / {{ $T::num($x['horasEst']) }} h</span></div>
									<div class="pp-hb__t"><i style="width: {{ $w }}%; background: {{ $x['horasReal'] > $x['horasEst'] && $x['horasEst'] > 0 ? 'var(--pp-bad)' : 'var(--c)' }}"></i></div></div>
							@endforeach
						@endif
						<p class="pp-small pp-muted" style="margin:8px 0 0">Las horas reales se calculan solas con las fechas de las tareas y el tiempo libre de soporte. <a href="{{ route('tic.pti.desarrollo') }}">Ver Desarrollo</a></p>
					</section>
				@endif

				@if ($roi)
					<section class="eg-card pp-card">
						<h3><i class="fas fa-sack-dollar"></i> Retorno</h3>
						<div class="pp-roi__head"><span class="pp-tag" style="--c: {{ $S::COLOR_DECISION[$roi['decision']] ?? '#566577' }}">{{ $roi['decision'] }}</span></div>
						<p style="margin:0 0 10px;font-size:13px">{{ $roi['estado'] }}</p>
						<div class="pp-tec" style="border-top-width:1px">
							<div><span>Horas del equipo ({{ $roi['baseHoras'] }})</span><b>{{ $T::dinero($roi['costoHoras']) }}</b></div>
							<div><span>Costo directo</span><b>{{ $T::dinero($roi['costoDirecto']) }}</b></div>
							<div><span>Inversión</span><b>{{ $T::dinero($roi['inversion']) }}</b></div>
							<div><span>Beneficio mensual</span><b>{{ $T::dinero($roi['beneficioMensual']) }}</b></div>
							<div><span>Costo recurrente mensual</span><b>{{ $T::dinero($roi['costoMensual']) }}</b></div>
							<div><span>Se recupera en</span><b>{{ $roi['meses'] !== null ? $T::num($roi['meses']).' meses' : '—' }}</b></div>
						</div>
						<div class="pp-roi__h">@foreach ($roi['roi'] as $h => $val)<span class="{{ $h == $roi['horizonte'] ? 'is-on' : '' }}">ROI {{ $h }} m: {{ $val !== null ? $T::num($val).' %' : '—' }}</span>@endforeach</div>
					</section>
				@endif

				@if ($admin)
					<section class="eg-card pp-card">
						<h3><i class="fas fa-shield-halved"></i> Administración</h3>
						<form method="POST" action="{{ route('tic.pti.proyectos.destroy', $p->TIPR_ID) }}" onsubmit="return confirm('¿Eliminar el proyecto {{ $p->codigo }} con sus {{ $tareas->count() }} tareas, comentarios y requerimientos?');">
							@csrf @method('DELETE')
							<button type="submit" class="eg-btn pp-btn--bad"><i class="fas fa-trash"></i> Eliminar proyecto</button>
						</form>
					</section>
				@endif
			</aside>
		</div>

		@include('tic::pti-proyectos._tarea-dialogo')
	</div>
@endsection

@push('scripts')
<script>
window.ppTareas = @json($tareas->mapWithKeys(fn ($t) => [$t->TIPT_ID => $C::json($t, $horasTarea, $nombres)]));
</script>
@endpush
