{{--
	Reportes fijados en el inicio de Tesorería (para incluir en espacio/tesoreria o en el tablero):
	    @includeIf('tesoreria::reportes.partials.fijados')
	Muestra los reportes con FIRE_FIJADO que el usuario puede ver; si no hay ninguno, no pinta nada.
--}}
@php
	$frU = auth()->user();
	$frFijados = $frU && \Illuminate\Support\Facades\Schema::hasTable('FIN_REPORTES')
		? \App\Modulos\Tesoreria\Backend\Modelos\Reporte::visiblesPara($frU)->where('FIRE_FIJADO', true)->orderBy('FIRE_NOMBRE')->limit(8)->get()
		: collect();
@endphp
@if ($frFijados->isNotEmpty())
	<section class="eg-card fr-fijados-card" style="margin-top:16px">
		<header class="eg-card__head"><h3><i class="fas fa-thumbtack"></i> Reportes fijados</h3><a href="{{ route('fin.reportes.index') }}" style="margin-left:auto;font-size:12.5px">Todos los reportes <i class="fas fa-arrow-right"></i></a></header>
		<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px;padding:4px 0 2px">
			@foreach ($frFijados as $r)
				<a href="{{ route('fin.reportes.ver', $r) }}" style="display:flex;gap:10px;align-items:flex-start;padding:12px;border:1px solid var(--border);border-radius:12px;background:var(--surface-2);color:var(--text)">
					<i class="fas {{ ! empty(($r->FIRE_CONFIG ?: [])['graficas']) ? 'fa-chart-column' : 'fa-table-cells' }}" style="color:var(--c, var(--primary));margin-top:3px"></i>
					<span style="min-width:0"><strong style="display:block">{{ $r->FIRE_NOMBRE }}</strong>@if ($r->FIRE_DESCRIPCION)<small style="color:var(--muted)">{{ \Illuminate\Support\Str::limit($r->FIRE_DESCRIPCION, 90) }}</small>@endif</span>
				</a>
			@endforeach
		</div>
	</section>
@endif
