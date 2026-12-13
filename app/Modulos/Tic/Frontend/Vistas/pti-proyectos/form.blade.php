{{-- Plataforma TI · Crear o editar un proyecto (§3.5, editarProyecto html:3171-3201): datos, sección ROI y ROI en vivo (Admin y Gerencia). --}}
@extends('nucleo.layouts.menu')
@section('title', $p->exists ? '/ Editar '.$p->codigo : '/ Nuevo proyecto de TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $p->exists ? 'Editar '.$p->codigo : 'Nuevo proyecto' }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ $p->exists ? route('tic.pti.proyectos.show', $p->TIPR_ID) : route('tic.pti.proyectos.index') }}"><i class="fas fa-arrow-left"></i> Volver</a>
		</span>
	</div>
@endsection

@section('section')
	@php($Cat = \App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::class)
	@php($S = \App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio::class)
	@php($v = fn (string $campo, $actual) => old($campo, $actual))
	@php($num = fn ($n) => $n ? rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') : '')
	@php($respActual = $p->TIPR_RESPONSABLE ?: ($p->TIPR_RESPONSABLECORREO ? 'correo' : ''))
	@php($compromisoAntes = $p->TIPR_FECHAFINPLAN?->format('Y-m-d'))
	<div class="col-xs-12 pp">
		@include('tic::pti-proyectos._nav', ['actual' => 'portafolio', 'empresa' => '', 'sinEmpresa' => true])

		<form method="POST" action="{{ $p->exists ? route('tic.pti.proyectos.update', $p->TIPR_ID) : route('tic.pti.proyectos.store') }}" id="ppForm" novalidate>
			@csrf
			@if ($p->exists) @method('PUT') @endif
			<div class="{{ $costos ? 'pp-show' : '' }}">
				<div class="pp-show__main">
					<section class="eg-card pp-card">
						<div class="pp-form">
							<div class="pp-full {{ $errors->has('Nombre') ? 'has-error' : '' }}">
								<label for="fNombre">Nombre del proyecto *</label>
								<input id="fNombre" name="Nombre" maxlength="150" required value="{{ $v('Nombre', $p->TIPR_NOMBRE) }}" placeholder="Ej.: Tablero de cargues en tiempo real">
								@error('Nombre')<div class="pp-err">{{ $message }}</div>@enderror
							</div>
							<div class="{{ $errors->has('Empresa') ? 'has-error' : '' }}">
								<label for="fEmpresa">Compañía</label>
								<select id="fEmpresa" name="Empresa">
									@foreach ($Cat::EMPRESAS as $e)<option @selected($v('Empresa', $p->TIPR_EMPRESA) === $e)>{{ $e }}</option>@endforeach
									@if ($p->TIPR_EMPRESA && ! in_array($p->TIPR_EMPRESA, $Cat::EMPRESAS, true))<option selected>{{ $p->TIPR_EMPRESA }}</option>@endif
								</select>
								@error('Empresa')<div class="pp-err">{{ $message }}</div>@enderror
							</div>
							<div class="{{ $errors->has('Linea') ? 'has-error' : '' }}">
								<label for="fLinea">Línea</label>
								<select id="fLinea" name="Linea">@foreach ($Cat::LINEAS_PROYECTO as $l)<option @selected($v('Linea', $p->TIPR_LINEA) === $l)>{{ $l }}</option>@endforeach</select>
								@error('Linea')<div class="pp-err">{{ $message }}</div>@enderror
							</div>
							<div class="{{ $errors->has('Responsable') ? 'has-error' : '' }}">
								<label for="fResp">Responsable</label>
								<select id="fResp" name="Responsable">
									<option value="">— Sin responsable —</option>
									@if ($respActual === 'correo')<option value="correo" @selected((string) $v('Responsable', $respActual) === 'correo')>{{ $p->TIPR_RESPONSABLECORREO }} (ya no es usuario)</option>@endif
									@foreach ($equipo as $id => $u)<option value="{{ $id }}" @selected((string) $v('Responsable', $respActual) === (string) $id)>{{ $u['nombre'] }}</option>@endforeach
								</select>
								@error('Responsable')<div class="pp-err">{{ $message }}</div>@enderror
							</div>
							<div>
								<label for="fEstado">Estado</label>
								<select id="fEstado" name="Estado">@foreach ($Cat::ESTADOS_PROYECTO as $e)<option @selected($v('Estado', $p->TIPR_ESTADO ?: 'Planeado') === $e)>{{ $e }}</option>@endforeach</select>
							</div>
							<div>
								<label for="fPrio">Prioridad</label>
								<select id="fPrio" name="Prioridad">@foreach ($Cat::PRIORIDADES as $pr)<option @selected($v('Prioridad', $S::prioridadTexto($p->TIPR_PRIORIDAD)) === $pr)>{{ $pr }}</option>@endforeach</select>
							</div>
							<div>
								<label for="fAvance">Avance manual (%)</label>
								<input id="fAvance" type="number" name="AvanceManual" min="0" max="100" step="1" value="{{ $v('AvanceManual', $p->TIPR_AVANCEMANUAL ?? 0) }}">
								<div class="pp-small pp-muted" style="margin-top:3px">Solo se usa si el proyecto no tiene tareas.</div>
							</div>
							<div>
								<label for="fInicio">Inicio</label>
								<input id="fInicio" type="date" name="Inicio" value="{{ $v('Inicio', $p->TIPR_FECHAINICIO?->format('Y-m-d')) }}">
							</div>
							<div class="{{ $errors->has('Compromiso') ? 'has-error' : '' }}">
								<label for="fCompromiso">Fecha compromiso</label>
								<input id="fCompromiso" type="date" name="Compromiso" value="{{ $v('Compromiso', $compromisoAntes) }}" data-antes="{{ $p->exists ? $compromisoAntes : '' }}">
								@if ($p->TIPR_FECHAFINPLANORIGINAL && $p->TIPR_FECHAFINPLANORIGINAL->format('Y-m-d') !== $compromisoAntes)
									<div class="pp-small pp-muted" style="margin-top:3px">Original: {{ $p->TIPR_FECHAFINPLANORIGINAL->format('d/m/Y') }} · {{ (int) $p->TIPR_REPROGRAMACIONES }} reprogramaciones</div>
								@endif
							</div>
							<div class="pp-full {{ $errors->has('_nota') ? 'has-error' : '' }}" id="fNotaBox" @if(! $errors->has('_nota') && ! old('_nota')) hidden @endif>
								<label for="fNota">Si cambias la fecha compromiso, ¿por qué? *</label>
								<input id="fNota" name="_nota" maxlength="300" value="{{ old('_nota') }}" placeholder="Ej.: El proveedor entregó tarde el acceso a la API">
								@error('_nota')<div class="pp-err">{{ $message }}</div>@enderror
							</div>
							<div class="pp-full">
								<label for="fDesc">Descripción</label>
								<textarea id="fDesc" name="Descripcion" rows="4" maxlength="4000">{{ $v('Descripcion', $p->TIPR_DESCRIPCION) }}</textarea>
							</div>

							<div class="pp-sec">
								<b><i class="fas fa-sack-dollar"></i> Retorno de la inversión</b>
								<p>Con esto se decide si el proyecto se implementa. Las horas del equipo se suman solas desde las tareas.</p>
							</div>
							<div>
								<label for="fBen">Ahorro o ingreso mensual en pesos</label>
								<input id="fBen" type="number" name="BeneficioMensual" min="0" step="any" value="{{ $v('BeneficioMensual', $num($p->TIPR_BENEFICIOMENSUAL)) }}" data-roi>
							</div>
							<div>
								<label for="fObl">¿Es obligatorio (normativo o contractual)?</label>
								@php($obl = old('Obligatorio', $p->TIPR_OBLIGATORIO ? 'Sí' : 'No'))
								<select id="fObl" name="Obligatorio" data-roi><option value="No" @selected($obl !== 'Sí')>No</option><option value="Sí" @selected($obl === 'Sí')>Sí</option></select>
							</div>
							<div>
								<label for="fMin">Si automatiza algo: minutos que toma hacerlo a mano</label>
								<input id="fMin" type="number" name="MinutosTarea" min="0" step="any" value="{{ $v('MinutosTarea', $num($p->TIPR_MINUTOSTAREA)) }}" data-roi>
							</div>
							<div>
								<label for="fVeces">Veces que se hace al mes</label>
								<input id="fVeces" type="number" name="VecesMes" min="0" step="any" value="{{ $v('VecesMes', $num($p->TIPR_VECESMES)) }}" data-roi>
							</div>
							@if ($costosRoi)
								<div>
									<label for="fCd">Costo directo único (licencias, proveedor, equipos)</label>
									<input id="fCd" type="number" name="CostoDirecto" min="0" step="any" value="{{ $v('CostoDirecto', $num($p->TIPR_COSTODIRECTO)) }}" data-roi>
								</div>
								<div>
									<label for="fCm">Costo recurrente mensual (suscripciones, hosting)</label>
									<input id="fCm" type="number" name="CostoMensual" min="0" step="any" value="{{ $v('CostoMensual', $num($p->TIPR_COSTOMENSUAL)) }}" data-roi>
								</div>
							@endif
							<div>
								<label for="fHor">Horizonte de evaluación</label>
								@php($hor = (int) $v('HorizonteMeses', $p->TIPR_HORIZONTEMESES ?: 12))
								<select id="fHor" name="HorizonteMeses" data-roi>@foreach ([12, 24, 36] as $h)<option value="{{ $h }}" @selected($hor === $h)>{{ $h }} meses</option>@endforeach</select>
							</div>
						</div>
						<div class="pp-acts">
							<a class="eg-btn eg-btn--line" href="{{ $p->exists ? route('tic.pti.proyectos.show', $p->TIPR_ID) : route('tic.pti.proyectos.index') }}">Cancelar</a>
							<button type="submit" class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> {{ $p->exists ? 'Guardar cambios' : 'Crear proyecto' }}</button>
						</div>
					</section>
				</div>
				@if ($costos)
					<aside class="pp-show__side">
						<section class="eg-card pp-card" id="ppRoi" data-url="{{ $p->exists ? route('tic.pti.proyectos.roi', $p->TIPR_ID) : route('tic.pti.proyectos.roi.nuevo') }}" aria-live="polite">
							<h3><i class="fas fa-calculator"></i> ROI en vivo</h3>
							<div data-roi-out class="pp-small pp-muted">Calculando…</div>
						</section>
					</aside>
				@endif
			</div>
		</form>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var f = document.getElementById('ppForm'); if (!f) return;
	var comp = document.getElementById('fCompromiso'), box = document.getElementById('fNotaBox');
	function revisarNota() { if (comp && box && comp.dataset.antes) box.hidden = !(comp.value && comp.value !== comp.dataset.antes); }
	if (comp) comp.addEventListener('change', revisarNota);

	var panel = document.getElementById('ppRoi'); if (!panel) return;
	var out = panel.querySelector('[data-roi-out]'), timer = null, token = document.querySelector('meta[name=csrf-token]').content;
	var colores = @json(\App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio::COLOR_DECISION);
	function num(n, d) { if (n === null || n === undefined || isNaN(n)) return '—'; return Number(n).toLocaleString('es-CO', { maximumFractionDigits: d === undefined ? 1 : d }); }
	function pesos(n) { return '$' + num(Math.round(n || 0), 0); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
	function pintar(r) {
		var h = '<div class="pp-roi__head"><span class="pp-tag" style="--c:' + (colores[r.decision] || '#566577') + '">' + esc(r.decision) + '</span></div>'
			+ '<p style="margin:0 0 10px;font-size:13px">' + esc(r.estado) + '</p>'
			+ '<div class="pp-tec" style="border-top-width:1px">'
			+ '<div><span>Horas del equipo (' + esc(r.baseHoras) + ')</span><b>' + pesos(r.costoHoras) + '</b></div>'
			+ '<div><span>Costo directo</span><b>' + pesos(r.costoDirecto) + '</b></div>'
			+ '<div><span>Inversión</span><b>' + pesos(r.inversion) + '</b></div>'
			+ '<div><span>Beneficio mensual</span><b>' + pesos(r.beneficioMensual) + '</b></div>'
			+ (r.horasAhorradas ? '<div><span>Horas liberadas al mes</span><b>' + num(r.horasAhorradas) + ' h</b></div>' : '')
			+ '<div><span>Costo recurrente mensual</span><b>' + pesos(r.costoMensual) + '</b></div>'
			+ '<div><span>Neto mensual</span><b>' + pesos(r.netoMensual) + '</b></div>'
			+ '<div><span>Se recupera en</span><b>' + (r.meses !== null ? num(r.meses) + ' meses' : '—') + '</b></div></div>'
			+ '<div class="pp-roi__h">' + [12, 24, 36].map(function (m) { var v = r.roi ? r.roi[m] : null; return '<span class="' + (m === r.horizonte ? 'is-on' : '') + '">ROI ' + m + ' m: ' + (v === null || v === undefined ? '—' : num(v) + ' %') + '</span>'; }).join('') + '</div>';
		out.className = ''; out.innerHTML = h;
	}
	function calcular() {
		var d = { Estado: f.elements.Estado.value };
		Array.prototype.forEach.call(f.querySelectorAll('[data-roi]'), function (el) { d[el.name] = el.value; });
		fetch(panel.dataset.url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(d) })
			.then(function (r) { if (!r.ok) throw r; return r.json(); }).then(pintar)
			.catch(function () { out.className = 'pp-small pp-bad'; out.textContent = 'No se pudo calcular el ROI.'; });
	}
	f.addEventListener('input', function (e) { if (e.target.hasAttribute('data-roi') || e.target.name === 'Estado') { clearTimeout(timer); timer = setTimeout(calcular, 350); } });
	f.addEventListener('change', function (e) { if (e.target.hasAttribute('data-roi') || e.target.name === 'Estado') { clearTimeout(timer); timer = setTimeout(calcular, 350); } });
	calcular();
})();
</script>
@endpush
