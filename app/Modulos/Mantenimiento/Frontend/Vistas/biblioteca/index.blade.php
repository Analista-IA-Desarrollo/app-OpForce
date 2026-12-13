{{-- Mantenimiento · Biblioteca de planes: tipos de equipo y sus rutinas típicas (editables) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Biblioteca de planes')
@section('page_heading')
	<div class="row">
		<span id="titulo">Biblioteca de planes</span>
		<span id="btns-top" class="pull-right">
			<button type="button" class="btn btn-default" data-mt-dlg="dlgTipo" data-reset data-titulo="Nuevo tipo de equipo" data-action="{{ route('mtto.biblioteca.tipos.store') }}" data-method="POST" data-json='{"MTTI_MEDIDOR":"HORAS","MTTI_ICONO":"fas fa-gear","MTTI_ACTIVO":1}'><i class="fas fa-plus"></i> Nuevo tipo</button>
		</span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
<div class="col-xs-12 mt">
	<div class="mt-aviso mt-aviso--info"><i class="fas fa-circle-info"></i><div><b>Valores típicos de fabricante.</b> Son un punto de partida: ajústelos al manual de cada equipo y a su uso real (agua con sedimento, polvo, carga). Los equipos nuevos de un tipo nacen con estas rutinas; los que ya existen solo cambian si usa «Aplicar a los equipos».</div></div>
	<div class="mt-bib">
		<nav class="eg-card mt-bib__tipos" aria-label="Tipos de equipo">
			@foreach ($tipos->groupBy(fn ($t) => $t->ACGR_DESCRIPCION ?: 'OTROS') as $g => $ts)
				<div class="mt-tgrupo" style="margin:10px 6px 4px">{{ Str::title(Str::lower($g)) }}</div>
				@foreach ($ts as $t)
					<a class="mt-bib__tipo {{ $sel && $sel->MTTI_ID === $t->MTTI_ID ? 'is-on' : '' }} {{ $t->MTTI_ACTIVO ? '' : 'is-off' }}" href="{{ route('mtto.biblioteca.index', ['tipo' => $t->MTTI_ID]) }}">
						<i class="{{ $t->MTTI_ICONO ?: 'fas fa-gear' }}"></i><span>{{ $t->MTTI_NOMBRE }}</span><em>{{ $equiposPorTipo[$t->MTTI_ID] ?? 0 }}</em>
					</a>
				@endforeach
			@endforeach
		</nav>

		@if ($sel)
			<div class="mt-col">
				<section class="eg-card mt-hero" style="--s: var(--area); grid-template-columns: 56px minmax(0,1fr) auto;">
					<span class="mt-hero__ico" style="width:56px;height:56px;font-size:24px"><i class="{{ $sel->MTTI_ICONO ?: 'fas fa-gear' }}"></i></span>
					<div style="min-width:0">
						<span class="mt-eq__code">{{ Str::title(Str::lower($sel->ACGR_DESCRIPCION ?: 'Sin grupo')) }} · código {{ $sel->MTTI_PREFIJO }}-01 · {{ ['HORAS' => 'por horas', 'KM' => 'por km', 'NINGUNO' => 'por fecha'][$sel->MTTI_MEDIDOR] ?? '' }}@if ($sel->MTTI_VIDAUTIL) · vida útil {{ $sel->MTTI_VIDAUTIL }} años @endif</span>
						<h2>{{ $sel->MTTI_NOMBRE }} @if (! $sel->MTTI_ACTIVO)<span class="mt-chip">Inactivo</span>@endif</h2>
						<p>{{ $sel->MTTI_DESCRIPCION }}</p>
					</div>
					<div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
						<a class="mt-btn mt-btn--sm" href="{{ route('mtto.equipos.index', ['tipo' => $sel->MTTI_ID]) }}"><i class="fas fa-gears"></i> {{ $equiposPorTipo[$sel->MTTI_ID] ?? 0 }} equipos</a>
						<button type="button" class="mt-btn mt-btn--sm" data-mt-dlg="dlgTipo" data-titulo="Editar tipo" data-action="{{ route('mtto.biblioteca.tipos.update', $sel->MTTI_ID) }}" data-method="PUT"
							data-json="{{ json_encode(['MTTI_NOMBRE' => $sel->MTTI_NOMBRE, 'MTTI_DESCRIPCION' => $sel->MTTI_DESCRIPCION, 'ACGR_ID' => $sel->ACGR_ID, 'MTTI_MEDIDOR' => $sel->MTTI_MEDIDOR, 'MTTI_ICONO' => $sel->MTTI_ICONO, 'MTTI_PREFIJO' => $sel->MTTI_PREFIJO, 'MTTI_VIDAUTIL' => $sel->MTTI_VIDAUTIL, 'MTTI_VIDAUTILHORAS' => $sel->MTTI_VIDAUTILHORAS, 'MTTI_ACTIVO' => $sel->MTTI_ACTIVO ? 1 : 0]) }}"><i class="fas fa-pen"></i> Editar tipo</button>
					</div>
				</section>

				<section class="eg-card">
					<h3 class="mt-h"><i class="fas fa-list-check"></i> Rutinas <small>{{ $plantillas->where('MTPL_ACTIVO', true)->count() }} activas</small>
						<button type="button" class="mt-btn mt-btn--sm mt-btn--pri" style="margin-left:10px" data-mt-dlg="dlgPlan" data-reset data-titulo="Nueva rutina de {{ $sel->MTTI_NOMBRE }}" data-action="{{ route('mtto.biblioteca.planes.store', $sel->MTTI_ID) }}" data-method="POST" data-json='{"MTPL_TIPO":"PREVENTIVO","MTPL_PRIORIDAD":"MEDIA"}'><i class="fas fa-plus"></i> Rutina</button>
					</h3>
					@forelse ($plantillas as $p)
						<article class="mt-rut {{ $p->MTPL_ACTIVO ? '' : 'is-off' }}">
							<div class="mt-rut__top">
								<div style="min-width:0">
									<b>{{ $p->MTPL_NOMBRE }}</b>
									<div class="mt-chips">
										<span class="mt-chip"><i class="fas fa-rotate"></i>{{ $p->intervalo }}</span>
										@if ($p->MTPL_TIPO !== 'PREVENTIVO')<span class="mt-chip {{ $p->MTPL_TIPO === 'LEGAL' ? 'mt-chip--legal' : 'mt-chip--insp' }}">{{ $p->MTPL_TIPO === 'LEGAL' ? 'Legal' : 'Inspección' }}</span>@endif
										@if ($p->MTPL_PRIORIDAD === 'ALTA')<span class="mt-chip" style="color:var(--danger)">Prioridad alta</span>@endif
										@if ($p->MTPL_DURACIONHORAS)<span class="mt-chip"><i class="fas fa-stopwatch"></i>{{ rtrim(rtrim(number_format($p->MTPL_DURACIONHORAS, 1, ',', ''), '0'), ',') }} h</span>@endif
										<span class="mt-chip"><i class="fas fa-gears"></i>{{ $p->equipos }} equipos{{ $p->editadas ? ' · '.$p->editadas.' ajustadas' : '' }}</span>
										@if (! $p->MTPL_ACTIVO)<span class="mt-chip">Desactivada</span>@endif
									</div>
								</div>
								<div class="mt-rut__acc">
									<button type="button" class="mt-iconbtn" title="Editar" data-mt-dlg="dlgPlan" data-titulo="Editar rutina" data-action="{{ route('mtto.biblioteca.planes.update', $p->MTPL_ID) }}" data-method="PUT"
										data-json="{{ json_encode(['MTPL_NOMBRE' => $p->MTPL_NOMBRE, 'MTPL_TIPO' => $p->MTPL_TIPO, 'MTPL_PRIORIDAD' => $p->MTPL_PRIORIDAD, 'MTPL_CADAHORAS' => $p->MTPL_CADAHORAS, 'MTPL_CADAKM' => $p->MTPL_CADAKM, 'MTPL_CADADIAS' => $p->MTPL_CADADIAS, 'MTPL_AVISOHORAS' => $p->MTPL_AVISOHORAS, 'MTPL_AVISOKM' => $p->MTPL_AVISOKM, 'MTPL_AVISODIAS' => $p->MTPL_AVISODIAS, 'MTPL_DURACIONHORAS' => $p->MTPL_DURACIONHORAS, 'MTPL_COSTOESTIMADO' => $p->MTPL_COSTOESTIMADO, 'MTPL_TAREAS' => $p->tareas, 'MTPL_REPUESTOS' => $p->repuestos, 'MTPL_DESCRIPCION' => $p->MTPL_DESCRIPCION, 'aplicar' => 0]) }}"><i class="fas fa-pen"></i></button>
									<form method="post" action="{{ route('mtto.biblioteca.planes.aplicar', $p->MTPL_ID) }}" onsubmit="return confirm('¿Llevar esta rutina a los equipos de este tipo? Se crea donde falte y se actualiza donde nadie la ha ajustado.')">@csrf<button class="mt-iconbtn" title="Aplicar a los equipos de este tipo"><i class="fas fa-share-nodes"></i></button></form>
									<form method="post" action="{{ route('mtto.biblioteca.planes.activo', $p->MTPL_ID) }}">@csrf<button class="mt-iconbtn {{ $p->MTPL_ACTIVO ? 'mt-iconbtn--bad' : '' }}" title="{{ $p->MTPL_ACTIVO ? 'Desactivar' : 'Activar' }}"><i class="fas fa-{{ $p->MTPL_ACTIVO ? 'power-off' : 'rotate-left' }}"></i></button></form>
								</div>
							</div>
							@if ($p->tareas)<ul>@foreach ($p->tareas as $tarea)<li>{{ $tarea }}</li>@endforeach</ul>@endif
							@if ($p->repuestos)<ul class="mt-rut__reps" style="margin-top:8px">@foreach ($p->repuestos as $r)<li class="mt-chip"><i class="fas fa-box"></i>{{ $r['descripcion'] }} · {{ rtrim(rtrim(number_format((float) $r['cantidad'], 2, ',', ''), '0'), ',') }} {{ Str::lower($r['unidad']) }}</li>@endforeach</ul>@endif
						</article>
					@empty
						<div class="mt-empty"><i class="fas fa-book"></i>Este tipo aún no tiene rutinas.</div>
					@endforelse
				</section>
			</div>
		@endif
	</div>
</div>

@include('mantenimiento::partials.dlg-plan', ['extraPlan' => '<label class="mt-campo" style="flex-direction:row;align-items:center;gap:8px;margin-top:12px"><input type="checkbox" name="aplicar" value="1"> <span style="font-weight:600">Aplicar también a los equipos de este tipo (solo a las rutinas que nadie ha ajustado)</span></label>'])

<dialog class="mt-dlg" id="dlgTipo">
	<form method="post" action="#" data-mt-once>
		@csrf
		<input type="hidden" name="_method" value="POST" data-default="POST">
		<header><i class="fas fa-shapes"></i><h3 data-mt-dlg-titulo>Tipo de equipo</h3><button type="button" class="mt-iconbtn" data-mt-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></header>
		<div class="mt-dlg__body">
			<div class="mt-campos">
				<label class="mt-campo mt-campo--full"><span>Nombre <b>*</b></span><input class="mt-in" name="MTTI_NOMBRE" maxlength="100" required></label>
				<label class="mt-campo mt-campo--full"><span>Descripción</span><input class="mt-in" name="MTTI_DESCRIPCION" maxlength="300"></label>
				<label class="mt-campo"><span>Prefijo del código <b>*</b></span><input class="mt-in" name="MTTI_PREFIJO" maxlength="6" required placeholder="GUA" style="text-transform:uppercase"></label>
				<label class="mt-campo"><span>Medidor</span><select class="mt-in" name="MTTI_MEDIDOR"><option value="HORAS">Horómetro (horas)</option><option value="KM">Odómetro (km)</option><option value="NINGUNO">Ninguno (por fecha)</option></select></label>
				<label class="mt-campo"><span>Grupo de activos</span><select class="mt-in" name="ACGR_ID"><option value="">—</option>@foreach ($grupos as $g)<option value="{{ $g->ACGR_ID }}">{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach</select></label>
				<label class="mt-campo"><span>Ícono <small>(Font Awesome, p. ej. fas fa-ship)</small></span><input class="mt-in" name="MTTI_ICONO" maxlength="60"></label>
				<label class="mt-campo"><span>Vida útil (años)</span><input class="mt-in" type="number" min="1" max="100" name="MTTI_VIDAUTIL"></label>
				<label class="mt-campo"><span>Vida útil (h o km)</span><input class="mt-in" type="number" min="1" name="MTTI_VIDAUTILHORAS"></label>
				<label class="mt-campo mt-campo--full" style="flex-direction:row;align-items:center;gap:8px"><input type="hidden" name="MTTI_ACTIVO" value="0"><input type="checkbox" name="MTTI_ACTIVO" value="1"> <span style="font-weight:600">Activo (aparece al registrar equipos)</span></label>
			</div>
		</div>
		<footer><button type="button" class="mt-btn" data-mt-cerrar>Cancelar</button><button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar</button></footer>
	</form>
</dialog>
@endif
@endsection
