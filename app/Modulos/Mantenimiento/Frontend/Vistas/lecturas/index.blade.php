{{-- Mantenimiento · Lecturas: registrar rápido, historial con origen y lecturas raras --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Lecturas')
@section('page_heading', 'Lecturas de horómetro y odómetro')
@include('mantenimiento::partials.recursos')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
<div class="col-xs-12 mt">
	<div class="mt-grid2">
		<div class="mt-col">
			@if ($gestiona)
				<form class="eg-card" id="registrar" method="post" action="{{ route('mtto.lecturas.store') }}" data-mt-once>
					@csrf
					<h3 class="mt-h"><i class="fas fa-gauge"></i> Registrar lectura</h3>
					@if ($errors->any())<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>@endif
					<div class="mt-campos">
						<div class="mt-campo mt-campo--full"><span>Equipo <b>*</b></span>@include('mantenimiento::partials.equipo-picker', ['name' => 'ACFI_ID', 'inicial' => $inicial, 'medidor' => true, 'requerido' => true])</div>
						<label class="mt-campo"><span>Lectura <b>*</b> <small id="mtLecUlt">{{ ! empty($inicial['lectura']) ? 'última '.$inicial['lectura'] : '' }}</small></span><span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" inputmode="decimal" name="valor" id="mtLecValor" required value="{{ old('valor') }}"><em id="mtLecUnd">{{ $inicial['unidad'] ?? 'h' }}</em></span></label>
						<label class="mt-campo"><span>Fecha y hora</span><input class="mt-in" type="datetime-local" name="fecha" value="{{ old('fecha', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}"></label>
						<label class="mt-campo mt-campo--full" style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="confirmar" value="1"> <span style="font-weight:600">Es correcta aunque sea menor o muy distinta (cambio de medidor)</span></label>
					</div>
					<div class="mt-nav" style="justify-content:flex-end"><button class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar lectura</button></div>
				</form>
			@endif

			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-clock-rotate-left"></i> Historial <small>{{ $lecturas->count() }} {{ $lecturas->count() >= 400 ? '(últimas 400)' : '' }}</small></h3>
				<form class="mt-filtros" method="get" action="{{ route('mtto.lecturas.index') }}">
					@if (! empty($f['equipo']))<input type="hidden" name="equipo" value="{{ $f['equipo'] }}">@endif
					<label>Origen<select name="origen" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($origenes as $k => [$l, $i])<option value="{{ $k }}" @selected(($f['origen'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></label>
					<label>Desde<input type="date" name="desde" value="{{ $f['desde'] ?? '' }}" onchange="this.form.submit()"></label>
					<label>Hasta<input type="date" name="hasta" value="{{ $f['hasta'] ?? '' }}" onchange="this.form.submit()"></label>
					@if (array_filter($f))<a class="mt-btn mt-btn--sm" href="{{ route('mtto.lecturas.index') }}"><i class="fas fa-xmark"></i> Quitar</a>@endif
				</form>
				@if ($lecturas->isEmpty())
					<div class="mt-empty"><i class="fas fa-gauge"></i>Sin lecturas con estos filtros.</div>
				@else
					<div class="mt-scroll"><table class="mt-tabla">
						<thead><tr><th>Fecha</th><th>Equipo</th><th class="num">Lectura</th><th>Origen</th><th>Estado</th></tr></thead>
						<tbody>
							@foreach ($lecturas as $l)
								<tr>
									<td style="white-space:nowrap">{{ \Carbon\Carbon::parse($l->MTLE_FECHA)->format('d/m/Y H:i') }}</td>
									<td><a href="{{ route('mtto.lecturas.index', ['equipo' => $l->ACFI_ID]) }}"><b>{{ $l->ACFI_CODIGO }}</b></a> <span class="mt-muted">{{ Str::limit($l->ACFI_DESCRIPCION, 34) }}</span></td>
									<td class="num"><b>{{ number_format((float) $l->MTLE_VALOR, 1, ',', '.') }}</b> {{ $l->MTLE_UNIDAD === 'KM' ? 'km' : 'h' }}</td>
									<td style="white-space:nowrap"><i class="{{ $origenes[$l->MTLE_ORIGEN][1] ?? 'fas fa-circle' }}" style="color:var(--area)"></i> {{ $origenes[$l->MTLE_ORIGEN][0] ?? $l->MTLE_ORIGEN }}</td>
									<td>@if ($l->MTLE_ESTADO === 'VALIDA')<span class="mt-st is-aldia">Válida</span>@else<span class="mt-st {{ $l->MTLE_ESTADO === 'ADVERTENCIA' ? 'is-proximo' : 'is-vencido' }}" title="{{ $l->MTLE_NOTA }}">{{ ucfirst(strtolower($l->MTLE_ESTADO)) }}</span>@endif</td>
								</tr>
							@endforeach
						</tbody>
					</table></div>
				@endif
			</section>
		</div>

		<aside class="mt-col">
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-triangle-exclamation"></i> Lecturas raras <small>60 días</small></h3>
				@forelse ($raras as $r)
					<div class="mt-row {{ $r->MTLE_ESTADO === 'ADVERTENCIA' ? 'is-proximo' : 'is-vencido' }}">
						<span class="mt-row__ico"><i class="fas fa-{{ $r->MTLE_ESTADO === 'ADVERTENCIA' ? 'circle-pause' : 'ban' }}"></i></span>
						<span class="mt-row__tit"><em>{{ $r->ACFI_CODIGO }}</em>{{ number_format((float) $r->MTLE_VALOR, 1, ',', '.') }} {{ $r->MTLE_UNIDAD === 'KM' ? 'km' : 'h' }} · {{ Str::title(Str::lower($r->MTLE_ORIGEN)) }}</span>
						<span class="mt-row__der">@if ($gestiona)<form method="post" action="{{ route('mtto.lecturas.confirmar', $r->MTLE_ID) }}">@csrf<button class="mt-btn mt-btn--sm" title="Es correcta: tomarla en cuenta"><i class="fas fa-check"></i> Es correcta</button></form>@endif</span>
						<span class="mt-row__sub" title="{{ $r->MTLE_NOTA }}">{{ \Carbon\Carbon::parse($r->MTLE_FECHA)->format('d/m/Y') }} · {{ $r->MTLE_NOTA }}</span>
					</div>
				@empty
					<div class="mt-empty" style="padding:14px"><i class="fas fa-circle-check"></i>Ninguna lectura rara.</div>
				@endforelse
			</section>
			<section class="eg-card">
				<h3 class="mt-h"><i class="fas fa-plug"></i> De dónde entran <small>30 días</small></h3>
				@php($maxO = max(1, $porOrigen->max() ?? 1))
				<div class="mt-hbars">
					@foreach ($origenes as $k => [$l, $i])
						<div class="mt-hbar"><span><i class="{{ $i }}"></i> {{ $l }}</span><span class="mt-hbar__track"><span style="--w: {{ round(($porOrigen[$k] ?? 0) / $maxO * 100) }}%"></span></span><b>{{ $porOrigen[$k] ?? 0 }}</b></div>
					@endforeach
				</div>
				<p class="mt-muted" style="font-size:12px;margin:10px 0 0">Las lecturas entran solas desde los viajes fluviales, tanqueos, reportes de ruta, apuntamientos agrícolas y el checklist de montacargas. Aquí solo se registra lo que no entra solo.</p>
			</section>
		</aside>
	</div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('mt:equipo', function (e) {
	var it = e.detail, und = document.getElementById('mtLecUnd'), ult = document.getElementById('mtLecUlt'), v = document.getElementById('mtLecValor');
	if (!und) return;
	und.textContent = it ? (it.unidad || 'h') : 'h';
	ult.textContent = it && it.lectura ? 'última ' + it.lectura : '';
	if (it && it.lecturaValor != null) v.placeholder = it.lecturaValor;
	if (it) setTimeout(function () { v.focus(); }, 30);
});
</script>
@endpush
