{{-- Plataforma TI · Un mantenimiento: datos, ejecutar y acta FOR-TI-002 (mantRevisarActa html:4360) --}}
@extends('nucleo.layouts.menu')
@php($RM = \App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasMantenimiento::class)
@php($A = \App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ActaFor002::class)
@php($eqTxt = implode(' · ', array_filter([$e['Etiqueta'], $e['Tipo'], $e['NombreEquipo'] ?: $e['Marca']])) ?: $e['ID'])
@section('title', '/ Mantenimiento '.$m->codigo)

@section('page_heading')
	<div class="row"><span id="titulo">Mantenimiento {{ $m->codigo }}</span></div>
@endsection

@section('section')
	@include('infraestructura::plataforma._estilos')
	@php($hecha = (bool) $m->INMA_HECHA)
	@php($firmada = $m->INMA_ACTAESTADO === 'Firmada')
	@php($enviada = $m->INMA_ACTAESTADO === 'Enviada')
	@php($vigente = $arch['acta'])
	@php($ver = $firmada && $arch['firmada'] ? $arch['firmada'] : $vigente)
	@php($ed = $perm['gestionar'])
	@php($url = fn ($a, $bajar = false) => route('infra.pti.mantenimientos.archivo', ['mantenimiento' => $m->INMA_ID, 'archivo' => $a->INMR_ID] + ($bajar ? ['descargar' => 1] : [])))
	@php($estCls = ['Vencido' => 'bad', 'Próximo' => 'warn', 'Hecho' => 'ok'])
	<div class="col-xs-12 pti">
		<div class="pti-head">
			<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.mantenimientos.index', ['vista' => $hecha ? 'actas' : 'lista']) }}"><i class="fas fa-arrow-left"></i> Mantenimientos</a>
			<div class="pti-head__acts">
				@if ($perm['ver'])<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.inventario.show', $e['id']) }}"><i class="fas fa-id-card"></i> Hoja de vida del equipo</a>@endif
			</div>
		</div>
		@if ($errors->any())
			<div class="pti-errores">@foreach ($errors->all() as $x)<div>{{ $x }}</div>@endforeach</div>
		@endif

		<div class="pti-card">
			<div class="pti-hero">
				<span class="pti-hero__ico"><i class="fas fa-screwdriver-wrench"></i></span>
				<div>
					<span class="pti-mu">{{ $m->codigo }} · {{ $m->INMA_EMPRESA ?: $e['Empresa'] }}</span>
					<h2>{{ $eqTxt }}</h2>
					<span class="pti-tag {{ $estCls[$estado] ?? '' }}">{{ $estado }}</span>
					@if ($hecha && $llevaActa)
						@if ($firmada)<span class="pti-tag ok">Acta firmada</span>
						@elseif ($enviada)<span class="pti-tag {{ ($diasEnviada ?? 0) >= 5 ? 'bad' : 'warn' }}">Acta enviada{{ $diasEnviada ? ' hace '.$diasEnviada.' d' : '' }}</span>
						@elseif ($vigente)<span class="pti-tag warn">Acta por revisar</span>
						@else<span class="pti-tag warn">Sin acta</span>@endif
					@endif
				</div>
			</div>
			<dl class="pti-datos tic-mt">
				<div><dt>Usuario</dt><dd>{{ $e['Usuario'] ?: '—' }}</dd></div>
				<div><dt>Ciudad</dt><dd>{{ $e['Ciudad'] ?: '—' }}</dd></div>
				<div><dt>Programado</dt><dd>{{ $m->INMA_PROGRAMADA?->format('d/m/Y') }} {{ $RM::hhmm($m->INMA_HORA) }}</dd></div>
				<div><dt>Responsable</dt><dd>{{ $responsable ?: 'Sin responsable' }}</dd></div>
				@if ($hecha)
					<div><dt>Hecho el</dt><dd>{{ $m->INMA_HECHA->format('d/m/Y') }}</dd></div>
					<div><dt>Minutos</dt><dd>{{ $m->INMA_MINUTOS ?: '—' }}</dd></div>
					@if ($perm['costos'])<div><dt>Costo</dt><dd>$ {{ number_format((float) $m->INMA_COSTO, 0, ',', '.') }} ({{ number_format((float) $m->INMA_COSTOHORA, 0, ',', '.') }}/h)</dd></div>@endif
				@endif
				<div class="full"><dt>Notas</dt><dd>{{ $m->INMA_NOTAS ?: '—' }}</dd></div>
			</dl>
		</div>

		@if (! $hecha && $ed)
			<div class="pti-grid2">
				<form method="POST" action="{{ route('infra.pti.mantenimientos.ejecutar', $m->INMA_ID) }}" class="pti-card tic-fields">
					@csrf
					<input type="hidden" name="marcado" value="1">
					<h3><i class="fas fa-circle-check"></i> Ejecutar</h3>
					<div class="tic-2col">
						<label>Fecha en que se hizo<input type="date" name="fecha" value="{{ $hoy }}" max="{{ $hoy }}" required></label>
						<label>Minutos<input type="number" name="minutos" min="5" max="600" step="5" value="{{ (int) (\App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio::get('mant_min_equipo', 45)) ?: 45 }}"></label>
					</div>
					<p class="pti-mu">Ese tiempo cuenta como ocupación del técnico y se suma al costo (minutos × costo hora del responsable).</p>
					@if ($llevaActa)
						@include('infraestructura::plataforma.mantenimientos._acta-campos', ['datos' => \App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ActasMantenimientoServicio::datosActa($m, $e + ['Correo' => $e['Correo'] ?? '']), 'guardado' => $guardado, 'items' => $items])
					@else
						<div><span class="pti-mu">Lista de chequeo (desmarca lo que no se hizo; queda en las notas)</span>
							@foreach ($RM::LISTA[$e['Tipo']] ?? $RM::LISTA_GENERAL as $i => $t)<label class="pti-chk"><input type="checkbox" data-lista value="{{ $t }}" checked> {{ $t }}</label>@endforeach</div>
						<input type="hidden" name="nota" data-nota>
						<label>Observaciones<textarea data-obs rows="2" maxlength="400" placeholder="Fallas encontradas, repuestos, recomendaciones"></textarea></label>
					@endif
					<div class="pti-acts"><button class="eg-btn eg-btn--area"><i class="fas fa-check"></i> Registrar mantenimiento</button></div>
				</form>
				<form method="POST" action="{{ route('infra.pti.mantenimientos.update', $m->INMA_ID) }}" class="pti-card tic-fields">
					@csrf @method('PUT')
					<h3><i class="fas fa-calendar"></i> Reprogramar</h3>
					<div class="tic-2col">
						<label>Fecha<input type="date" name="Programada" value="{{ $m->INMA_PROGRAMADA?->format('Y-m-d') }}" required></label>
						<label>Hora<input type="time" name="Hora" step="300" value="{{ $RM::hhmm($m->INMA_HORA) }}"></label>
					</div>
					<label>Responsable<select name="Responsable"><option value="">Sin responsable</option>@foreach ($tecnicos as $t)<option value="{{ $t['id'] }}" @selected($t['id'] === (int) $m->INMA_RESPONSABLE)>{{ $t['nombre'] }}</option>@endforeach</select></label>
					<label>Notas<input name="Notas" maxlength="300" value="{{ $m->INMA_NOTAS }}"></label>
					<div class="pti-acts"><button class="eg-btn eg-btn--line">Guardar</button></div>
				</form>
			</div>
		@endif

		@if ($hecha && $llevaActa)
			<div class="pti-card">
				<h3>Acta FOR-TI-002</h3>
				@if ($ver)
					<iframe class="pti-visor" src="{{ $url($ver) }}" title="Vista previa del acta"></iframe>
					<div class="pti-acts" style="justify-content:flex-start">
						<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ $url($ver, true) }}"><i class="fas fa-download"></i> Descargar {{ $firmada ? 'firmada' : 'PDF' }}</a>
						@if ($firmada && $vigente)<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ $url($vigente) }}" target="_blank" rel="noopener">Ver el acta generada</a>@endif
						@if (! $firmada && $arch['firmada'])<a class="eg-btn eg-btn--line eg-btn--sm" href="{{ $url($arch['firmada']) }}" target="_blank" rel="noopener">Ver firmada</a>@endif
					</div>
				@else
					<p class="pti-mu">Este mantenimiento aún no tiene acta. Revisa los datos y genérala; no se envía a nadie hasta que la revises.</p>
				@endif
				@if ($arch['anteriores']->count())
					<p class="pti-mu">Versiones enviadas antes: @foreach ($arch['anteriores'] as $x)<a href="{{ $url($x) }}" target="_blank" rel="noopener">{{ $x->INMR_ARCHIVONOMBRE ?: 'acta '.$loop->iteration }}</a>@if (! $loop->last), @endif @endforeach</p>
				@endif
			</div>

			@if ($ed && ! $firmada)
				<div class="pti-grid2">
					@if ($vigente)
						<form method="POST" action="{{ route('infra.pti.mantenimientos.enviar', $m->INMA_ID) }}" class="pti-card tic-fields" onsubmit="return confirm('¿Enviar el acta a ' + this.correo.value + ' (copia para ti)? Revisa antes que todo esté bien en la vista previa.')">
							@csrf
							<h3><i class="fas fa-paper-plane"></i> {{ $enviada ? 'Reenviar al usuario' : 'Enviar al usuario para su firma' }}</h3>
							<label>Correo del usuario<input type="email" name="correo" required value="{{ $datos['Correo'] ?? '' }}" placeholder="correo del usuario"></label>
							@if (! ($datos['Correo'] ?? ''))<p class="pti-mu" style="color:var(--warn)">No conozco su correo: escríbelo.</p>@endif
							@if ($arch['fotos']->count())<label class="pti-chk"><input type="checkbox" name="conFotos" value="1" checked> Enviar también las fotos ({{ $arch['fotos']->count() }})</label>@endif
							<p class="pti-mu">Tú quedas en copia y las respuestas te llegan a tu correo.</p>
							<div class="pti-acts"><button class="eg-btn eg-btn--area">Enviar</button></div>
						</form>
					@endif
					<form method="POST" action="{{ route('infra.pti.mantenimientos.firmada', $m->INMA_ID) }}" enctype="multipart/form-data" class="pti-card tic-fields">
						@csrf
						<h3><i class="fas fa-file-signature"></i> Subir acta firmada</h3>
						<p class="pti-mu">El PDF (o foto) que devolvió el usuario con su firma. Máximo 12 MB.</p>
						<input type="file" name="archivo" accept="application/pdf,image/jpeg,image/png" required>
						<div class="pti-acts"><button class="eg-btn eg-btn--area">Guardar firmada</button></div>
					</form>
				</div>
			@elseif ($ed && $firmada)
				<form method="POST" action="{{ route('infra.pti.mantenimientos.firmada', $m->INMA_ID) }}" enctype="multipart/form-data" class="pti-card tic-fields">
					@csrf
					<h3>Reemplazar el acta firmada</h3>
					<p class="pti-mu">El acta ya está firmada. Si necesitas rehacerla, sube la nueva firmada.</p>
					<input type="file" name="archivo" accept="application/pdf,image/jpeg,image/png" required>
					<div class="pti-acts"><button class="eg-btn eg-btn--line">Subir</button></div>
				</form>
			@endif

			<div class="pti-card">
				<h3>Fotos del mantenimiento</h3>
				@forelse ($arch['fotos'] as $f)
					<div class="pti-pie" style="border-bottom:1px solid var(--border);padding-bottom:6px">
						<a href="{{ $url($f) }}" target="_blank" rel="noopener">{{ $f->INMR_ARCHIVONOMBRE }}</a>
						@if ($ed)
							<form method="POST" action="{{ route('infra.pti.mantenimientos.fotos.quitar', [$m->INMA_ID, $f->INMR_ID]) }}" onsubmit="return confirm('¿Quitar este archivo de fotos?')">@csrf @method('DELETE')<button class="eg-btn eg-btn--peligro eg-btn--sm">Quitar</button></form>
						@endif
					</div>
				@empty
					<p class="pti-mu">Sube el Word, PDF o imagen con las fotos del equipo; queda junto al acta.</p>
				@endforelse
				@if ($ed && $arch['fotos']->count() < 5)
					<form method="POST" action="{{ route('infra.pti.mantenimientos.fotos', $m->INMA_ID) }}" enctype="multipart/form-data" class="pti-filtros tic-mt">
						@csrf
						<input type="file" name="archivo" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required aria-label="Documento de fotos">
						<button class="eg-btn eg-btn--line eg-btn--sm"><i class="fas fa-upload"></i> Subir fotos</button>
						<span class="pti-mu">Word, PDF, JPG o PNG · máximo 12 MB · hasta 5 archivos</span>
					</form>
				@endif
			</div>

			@if ($ed && ! $firmada)
				<form method="POST" action="{{ route('infra.pti.mantenimientos.acta', $m->INMA_ID) }}" class="pti-card tic-fields">
					@csrf
					<input type="hidden" name="marcado" value="1">
					<h3><i class="fas fa-rotate"></i> {{ $vigente ? 'Cambiar lista de chequeo o datos' : 'Generar el acta' }}</h3>
					@if ($vigente)<p class="pti-mu">Marca lo que sí se hizo; el acta se vuelve a generar{{ $enviada ? ' (la versión enviada se conserva)' : ' y la anterior se descarta' }}.</p>@endif
					@include('infraestructura::plataforma.mantenimientos._acta-campos', ['datos' => $datos, 'guardado' => $guardado, 'items' => $items])
					<div class="pti-acts"><button class="eg-btn eg-btn--area">{{ $vigente ? 'Volver a generar' : 'Generar acta' }}</button></div>
				</form>
			@endif
		@elseif ($hecha)
			<p class="pti-mu">El acta FOR-TI-002 aplica a equipos de usuario (portátil o equipo de mesa).</p>
		@endif

		@if ($perm['borrar'])
			<form method="POST" action="{{ route('infra.pti.mantenimientos.destroy', $m->INMA_ID) }}" onsubmit="return confirm('¿Borrar este mantenimiento?')" style="text-align:right">
				@csrf @method('DELETE')
				<button class="eg-btn eg-btn--peligro eg-btn--sm"><i class="far fa-trash-can"></i> Borrar mantenimiento</button>
			</form>
		@endif
	</div>
@endsection

@push('scripts')
<script>
(function () {
	/* Equipos sin acta: la lista de chequeo y las observaciones van a las notas (como mantEjecutar html:4318). */
	var f = document.querySelector('form [data-nota]'); if (!f) return;
	f.form.addEventListener('submit', function () {
		var c = f.form.querySelectorAll('[data-lista]'), no = [], n = c.length;
		c.forEach(function (x) { if (!x.checked) no.push(x.value); });
		var obs = (f.form.querySelector('[data-obs]') || {}).value || '';
		f.value = (no.length ? 'Lista: ' + (n - no.length) + '/' + n + ', pendiente: ' + no.join(', ') : 'Lista de chequeo completa (' + n + '/' + n + ')') + (obs.trim() ? '. ' + obs.trim() : '');
	});
})();
</script>
@endpush
