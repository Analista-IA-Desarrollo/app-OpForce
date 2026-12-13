{{-- Plataforma TI · Documentos de calidad del área (§3.9). Sin Drive: se suben y versionan en OpForce. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Documentos TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Documentos del área de TI</span>
		<span id="btns-top" class="pull-right">
			@if ($puedeEditar)
				<button type="button" class="btn btn-primary" data-pti-abrir="dlgDoc" data-pti-reset><i class="fas fa-plus"></i> Nuevo documento</button>
			@endif
		</span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	@php($Docs = \App\Modulos\Tic\Backend\Servicios\Documentos\DocumentosServicio::class)
	@php($url = fn (array $cambios) => route('tic.pti.documentos.index', array_filter(array_merge($f, $cambios), fn ($v) => $v !== null && $v !== '')))
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.errores')
		<p class="pti-intro">Políticas, procedimientos, formatos y demás documentos de calidad de TI por compañía y proceso. Cada versión queda guardada: al publicar una nueva, la anterior pasa a obsoleta.</p>

		<div class="eg-kpis">
			@include('tic::administracion.partials.kpi', ['i' => 0, 'k' => ['label' => 'Documentos vigentes', 'icon' => 'fas fa-file-circle-check', 'display' => number_format($kpi['vigentes'], 0, ',', '.'), 'hint' => 'de '.$kpi['registrados'].' registrados', 'href' => $url(['rev' => null, 'estado' => 'Vigente']), 'sel' => ($f['estado'] ?? '') === 'Vigente']])
			@include('tic::administracion.partials.kpi', ['i' => 1, 'k' => ['label' => 'Revisión vencida', 'icon' => 'fas fa-calendar-xmark', 'display' => $kpi['vencidos'], 'status' => $kpi['vencidos'] ? 'crit' : 'ok', 'href' => $url(['rev' => 'Vencida', 'estado' => null]), 'sel' => ($f['rev'] ?? '') === 'Vencida']])
			@include('tic::administracion.partials.kpi', ['i' => 2, 'k' => ['label' => 'Por vencer (30 días)', 'icon' => 'fas fa-hourglass-half', 'display' => $kpi['porVencer'], 'status' => $kpi['porVencer'] ? 'warn' : 'ok', 'href' => $url(['rev' => 'Por vencer', 'estado' => null]), 'sel' => ($f['rev'] ?? '') === 'Por vencer']])
			@include('tic::administracion.partials.kpi', ['i' => 3, 'k' => ['label' => 'Sin archivo ni enlace', 'icon' => 'fas fa-link-slash', 'display' => $kpi['sinEnlace'], 'status' => $kpi['sinEnlace'] ? 'warn' : 'ok']])
		</div>

		@if ($matriz)
			<details class="eg-card pti-card" @if(! empty($f['tipo']) || ! empty($f['empresa'])) open @endif>
				<summary class="cp-h3" style="cursor:pointer;margin:0"><i class="fas fa-table-cells"></i> Compañía × tipo <small class="cp-muted">(sin obsoletos · toca una cifra para filtrar)</small></summary>
				<div class="table-responsive cp-mt"><table class="table pti-matriz">
					<thead><tr><th>Tipo</th>@foreach ($empresas as $e)<th>{{ $e === 'Todas' ? 'Todas' : \Illuminate\Support\Str::before($e, ' ') }}</th>@endforeach<th>Total</th></tr></thead>
					<tbody>
						@foreach ($matriz as $tipo => $fila)
							<tr><td>{{ $tipo }}</td>
								@foreach ($empresas as $e)<td>@if($fila[$e] ?? 0)<a href="{{ $url(['tipo' => $tipo, 'empresa' => $e]) }}">{{ $fila[$e] }}</a>@else<span class="cp-muted">·</span>@endif</td>@endforeach
								<td><a href="{{ $url(['tipo' => $tipo, 'empresa' => null]) }}"><strong>{{ array_sum($fila) }}</strong></a></td></tr>
						@endforeach
					</tbody>
					<tfoot><tr><td><strong>Total</strong></td>@foreach ($empresas as $e)<td><a href="{{ $url(['empresa' => $e, 'tipo' => null]) }}">{{ collect($matriz)->sum(fn ($x) => $x[$e] ?? 0) }}</a></td>@endforeach<td><strong>{{ collect($matriz)->sum(fn ($x) => array_sum($x)) }}</strong></td></tr></tfoot>
				</table></div>
			</details>
		@endif

		<form class="pti-filtros" method="GET">
			<input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Buscar: nombre, código, proceso, etiquetas…" aria-label="Buscar">
			<select name="tipo" onchange="this.form.submit()" aria-label="Tipo"><option value="">Todos los tipos</option>@foreach ($tipos as $t)<option @selected(($f['tipo'] ?? '') === $t)>{{ $t }}</option>@endforeach</select>
			<select name="empresa" onchange="this.form.submit()" aria-label="Compañía"><option value="">Todas las compañías</option>@foreach ($empresas as $e)<option @selected(($f['empresa'] ?? '') === $e)>{{ $e }}</option>@endforeach</select>
			<select name="estado" onchange="this.form.submit()" aria-label="Estado"><option value="">Sin obsoletos</option><option value="todos" @selected(($f['estado'] ?? '') === 'todos')>Todos los estados</option>@foreach ($estados as $e)<option @selected(($f['estado'] ?? '') === $e)>{{ $e }}</option>@endforeach</select>
			@if (! empty($f['rev']))<input type="hidden" name="rev" value="{{ $f['rev'] }}">@endif
			<button class="eg-btn eg-btn--line"><i class="fas fa-magnifying-glass"></i> Buscar</button>
			@if (array_filter($f))<a href="{{ route('tic.pti.documentos.index') }}" class="eg-link">Quitar filtros</a>@endif
		</form>

		<div class="eg-card">
			<div class="table-responsive"><table class="table pti-tabla">
				<thead><tr><th>Código</th><th>Documento</th><th>Tipo</th><th class="pti-ocultar-cel">Compañía</th><th class="pti-ocultar-cel">Proceso</th><th>Versión</th><th>Estado</th><th>Revisión</th><th class="pti-ocultar-cel">Responsable</th></tr></thead>
				<tbody>
					@forelse ($lista as $d)
						@php($rev = $Docs::estadoRevision($d->TIDO_ESTADO, $d->TIDO_REVISION, $hoy))
						<tr data-href="{{ route('tic.pti.documentos.show', $d->TIDO_ID) }}">
							<td><strong>{{ $d->TIDO_CODIGO ?: '—' }}</strong></td>
							<td><a href="{{ route('tic.pti.documentos.show', $d->TIDO_ID) }}">{{ $d->TIDO_NOMBRE }}</a>
								@if ($d->TIDO_ORIGEN === 'Drive')<span class="pti-sub"><i class="fab fa-google-drive"></i> Drive · {{ $d->TIDO_RUTA }}</span>@endif
								@if ($d->TIDO_ARCHIVO || $d->TIDO_ENLACE)<a href="{{ route('tic.pti.documentos.archivo', $d->TIDO_ID) }}" target="_blank" class="pti-sub"><i class="fas fa-paperclip"></i> {{ $d->TIDO_ARCHIVONOMBRE ?: 'Abrir enlace' }}</a>@endif
							</td>
							<td>{{ $d->TIDO_TIPO }}</td>
							<td class="pti-ocultar-cel">{{ $Docs::empresa($d) }}</td>
							<td class="pti-ocultar-cel">{{ $d->TIDO_PROCESO }}</td>
							<td>{{ $d->TIDO_VERSION }}</td>
							<td><span class="pti-badge {{ ['Vigente' => 'pti-badge--ok', 'En revisión' => 'pti-badge--info', 'Borrador' => 'pti-badge--warn'][$d->TIDO_ESTADO] ?? '' }}">{{ $d->TIDO_ESTADO }}</span></td>
							<td>{{ $d->TIDO_REVISION?->format('d/m/Y') }}@if($rev)<span class="pti-sub {{ $rev === 'Vencida' ? 'pti-error' : '' }}">{{ $rev }}</span>@endif</td>
							<td class="pti-ocultar-cel">{{ $d->responsable->name ?? $d->TIDO_RESPONSABLECORREO }}</td>
						</tr>
					@empty
						<tr><td colspan="9" class="cp-muted" style="text-align:center;padding:40px">
							@if (array_filter($f)) Ningún documento coincide con la búsqueda. @else Aún no hay documentos registrados. @if ($puedeEditar) Usa «Nuevo documento» para subir el primero. @endif @endif
						</td></tr>
					@endforelse
				</tbody>
			</table></div>
			@if ($total > $lista->count())<p class="pti-nota">Se muestran {{ $lista->count() }} de {{ $total }}. Afina la búsqueda para ver el resto.</p>@endif
		</div>
	</div>

	@if ($puedeEditar)
		@include('tic::documentos._formulario', ['d' => null])
	@endif
	@include('tic::administracion.partials.script')
@endsection
