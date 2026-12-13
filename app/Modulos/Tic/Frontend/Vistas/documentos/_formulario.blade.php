{{-- Formulario de documento (crear o editar). $d = documento o null. --}}
@php($Docs = \App\Modulos\Tic\Backend\Servicios\Documentos\DocumentosServicio::class)
<dialog class="cp-dialog cp-dialog--wide" id="dlgDoc">
	<form method="POST" action="{{ $d ? route('tic.pti.documentos.update', $d->TIDO_ID) : route('tic.pti.documentos.store') }}" enctype="multipart/form-data">@csrf
		@if ($d) @method('PUT') @endif
		<input type="hidden" name="_dlg" value="dlgDoc">
		<h3><i class="fas fa-file-lines"></i> {{ $d ? 'Editar documento' : 'Nuevo documento' }}</h3>
		@if ($d && $d->TIDO_ORIGEN === 'Drive')
			<p class="pti-nota"><i class="fab fa-google-drive"></i> Importado de Drive ({{ $d->TIDO_RUTA }}). Desde ahora se mantiene en {{ config('areas.brand.name', 'OpForce') }}.</p>
		@endif
		<label class="cp-lbl">Nombre *<input name="nombre" required maxlength="200" class="form-control" value="{{ old('nombre', $d?->TIDO_NOMBRE) }}"></label>
		<div class="pti-row3">
			<label class="cp-lbl">Tipo *<select name="tipo" required class="form-control"><option value="">— elegir —</option>@foreach ($tipos as $t)<option @selected(old('tipo', $d?->TIDO_TIPO) === $t)>{{ $t }}</option>@endforeach</select></label>
			<label class="cp-lbl">Compañía *<select name="empresa" required class="form-control">
				<option value="">— elegir —</option>
				@foreach (\App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::EMPRESAS as $e)<option @selected(old('empresa', $d ? $Docs::empresa($d) : '') === $e)>{{ $e }}</option>@endforeach
				<option value="Todas" @selected(old('empresa', $d ? $Docs::empresa($d) : '') === 'Todas')>Todas (aplica a las tres)</option>
			</select></label>
			<label class="cp-lbl">Estado<select name="estado" class="form-control">@foreach ($estados as $e)<option @selected(old('estado', $d?->TIDO_ESTADO ?? 'Vigente') === $e)>{{ $e }}</option>@endforeach</select></label>
		</div>
		<div class="pti-row3">
			<label class="cp-lbl">Código <small class="cp-muted">(ej. POL-TI-001)</small><input name="codigo" maxlength="40" class="form-control" value="{{ old('codigo', $d?->TIDO_CODIGO) }}"></label>
			<label class="cp-lbl">Versión<input name="version" maxlength="20" class="form-control" value="{{ old('version', $d?->TIDO_VERSION) }}"></label>
			<label class="cp-lbl">Proceso<input name="proceso" maxlength="80" class="form-control" value="{{ old('proceso', $d?->TIDO_PROCESO) }}"></label>
		</div>
		<div class="pti-row3">
			<label class="cp-lbl">Responsable<select name="responsable" class="form-control"><option value="">— sin responsable —</option>@foreach ($responsables as $u)<option value="{{ $u->id }}" @selected((int) old('responsable', $d?->TIDO_RESPONSABLE) === $u->id)>{{ $u->name }}</option>@endforeach</select></label>
			<label class="cp-lbl">Fecha<input type="date" name="fecha" class="form-control" value="{{ old('fecha', $d?->TIDO_FECHA?->format('Y-m-d')) }}"></label>
			<label class="cp-lbl">Próxima revisión<input type="date" name="revision" class="form-control" value="{{ old('revision', $d?->TIDO_REVISION?->format('Y-m-d')) }}"></label>
		</div>
		<label class="cp-drop"><input type="file" name="archivo" accept=".{{ implode(',.', $Docs::EXTENSIONES) }}"><i class="fas fa-cloud-arrow-up"></i><span><strong>{{ $d && $d->TIDO_ARCHIVO ? 'Reemplazar el archivo' : 'Sube el archivo' }}</strong></span><small>PDF, Word, Excel, PowerPoint, imagen o zip · hasta 25 MB</small></label>
		<label class="cp-lbl cp-mt">Enlace <small class="cp-muted">(opcional, https://)</small><input name="enlace" type="url" maxlength="500" class="form-control" value="{{ old('enlace', $d?->TIDO_ENLACE) }}"></label>
		<details class="pti-mas" @if(old('etiquetas') || old('entidad') || old('alcance') || old('descripcion') || ($d && ($d->TIDO_ETIQUETAS || $d->TIDO_DESCRIPCION || $d->TIDO_ENTIDAD || $d->TIDO_ALCANCE))) open @endif>
			<summary>Más datos (etiquetas, entidad auditora, alcance, descripción)</summary>
			<div class="cp-row2">
				<label class="cp-lbl">Etiquetas<input name="etiquetas" maxlength="200" class="form-control" value="{{ old('etiquetas', $d?->TIDO_ETIQUETAS) }}"></label>
				<label class="cp-lbl">Entidad auditora<input name="entidad" maxlength="100" class="form-control" value="{{ old('entidad', $d?->TIDO_ENTIDAD) }}"></label>
			</div>
			<label class="cp-lbl">Alcance<input name="alcance" maxlength="300" class="form-control" value="{{ old('alcance', $d?->TIDO_ALCANCE) }}"></label>
			<label class="cp-lbl">Descripción<textarea name="descripcion" maxlength="500" rows="3" class="form-control">{{ old('descripcion', $d?->TIDO_DESCRIPCION) }}</textarea></label>
		</details>
		<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
	</form>
</dialog>
