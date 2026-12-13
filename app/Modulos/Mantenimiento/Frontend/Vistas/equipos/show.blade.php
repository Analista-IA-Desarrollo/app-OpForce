{{-- Mantenimiento · Hoja de vida del equipo: datos, plan con semáforo, OT con costos, lecturas, repuestos, documentos e indicadores --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$e->ACFI_CODIGO)
@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $e->ACFI_CODIGO }} <span class="cp-h-sub">Hoja de vida</span></span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('mtto.equipos.pdf', $e->ACFI_ID) }}" target="_blank"><i class="fas fa-file-pdf"></i> Imprimir</a>
			@if ($gestiona)
				<a class="btn btn-default" href="{{ route('mtto.equipos.edit', $e->ACFI_ID) }}"><i class="fas fa-pen"></i> Editar</a>
				<a class="btn btn-primary" href="{{ route('mtto.ordenes.create', ['equipo' => $e->ACFI_ID]) }}"><i class="fas fa-wrench"></i> Nueva OT</a>
			@endif
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')
@include('nucleo.ui.lib.chartjs')

@section('section')
@php
	$st = $semaforo ? ($ESTADOS[$semaforo->estado] ?? null) : null;
	$op = $OPERATIVOS[$e->ACFI_ESTADOOPERATIVO ?? 'OPERATIVO'] ?? $OPERATIVOS['OPERATIVO'];
	$und = ['HORAS' => 'h', 'KM' => 'km'][$e->MEDIDOR] ?? '';
	$n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.');
@endphp
<div class="col-xs-12 mt">
	<div class="mt-hv">
		<div class="mt-col">
			<section class="eg-card mt-hero" style="--s: {{ $st['color'] ?? 'var(--border-2)' }};">
				<span class="mt-hero__ico"><i class="{{ $e->MTTI_ICONO ?: 'fas fa-gear' }}"></i></span>
				<div style="min-width:0">
					<span class="mt-eq__code">{{ $e->MTTI_NOMBRE ?: Str::title(Str::lower($e->ACGR_DESCRIPCION)) }}</span>
					<h2>{{ $e->ACFI_DESCRIPCION }}</h2>
					<p>
						@if ($st)<span class="mt-st {{ $st['clase'] }}"><i class="{{ $st['icon'] }}"></i> Plan: {{ $st['label'] }}</span>@endif
						<span class="mt-op" style="--s: {{ $op['color'] }}; margin-left:6px"><i class="{{ $op['icon'] }}"></i> {{ $op['label'] }}</span>
						@if (trim($e->ACFI_MARCA.' '.$e->ACFI_MODELO)) · {{ trim($e->ACFI_MARCA.' '.$e->ACFI_MODELO) }}@endif
						@if ($e->ACFI_SERIAL) · S/N {{ $e->ACFI_SERIAL }}@endif
						@if ($e->PADRE_CODIGO) · de <a href="{{ route('mtto.equipos.show', $e->ACFI_PADRE_ID) }}">{{ $e->PADRE_CODIGO }} {{ Str::limit($e->PADRE_DESCRIPCION, 30) }}</a>@endif
					</p>
				</div>
				@if ($und)
					<div class="mt-hero__lect">
						<small>{{ $e->MEDIDOR === 'KM' ? 'Odómetro' : 'Horómetro' }}</small>
						<b>{{ $e->ACFI_LECTURAACTUAL !== null ? $n($e->ACFI_LECTURAACTUAL).' '.$und : '—' }}</b>
						<small>{{ $e->ACFI_FECHALECTURA ? \Carbon\Carbon::parse($e->ACFI_FECHALECTURA)->diffForHumans() : 'sin lecturas' }}</small>
					</div>
				@endif
			</section>

			{{-- Plan con semáforo --}}
			<section class="eg-card" id="plan">
				<h3 class="mt-h"><i class="fas fa-calendar-check"></i> Plan de mantenimiento
					@if ($configura)<button type="button" class="mt-btn mt-btn--sm" style="margin-left:auto" data-mt-dlg="dlgPlan" data-reset data-titulo="Agregar rutina" data-action="{{ route('mtto.planes.store', $e->ACFI_ID) }}" data-method="POST" data-json='{"MTPL_TIPO":"PREVENTIVO","MTPL_PRIORIDAD":"MEDIA"}'><i class="fas fa-plus"></i> Agregar rutina</button>@endif
				</h3>
				@if ($planes->isEmpty())
					<div class="mt-empty"><i class="fas fa-book"></i>Este equipo aún no tiene plan.@if (! $e->MTTI_ID) Asígnele un tipo en <a href="{{ route('mtto.equipos.edit', $e->ACFI_ID) }}">Editar</a> para cargar el plan típico.@endif</div>
				@else
					<div class="mt-scroll">
					<table class="mt-plan">
						<thead><tr><th>Rutina</th><th>Último</th><th>Próximo</th><th>Estado</th><th></th></tr></thead>
						<tbody>
						@foreach ($planes as $p)
							@php($ps = $ESTADOS[$p->MTPR_ESTADO ?? 'SIN DATOS'] ?? $ESTADOS['SIN DATOS'])
							<tr class="{{ $p->MTPL_ACTIVO ? '' : 'is-off' }}">
								<td><b>{{ $p->MTPL_NOMBRE }}</b><div class="mt-chips" style="margin-top:3px"><span class="mt-chip"><i class="fas fa-rotate"></i>{{ $p->intervalo }}</span>@if ($p->MTPL_TIPO !== 'PREVENTIVO')<span class="mt-chip {{ $p->MTPL_TIPO === 'LEGAL' ? 'mt-chip--legal' : 'mt-chip--insp' }}">{{ $p->MTPL_TIPO === 'LEGAL' ? 'Legal' : 'Inspección' }}</span>@endif @if (! $p->MTPL_ACTIVO)<span class="mt-chip">Desactivada</span>@endif</div></td>
								<td class="mt-muted" style="font-size:12.5px;white-space:nowrap">{{ $p->MTPR_ULTIMAFECHA ? \Carbon\Carbon::parse($p->MTPR_ULTIMAFECHA)->format('d/m/Y') : '—' }}@if ($und && $p->MTPR_ULTIMALECTURA !== null)<br>{{ $n($p->MTPR_ULTIMALECTURA) }} {{ $und }}@endif</td>
								<td style="font-size:12.5px;white-space:nowrap">{{ $p->MTPR_PROXIMAFECHA ? \Carbon\Carbon::parse($p->MTPR_PROXIMAFECHA)->format('d/m/Y') : '—' }}@if ($p->MTPR_ESTIMADA) <small class="mt-muted">(estimado)</small>@endif @if ($und && $p->MTPR_PROXIMALECTURA !== null)<br>{{ $n($p->MTPR_PROXIMALECTURA) }} {{ $und }}@endif</td>
								<td style="min-width:150px">
									@if ($p->MTPL_ACTIVO)
										<span class="mt-st {{ $ps['clase'] }}"><i class="{{ $ps['icon'] }}"></i> {{ $ps['label'] }}</span>
										<div style="font-size:11.5px;color:var(--muted);margin-top:3px">{{ $p->falta_txt }}</div>
										<div class="mt-bar {{ $ps['clase'] }}" style="--s: {{ $ps['color'] }}; --p: {{ min(100, (float) $p->MTPR_PORCENTAJE) }}%"><span></span></div>
									@endif
								</td>
								<td class="mt-plan__acc">
									@if ($p->ORTR_ID)<a class="mt-btn mt-btn--sm" href="{{ route('mtto.ordenes.show', $p->ORTR_ID) }}"><i class="fas fa-screwdriver-wrench"></i> OT</a>@endif
									@php($sol = $p->MTPR_ID ? ($solicitudes[$p->MTPR_ID] ?? null) : null)
									@if ($sol && $sol->abierta)
										<a class="mt-sol" style="--s: {{ $sol->color }}" href="{{ route('mtto.requerimientos.index') }}#req-{{ $p->MTPR_ID }}" title="Pedido a compras por {{ $sol->por }} el {{ $sol->fecha->format('d/m/Y') }}"><i class="{{ $sol->icon }}"></i> {{ $sol->codigo }} · {{ $sol->label }}</a>
									@elseif ($conCompras && $configura && $p->MTPL_ACTIVO && in_array($p->MTPR_ESTADO, ['VENCIDO', 'PROXIMO'], true))
										<a class="mt-btn mt-btn--sm mt-btn--pri" href="{{ route('mtto.requerimientos.solicitar', $p->MTPR_ID) }}" title="Abre la solicitud de compra ya llena con los repuestos y el detalle"><i class="fas fa-cart-plus"></i> Pedir a compras</a>
									@endif
									@if ($configura)
										<button type="button" class="mt-iconbtn" title="Editar intervalo y tareas" data-mt-dlg="dlgPlan" data-titulo="Editar rutina" data-action="{{ route('mtto.planes.update', $p->MTPL_ID) }}" data-method="PUT"
											data-json="{{ json_encode(['MTPL_NOMBRE' => $p->MTPL_NOMBRE, 'MTPL_TIPO' => $p->MTPL_TIPO, 'MTPL_PRIORIDAD' => $p->MTPL_PRIORIDAD, 'MTPL_CADAHORAS' => $p->MTPL_CADAHORAS, 'MTPL_CADAKM' => $p->MTPL_CADAKM, 'MTPL_CADADIAS' => $p->MTPL_CADADIAS, 'MTPL_AVISOHORAS' => $p->MTPL_AVISOHORAS, 'MTPL_AVISOKM' => $p->MTPL_AVISOKM, 'MTPL_AVISODIAS' => $p->MTPL_AVISODIAS, 'MTPL_DURACIONHORAS' => $p->MTPL_DURACIONHORAS, 'MTPL_COSTOESTIMADO' => $p->MTPL_COSTOESTIMADO, 'MTPL_TAREAS' => $p->tareas, 'MTPL_REPUESTOS' => $p->repuestos, 'MTPL_DESCRIPCION' => $p->MTPL_DESCRIPCION]) }}"><i class="fas fa-pen"></i></button>
										<button type="button" class="mt-iconbtn" title="Corregir el último" data-mt-dlg="dlgUltimo" data-titulo="{{ $p->MTPL_NOMBRE }}" data-action="{{ route('mtto.planes.ultimo', $p->MTPL_ID) }}" data-json="{{ json_encode(['fecha' => $p->MTPR_ULTIMAFECHA ? substr($p->MTPR_ULTIMAFECHA, 0, 10) : null, 'lectura' => $p->MTPR_ULTIMALECTURA]) }}"><i class="fas fa-clock-rotate-left"></i></button>
										<form method="post" action="{{ route('mtto.planes.activo', $p->MTPL_ID) }}" style="display:inline">@csrf<button class="mt-iconbtn {{ $p->MTPL_ACTIVO ? 'mt-iconbtn--bad' : '' }}" title="{{ $p->MTPL_ACTIVO ? 'Desactivar' : 'Activar' }}"><i class="fas fa-{{ $p->MTPL_ACTIVO ? 'power-off' : 'rotate-left' }}"></i></button></form>
									@endif
								</td>
							</tr>
						@endforeach
						</tbody>
					</table>
					</div>
				@endif
			</section>

			{{-- Historial de órdenes --}}
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-clock-rotate-left"></i> Órdenes de trabajo <small>{{ $ots->count() }} · $ {{ $n($indicadores['costo']) }}</small></h3>
				@if ($ots->isEmpty())
					<div class="mt-empty"><i class="fas fa-screwdriver-wrench"></i>Sin órdenes todavía.</div>
				@else
					<div class="mt-scroll">
					<table class="mt-tabla">
						<thead><tr><th>OT</th><th>Tipo</th><th>Trabajo</th><th>Fecha</th><th>Estado</th><th class="num">Costo</th></tr></thead>
						<tbody>
							@foreach ($ots as $o)
								@php($t = $TIPOS_OT[$o->ORTR_TIPO ?? 'CORRECTIVO'] ?? $TIPOS_OT['CORRECTIVO'])
								<tr>
									<td><a href="{{ route('mtto.ordenes.show', $o->ORTR_ID) }}"><b>{{ str_pad($o->ORTR_ID, 6, '0', STR_PAD_LEFT) }}</b></a></td>
									<td><span style="color: {{ $t['color'] }}; font-weight:700; white-space:nowrap"><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}</span></td>
									<td>{{ $o->MTPL_NOMBRE ?: Str::limit($o->ORTR_DESCRIPCION, 70) }}@if ($o->ORTR_FALLA)<br><small class="mt-muted">Falla: {{ Str::limit($o->ORTR_FALLA, 80) }}</small>@endif</td>
									<td style="white-space:nowrap">{{ \Carbon\Carbon::parse($o->ORTR_FECHACIERRE ?: $o->ORTR_FECHAESTIMADA)->format('d/m/Y') }}</td>
									<td>{{ ['pendiente' => 'Pendiente', 'ejecucion' => 'En ejecución', 'cerrada' => 'Cerrada'][$o->etapa] }}</td>
									<td class="num">$ {{ $n($o->costo) }}</td>
								</tr>
							@endforeach
						</tbody>
					</table>
					</div>
				@endif
			</section>

			@if ($und)
				<section class="eg-card">
					<h3 class="mt-h"><i class="fas fa-chart-line"></i> Uso ({{ $e->MEDIDOR === 'KM' ? 'odómetro' : 'horómetro' }}) <small>{{ $lecturas->count() }} lecturas</small></h3>
					@if ($lecturas->count() > 1)
						<div class="mt-chart"><canvas id="mtGraf" aria-label="Gráfica de lecturas"></canvas></div>
					@else
						<div class="mt-empty"><i class="fas fa-gauge"></i>Aún no hay suficientes lecturas para graficar. Entran solas desde la operación o con «Registrar lectura».</div>
					@endif
				</section>
			@endif

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-boxes-stacked"></i> Repuestos usados</h3>
				@if ($repuestos->isEmpty())
					<div class="mt-empty"><i class="fas fa-box-open"></i>Sin repuestos registrados.</div>
				@else
					<div class="mt-scroll"><table class="mt-tabla">
						<thead><tr><th>Repuesto</th><th class="num">Cantidad</th><th class="num">Veces</th><th>Último</th><th class="num">Valor</th></tr></thead>
						<tbody>@foreach ($repuestos as $r)<tr><td>{{ $r->MAIN_DESCRIPCION }}</td><td class="num">{{ $n($r->cantidad) }} {{ $r->MAIN_UNIDADMEDIDA }}</td><td class="num">{{ $r->veces }}</td><td>{{ $r->ultima ? \Carbon\Carbon::parse($r->ultima)->format('d/m/Y') : '—' }}</td><td class="num">$ {{ $n($r->valor) }}</td></tr>@endforeach</tbody>
					</table></div>
				@endif
			</section>
		</div>

		<aside class="mt-col">
			@if ($gestiona)
				<section class="eg-card">
					<div style="display:grid;gap:8px">
						@if ($und)<button type="button" class="mt-btn mt-btn--pri mt-btn--block" data-mt-dlg="dlgLectura"><i class="fas fa-gauge"></i> Registrar lectura</button>@endif
						<a class="mt-btn mt-btn--block" href="{{ route('mtto.ordenes.create', ['equipo' => $e->ACFI_ID]) }}"><i class="fas fa-wrench"></i> Reportar daño (OT correctiva)</a>
						@if ($e->MTTI_CLAVE === 'embarcacion' || $hijos->count())<a class="mt-btn mt-btn--block" href="{{ route('mtto.equipos.create', ['padre' => $e->ACFI_ID]) }}"><i class="fas fa-gear"></i> Agregar motor o equipo</a>@endif
					</div>
					<div class="mt-sec" style="margin-top:14px"><i class="fas fa-power-off"></i> Estado operativo</div>
					<form method="post" action="{{ route('mtto.equipos.estado', $e->ACFI_ID) }}" class="mt-estados">
						@csrf
						@foreach ($OPERATIVOS as $k => $o)
							<button name="estado" value="{{ $k }}" class="{{ ($e->ACFI_ESTADOOPERATIVO ?? 'OPERATIVO') === $k ? 'is-on' : '' }}" style="--s: {{ $o['color'] }}"><i class="{{ $o['icon'] }}"></i>{{ $o['label'] }}</button>
						@endforeach
					</form>
				</section>
			@endif

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-chart-simple"></i> Indicadores</h3>
				<div class="mt-ind">
					<div><small>Costo acumulado</small><b>$ {{ $n($indicadores['costo']) }}</b></div>
					<div><small>Costo por {{ $und ?: 'uso' }}</small><b>{{ $indicadores['costoUso'] !== null ? '$ '.$n($indicadores['costoUso']) : '—' }}</b></div>
					<div><small>Disponibilidad (12 meses)</small><b>{{ $n($indicadores['disponibilidad'], 1) }} %</b></div>
					<div><small>Fallas · MTTR</small><b>{{ $indicadores['fallas'] }}</b> <small style="display:inline">· {{ $indicadores['mttr'] !== null ? $n($indicadores['mttr'], 1).' h' : '—' }}</small></div>
				</div>
				@if ($indicadores['vida'])
					@php($vp = $indicadores['vida']['pct'])
					<div class="mt-vida"><small class="mt-muted" style="font-weight:600;font-size:11.5px">Vida útil consumida · {{ $indicadores['vida']['txt'] }}</small>
						<div class="mt-bar" style="--s: {{ $vp >= 100 ? 'var(--danger)' : ($vp >= 80 ? 'var(--warning)' : 'var(--success)') }}; --p: {{ min(100, $vp) }}%; height:8px; margin-top:4px"><span></span></div></div>
				@endif
			</section>

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-circle-info"></i> Datos</h3>
				<dl class="mt-dl">
					<dt>Grupo</dt><dd>{{ Str::title(Str::lower($e->ACGR_DESCRIPCION)) ?: '—' }}</dd>
					<dt>Ubicación</dt><dd>{{ $e->ACLO_DESCRIPCION ?: '—' }}</dd>
					<dt>Responsable{{ count($responsables) > 1 ? 's' : '' }}</dt>
					<dd>
						@forelse ($responsables as $r)<span class="mt-chip" style="margin:0 4px 4px 0" title="{{ $r['por_grupo'] ? 'Responsable de todo el grupo' : 'Responsable de este equipo' }}"><i class="fas fa-{{ $r['por_grupo'] ? 'layer-group' : 'user' }}"></i>{{ $r['nombre'] }}</span>@empty{{ $e->TERC_NOMBRE ?: '—' }}@endforelse
						@if ($configura && Route::has('mtto.responsables.index'))<a class="mt-link" style="display:block;margin-top:2px" href="{{ route('mtto.responsables.index', ['equipo' => $e->ACFI_ID]) }}"><i class="fas fa-user-plus"></i> Asignar responsables</a>@endif
					</dd>
					<dt>Compra</dt><dd>{{ $e->ACFI_FECHACOMPRA ? \Carbon\Carbon::parse($e->ACFI_FECHACOMPRA)->format('d/m/Y') : '—' }}</dd>
					@foreach ($alias as $a)<dt>En la operación</dt><dd>{{ Str::title(Str::lower($a->MTAL_ORIGEN)) }} {{ $a->MTAL_VALOR }}</dd>@endforeach
					@foreach ($specs as $s)<dt>{{ $s['etiqueta'] }}</dt><dd>{{ $s['valor'] }}</dd>@endforeach
				</dl>
				<p style="margin:12px 0 0"><a class="mt-link" href="{{ url('cnfg-activosfijos/activosfichas/'.$e->ACFI_ID) }}">Ver también en Activos <i class="fas fa-arrow-right"></i></a></p>
			</section>

			@if ($hijos->count())
				<section class="eg-card">
					<h3 class="mt-h"><i class="fas fa-sitemap"></i> Equipos de esta {{ $e->MTTI_CLAVE === 'embarcacion' ? 'embarcación' : 'unidad' }}</h3>
					@foreach ($hijos as $h)
						@php($hs = isset($semHijos[$h->ACFI_ID]) ? $ESTADOS[$semHijos[$h->ACFI_ID]->estado] : null)
						<a class="mt-row {{ $hs['clase'] ?? '' }}" href="{{ route('mtto.equipos.show', $h->ACFI_ID) }}">
							<span class="mt-row__ico"><i class="{{ $h->MTTI_ICONO ?: 'fas fa-gear' }}"></i></span>
							<span class="mt-row__tit"><em>{{ $h->ACFI_CODIGO }}</em>{{ $h->ACFI_DESCRIPCION }}</span>
							<span class="mt-row__der">{{ $hs['label'] ?? '' }}</span>
							<span class="mt-row__sub">{{ $semHijos[$h->ACFI_ID]->falta ?? $h->MTTI_NOMBRE }}</span>
						</a>
					@endforeach
				</section>
			@endif

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-file-shield"></i> Documentos</h3>
				@forelse ($documentos as $d)
					@php($dv = $d->ACFD_FECHAVENCIMIENTO ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($d->ACFD_FECHAVENCIMIENTO), false) : null)
					<div class="mt-row {{ $dv === null ? 'is-sindatos' : ($dv < 0 ? 'is-vencido' : ($dv <= 30 ? 'is-proximo' : 'is-aldia')) }}">
						<span class="mt-row__ico"><i class="fas fa-file-lines"></i></span>
						<span class="mt-row__tit">{{ $d->DOCU_TIPO ?: 'Documento' }}</span>
						<span class="mt-row__der">{{ $dv === null ? '' : ($dv < 0 ? 'Vencido' : ($dv <= 30 ? 'Vence pronto' : 'Vigente')) }}</span>
						<span class="mt-row__sub">{{ $d->ACFD_FECHAVENCIMIENTO ? 'Vence '.\Carbon\Carbon::parse($d->ACFD_FECHAVENCIMIENTO)->format('d/m/Y') : 'Sin vencimiento' }}</span>
					</div>
				@empty
					<div class="mt-empty" style="padding:12px"><i class="fas fa-file-circle-plus"></i>Sin documentos. Se cargan en <a href="{{ url('cnfg-activosfijos/activosfichas/'.$e->ACFI_ID) }}">Activos</a> (SOAT, técnico-mecánica, matrícula).</div>
				@endforelse
			</section>

			@if ($und)
				<section class="eg-card">
					<h3 class="mt-h"><i class="fas fa-gauge"></i> Últimas lecturas <a class="mt-link" href="{{ route('mtto.lecturas.index', ['equipo' => $e->ACFI_ID]) }}">Todas <i class="fas fa-arrow-right"></i></a></h3>
					@forelse ($ultLecturas as $l)
						<div class="mt-row {{ $l->MTLE_ESTADO === 'VALIDA' ? '' : 'is-proximo' }}" style="padding:7px 2px">
							<span class="mt-row__ico" style="width:30px;height:30px;font-size:12px"><i class="fas fa-{{ ['FLUVIAL' => 'ship', 'TANQUEO' => 'gas-pump', 'PREOPERACIONAL' => 'route', 'APUNTAMIENTO' => 'tractor', 'CHECKLIST' => 'clipboard-check', 'OT' => 'screwdriver-wrench'][$l->MTLE_ORIGEN] ?? 'hand' }}"></i></span>
							<span class="mt-row__tit">{{ $n($l->MTLE_VALOR, 1) }} {{ $und }}</span>
							<span class="mt-row__der" style="font-weight:600">{{ \Carbon\Carbon::parse($l->MTLE_FECHA)->format('d/m/Y') }}</span>
							<span class="mt-row__sub">{{ Str::title(Str::lower($l->MTLE_ORIGEN)) }}@if ($l->MTLE_ESTADO !== 'VALIDA') · {{ Str::lower($l->MTLE_ESTADO) }}@endif</span>
						</div>
					@empty
						<p class="mt-muted" style="margin:0;font-size:12.5px">Sin lecturas.</p>
					@endforelse
				</section>
			@endif
		</aside>
	</div>
</div>

@if ($configura)
	@include('mantenimiento::partials.dlg-plan')
	@if ($und)@include('mantenimiento::partials.dlg-lectura', ['equipo' => $e])@endif
	<dialog class="mt-dlg" id="dlgUltimo">
		<form method="post" action="#" data-mt-once>
			@csrf
			<header><i class="fas fa-clock-rotate-left"></i><h3 data-mt-dlg-titulo>Último mantenimiento</h3><button type="button" class="mt-iconbtn" data-mt-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></header>
			<div class="mt-dlg__body">
				<p class="mt-muted" style="margin-top:0;font-size:12.5px">Corrija cuándo se hizo por última vez si se hizo sin orden en el sistema. El conteo empieza desde aquí.</p>
				<div class="mt-campos">
					<label class="mt-campo"><span>Fecha <b>*</b></span><input class="mt-in" type="date" name="fecha" required max="{{ now()->toDateString() }}"></label>
					@if ($und)<label class="mt-campo"><span>Lectura</span><span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" name="lectura"><em>{{ $und }}</em></span></label>@endif
				</div>
			</div>
			<footer><button type="button" class="mt-btn" data-mt-cerrar>Cancelar</button><button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar</button></footer>
		</form>
	</dialog>
@endif
@endsection

@push('scripts')
@if ($und && $lecturas->count() > 1)
<script>
(function () {
	var el = document.getElementById('mtGraf'); if (!el || !window.Chart) return;
	var datos = {!! json_encode($lecturas->map(fn ($l) => ['x' => substr($l->MTLE_FECHA, 0, 10), 'y' => (float) $l->MTLE_VALOR])->values()) !!};
	var css = getComputedStyle(el), area = css.getPropertyValue('--area').trim() || '#a4501f', muted = css.getPropertyValue('--muted').trim(), borde = css.getPropertyValue('--border').trim();
	new Chart(el, {
		type: 'line',
		data: { labels: datos.map(function (d) { return d.x.split('-').reverse().slice(0, 2).join('/') + '/' + d.x.slice(2, 4); }), datasets: [{ label: '{{ $und }}', data: datos.map(function (d) { return d.y; }), borderColor: area, backgroundColor: area + '22', fill: true, tension: .25, pointRadius: datos.length > 60 ? 0 : 2, borderWidth: 2 }] },
		options: { responsive: true, maintainAspectRatio: false, animation: { duration: 600 }, plugins: { datalabels: { display: false }, legend: { display: false }, tooltip: { callbacks: { label: function (c) { return MT.num(c.parsed.y) + ' {{ $und }}'; } } } },
			scales: { x: { ticks: { color: muted, maxTicksLimit: 8, autoSkip: true }, grid: { display: false } }, y: { ticks: { color: muted, callback: function (v) { return MT.num(v); } }, grid: { color: borde } } } }
	});
})();
</script>
@endif
@endpush
