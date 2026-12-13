{{-- Plataforma TI · Ficha de un documento con sus versiones. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Documento TI')

@php($Docs = \App\Modulos\Tic\Backend\Servicios\Documentos\DocumentosServicio::class)
@php($rev = $Docs::estadoRevision($d->TIDO_ESTADO, $d->TIDO_REVISION))

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $d->TIDO_CODIGO ? $d->TIDO_CODIGO.' · ' : '' }}{{ $d->TIDO_NOMBRE }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.documentos.index') }}"><i class="fas fa-arrow-left"></i> Documentos</a>
		</span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.errores')
		<div class="pti-grid2">
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-file-lines"></i> Datos del documento</h3>
				<dl class="cp-dl">
					<dt>Tipo</dt><dd>{{ $d->TIDO_TIPO }}</dd>
					<dt>Compañía</dt><dd>{{ $Docs::empresa($d) }}</dd>
					<dt>Proceso</dt><dd>{{ $d->TIDO_PROCESO ?: '—' }}</dd>
					<dt>Versión</dt><dd>{{ $d->TIDO_VERSION ?: '—' }}</dd>
					<dt>Estado</dt><dd><span class="pti-badge {{ ['Vigente' => 'pti-badge--ok', 'En revisión' => 'pti-badge--info', 'Borrador' => 'pti-badge--warn'][$d->TIDO_ESTADO] ?? '' }}">{{ $d->TIDO_ESTADO }}</span></dd>
					<dt>Responsable</dt><dd>{{ $d->responsable->name ?? ($d->TIDO_RESPONSABLECORREO ?: '—') }}</dd>
					<dt>Fecha</dt><dd>{{ $d->TIDO_FECHA?->format('d/m/Y') ?? '—' }}</dd>
					<dt>Próxima revisión</dt><dd>{{ $d->TIDO_REVISION?->format('d/m/Y') ?? '—' }} @if($rev)<span class="pti-badge {{ $rev === 'Vencida' ? 'pti-badge--bad' : 'pti-badge--warn' }}">{{ $rev }}</span>@endif</dd>
					@if ($d->TIDO_ETIQUETAS)<dt>Etiquetas</dt><dd>{{ $d->TIDO_ETIQUETAS }}</dd>@endif
					@if ($d->TIDO_ENTIDAD)<dt>Entidad auditora</dt><dd>{{ $d->TIDO_ENTIDAD }}</dd>@endif
					@if ($d->TIDO_ALCANCE)<dt>Alcance</dt><dd>{{ $d->TIDO_ALCANCE }}</dd>@endif
					@if ($d->TIDO_DESCRIPCION)<dt>Descripción</dt><dd>{{ $d->TIDO_DESCRIPCION }}</dd>@endif
					@if ($d->TIDO_ORIGEN === 'Drive')<dt>Origen</dt><dd><i class="fab fa-google-drive"></i> Importado de Drive · {{ $d->TIDO_RUTA }}</dd>@endif
				</dl>
				@if ($puedeEditar || $puedeBorrar)
					<div class="pti-acciones cp-mt">
						@if ($puedeEditar)
							<button type="button" class="eg-btn eg-btn--line" data-pti-abrir="dlgDoc"><i class="fas fa-pen"></i> Editar</button>
							@if ($d->TIDO_ESTADO !== 'Obsoleto')<button type="button" class="eg-btn eg-btn--area" data-pti-abrir="dlgVersion"><i class="fas fa-code-branch"></i> Publicar nueva versión</button>@endif
						@endif
						@if ($puedeBorrar)
							<form method="POST" action="{{ route('tic.pti.documentos.destroy', $d->TIDO_ID) }}" data-pti-confirmar="¿Eliminar este documento? El archivo se conserva en el servidor.">@csrf @method('DELETE')
								<button class="eg-btn eg-btn--line"><i class="fas fa-trash"></i> Eliminar</button></form>
						@endif
					</div>
				@endif
			</section>
			<section class="eg-card pti-card">
				<h3 class="cp-h3"><i class="fas fa-paperclip"></i> Archivo</h3>
				@if ($tieneArchivo || $d->TIDO_ENLACE)
					<div class="cp-files">
						<a class="cp-file" href="{{ route('tic.pti.documentos.archivo', $d->TIDO_ID) }}" target="_blank">
							<i class="fas fa-{{ $tieneArchivo ? 'file-arrow-down' : 'link' }}"></i>
							<span><strong>{{ $tieneArchivo ? ($d->TIDO_ARCHIVONOMBRE ?: basename($d->TIDO_ARCHIVO)) : 'Abrir enlace' }}</strong><small>{{ $tieneArchivo ? 'Guardado en OpForce' : \Illuminate\Support\Str::limit($d->TIDO_ENLACE, 70) }}</small></span>
							<i class="fas fa-arrow-up-right-from-square cp-file__dl"></i>
						</a>
						{{-- Auditoría 2026-12: solo enlaces http/https en el href --}}
						@if ($tieneArchivo && $d->TIDO_ENLACE && preg_match('~^https?://~i', $d->TIDO_ENLACE))<a class="cp-file" href="{{ $d->TIDO_ENLACE }}" target="_blank" rel="noopener"><i class="fas fa-link"></i><span><strong>Enlace</strong><small>{{ \Illuminate\Support\Str::limit($d->TIDO_ENLACE, 70) }}</small></span></a>@endif
					</div>
				@else
					<div class="eg-empty"><i class="fas fa-file-circle-question"></i><p>Este documento no tiene archivo ni enlace.@if($puedeEditar) Usa «Editar» para subirlo.@endif</p></div>
				@endif

				<h3 class="cp-h3 cp-mt"><i class="fas fa-clock-rotate-left"></i> Versiones</h3>
				@if ($versiones->count() > 1 || $d->TIDO_CODIGO)
					<div class="table-responsive"><table class="table pti-tabla">
						<thead><tr><th>Versión</th><th>Estado</th><th>Fecha</th><th>Subida por</th></tr></thead>
						<tbody>
							@foreach ($versiones as $v)
								<tr data-href="{{ route('tic.pti.documentos.show', $v->TIDO_ID) }}" @if($v->TIDO_ID === $d->TIDO_ID) style="font-weight:700" @endif>
									<td>{{ $v->TIDO_VERSION ?: '—' }}</td><td>{{ $v->TIDO_ESTADO }}</td><td>{{ $v->TIDO_FECHA?->format('d/m/Y') ?? $v->TIDO_FECHACREADO?->format('d/m/Y') }}</td><td>{{ $v->TIDO_CREADOPOR }}</td>
								</tr>
							@endforeach
						</tbody>
					</table></div>
				@else
					<p class="cp-muted">Sin código: las versiones se agrupan por código y compañía.</p>
				@endif
			</section>
		</div>
	</div>

	@if ($puedeEditar)
		@include('tic::documentos._formulario', ['d' => $d])
		<dialog class="cp-dialog" id="dlgVersion">
			<form method="POST" action="{{ route('tic.pti.documentos.version', $d->TIDO_ID) }}" enctype="multipart/form-data">@csrf
				<input type="hidden" name="_dlg" value="dlgVersion">
				<h3><i class="fas fa-code-branch"></i> Nueva versión</h3>
				<p class="cp-muted cp-small">Se crea otra fila con el mismo código y compañía. La versión {{ $d->TIDO_VERSION ?: 'actual' }} queda obsoleta.</p>
				<div class="cp-row2">
					<label class="cp-lbl">Versión nueva *<input name="version" required maxlength="20" class="form-control" value="{{ old('version') }}"></label>
					<label class="cp-lbl">Próxima revisión<input type="date" name="revision" class="form-control" value="{{ old('revision') }}"></label>
				</div>
				<label class="cp-drop"><input type="file" name="archivo" accept=".{{ implode(',.', $Docs::EXTENSIONES) }}"><i class="fas fa-cloud-arrow-up"></i><span><strong>Archivo de la versión nueva</strong></span><small>hasta 25 MB</small></label>
				<label class="cp-lbl cp-mt">o enlace (https://)<input name="enlace" type="url" maxlength="500" class="form-control" value="{{ old('enlace') }}"></label>
				<label class="cp-lbl">Qué cambió (opcional)<textarea name="descripcion" maxlength="500" rows="2" class="form-control">{{ old('descripcion') }}</textarea></label>
				<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-upload"></i> Publicar</button></footer>
			</form>
		</dialog>
	@endif
	@include('tic::administracion.partials.script')
@endsection
