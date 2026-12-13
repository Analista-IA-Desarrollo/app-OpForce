{{-- Cartera · subir el Excel de cartera de SAP y ver el historial de cortes. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cortes de cartera')
@section('page_heading', '')

@push('head')
	<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/cartera.css')) !!}
		.cr-subir { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: 16px; align-items: start; }
		.cr-subir form { display: flex; flex-direction: column; gap: 14px; }
		.cr-subir label { font-size: 14px; font-weight: 700; color: var(--text); display: flex; flex-direction: column; gap: 6px; }
		.cr-subir input[type="date"], .cr-subir input[type="file"] { height: 46px; border-radius: 12px; border: 1px solid var(--border-2); background: var(--input); color: var(--text); padding: 9px 12px; font: inherit; font-size: 14px; font-weight: 400; }
		.cr-subir small { font-size: 12px; font-weight: 500; color: var(--muted); }
		.cr-subir ol { margin: 0; padding-left: 18px; color: var(--muted); font-size: 14px; line-height: 1.7; }
		.cr-subir code { font-size: 12px; }
		@media (max-width: 860px) { .cr-subir { grid-template-columns: 1fr; } }
	</style>
@endpush

@section('section')
<div class="col-xs-12 eg-full">
<div class="cr">
	<div class="cr-cab">
		<div>
			<nav class="px-crumbs" aria-label="Ubicación"><a href="{{ route('cartera.index') }}">Cartera</a> › <span>Cortes</span></nav>
			<h1>Subir corte de cartera</h1>
			<p>Cada archivo queda como un corte. El último que subas es el que muestra el dashboard; los anteriores se guardan para consultarlos.</p>
		</div>
		<div class="cr-acciones"><a class="px-btn px-btn--secundario" href="{{ route('cartera.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al dashboard</a></div>
	</div>

	@if (session('success'))<div class="eg-alert eg-alert--ok" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</div>@endif
	@if (session('error'))<div class="eg-alert eg-alert--crit" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ session('error') }}</div>@endif
	@if ($errors->any())<div class="eg-alert eg-alert--crit" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $errors->first() }}</div>@endif

	<div class="cr-subir">
		<div class="cr-card">
			<form method="post" action="{{ route('cartera.cortes.subir') }}" enctype="multipart/form-data" data-subir>
				@csrf
				<label>Empresa
					<select name="empresa" required style="height:46px;border-radius:12px;border:1px solid var(--border-2);background:var(--input);color:var(--text);padding:0 12px;font:inherit;font-size:14px;font-weight:400">
						@foreach ($empresas as $k => $emp)<option value="{{ $k }}" @selected(old('empresa', $empresa) === $k)>{{ $emp['nombre'] }} · {{ $emp['razonSocial'] }}</option>@endforeach
					</select>
					<small>Cada empresa tiene su propia cartera y sus propios estados de pago.</small>
				</label>
				<label>Archivo de cartera <span class="sr-only">(obligatorio)</span>
					<input type="file" name="archivo" accept=".xlsx,.xls,.csv" required>
					<small>Excel (.xlsx, .xls) o CSV, hasta {{ config('cartera.max_mb') }} MB. Puede ser el libro completo: buscamos la hoja «{{ config('cartera.hoja') }}».</small>
				</label>
				<label>Fecha de corte
					<input type="date" name="fecha_corte" value="{{ old('fecha_corte', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}">
					<small>Aparece en el dashboard y en los estados de cuenta.</small>
				</label>
				<div><button type="submit" class="px-btn px-btn--primario" data-btn><i class="fas fa-file-arrow-up" aria-hidden="true"></i> Subir y procesar</button></div>
			</form>
		</div>
		<div class="cr-card">
			<h3>Qué debe tener el archivo</h3>
			<ol>
				<li>Una hoja llamada <b>{{ config('cartera.hoja') }}</b> (o la que tenga los encabezados).</li>
				<li>En la primera fila, estos encabezados, en cualquier orden: <code>{{ collect(config('cartera.columnas'))->map(fn ($o) => $o[0])->implode(' · ') }}</code>.</li>
				<li>Una fila por factura, nota crédito o comprobante. Las filas sin código se ignoran.</li>
			</ol>
			<p class="cr-cuenta" style="margin:10px 0 0">Los estados de pago y las observaciones que registre el equipo se conservan: si la factura sigue en el corte nuevo, mantiene su estado.</p>
		</div>
	</div>

	<div class="cr-card" style="padding:0;overflow:hidden">
		<div style="padding:16px 20px 0"><h3>Historial de cortes</h3></div>
		<div class="cr-tw" style="border:0;border-radius:0;max-height:none">
			<table class="cr-t">
				<thead><tr><th>Empresa</th><th>Fecha de corte</th><th>Archivo</th><th class="r">Documentos</th><th>Subido por</th><th>Subido el</th><th class="c">Estado</th><th class="c">Acciones</th></tr></thead>
				<tbody>
					@forelse ($cortes as $c)
						<tr>
							<td>{{ $c->empresa()['nombre'] }}</td>
							<td><b>{{ $c->FICC_FECHACORTE->format('d/m/Y') }}</b></td>
							<td class="cli" title="{{ $c->FICC_NOMBREORIGINAL }}">{{ $c->FICC_NOMBREORIGINAL }}</td>
							<td class="r">{{ number_format($c->FICC_FILAS, 0, ',', '.') }}</td>
							<td>{{ $c->FICC_CREADOPOR }}</td>
							<td>{{ optional($c->FICC_FECHACREADO)->format('d/m/Y H:i') }}</td>
							<td class="c">@if ($c->FICC_ACTIVO)<span class="cr-est cr-est--ALDIA">Vigente</span>@else<span class="cr-est cr-est--NORMAL">Anterior</span>@endif</td>
							<td class="c">
								<span class="cr-mini">
									<a href="{{ route('cartera.index', ['corte' => $c->FICC_ID]) }}" title="Ver este corte" aria-label="Ver el corte del {{ $c->FICC_FECHACORTE->format('d/m/Y') }}"><i class="fas fa-eye"></i></a>
									<a href="{{ route('cartera.cortes.original', $c) }}" title="Descargar el archivo original" aria-label="Descargar el archivo original"><i class="fas fa-download"></i></a>
									@unless ($c->FICC_ACTIVO)
										<form method="post" action="{{ route('cartera.cortes.activar', $c) }}" style="display:inline">@csrf<button type="submit" title="Usar este corte en el dashboard" aria-label="Usar este corte en el dashboard"><i class="fas fa-check"></i></button></form>
									@endunless
									<form method="post" action="{{ route('cartera.cortes.eliminar', $c) }}" style="display:inline" onsubmit="return confirm('¿Eliminar el corte del {{ $c->FICC_FECHACORTE->format('d/m/Y') }}? Los estados de pago registrados no se borran.')">@csrf @method('DELETE')<button type="submit" title="Eliminar corte" aria-label="Eliminar el corte"><i class="fas fa-trash"></i></button></form>
								</span>
							</td>
						</tr>
					@empty
						<tr><td colspan="8" class="c" style="padding:28px;color:var(--muted)">Aún no has subido cortes.</td></tr>
					@endforelse
				</tbody>
			</table>
		</div>
	</div>
	{{ $cortes->links() }}
</div>
</div>
@endsection

@push('scripts')
<script>
	document.querySelector('[data-subir]')?.addEventListener('submit', function () { var b = this.querySelector('[data-btn]'); b.disabled = true; b.textContent = 'Procesando el archivo…'; });
</script>
@endpush
