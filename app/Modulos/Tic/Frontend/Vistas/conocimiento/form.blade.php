{{-- TIC · Escribir o editar un artículo de «Manuales y guías»: 4 pasos (qué es, de qué proceso, nombre, contenido),
     con plantilla por tipo, botones de formato y vista de cómo se verá la tarjeta en la biblioteca. --}}
@extends('nucleo.layouts.menu')
@section('title', $a->exists ? '/ Editar artículo' : '/ Nuevo artículo')

@section('page_heading')
	<div class="row"><span id="titulo">{{ $a->exists ? 'Editar artículo' : 'Nuevo artículo' }}</span></div>
@endsection

@php
	// Qué es cada tipo, con un ejemplo de título y una plantilla para empezar a escribir
	$ayudaTipos = [
		'manual' => ['texto' => 'Un módulo completo, paso a paso. Ideal con un PDF.', 'ejemplo' => 'Ej.: Manual de Compras',
			'plantilla' => "## ¿Para qué sirve?\nEscribe en una frase para qué le sirve a quien lo lea.\n\n## ¿Dónde está?\nMenú › …\n\n## Paso a paso\n1. Entra a …\n2. Toca **…**\n3. …\n\n## Recuerda\n- …"],
		'guia' => ['texto' => 'Una tarea puntual en pocos pasos.', 'ejemplo' => 'Ej.: Cómo cambiar mi contraseña',
			'plantilla' => "## Antes de empezar\n- Necesitas …\n\n## Pasos\n1. Entra a …\n2. Toca **…**\n3. Listo: …"],
		'faq' => ['texto' => 'Una pregunta común y su respuesta corta.', 'ejemplo' => 'Ej.: ¿Por qué no me llegan los avisos?',
			'plantilla' => "**Respuesta corta:** …\n\n## Si aún no funciona\n1. …\n2. Pide ayuda en **Tecnología › Mesa de servicios**."],
		'politica' => ['texto' => 'Una regla o norma que todos deben cumplir.', 'ejemplo' => 'Ej.: Uso de equipos de la empresa',
			'plantilla' => "## Objetivo\n…\n\n## A quién aplica\n…\n\n## La regla\n1. …\n2. …\n\n## Si no se cumple\n…"],
	];
	$tipoSel = old('TIAR_TIPO', $a->TIAR_TIPO ?: 'manual');
	$procSel = (string) old('TIAR_PROCESO', $a->TIAR_PROCESO);
	$estadoSel = old('TIAR_ESTADO', $a->TIAR_ESTADO ?: 'publicado');
@endphp

@section('section')
	<div class="col-xs-12">
		<form method="POST" action="{{ $a->exists ? route('tic.conocimiento.update', $a->TIAR_ID) : route('tic.conocimiento.store') }}" enctype="multipart/form-data" class="cp-new kb-form" data-kb>
			@csrf
			@if ($a->exists) @method('PUT') @endif
			<div class="cp-new__main">

				{{-- 1 · Qué es --}}
				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">1</span><div><h3>¿Qué vas a crear?</h3><p>Elige el que más se parezca. Puedes cambiarlo después.</p></div></header>
					<div class="kb-tipos" role="radiogroup" aria-label="Tipo de artículo">
						@foreach ($tipos as $k => $t)
							<label class="kb-tipo">
								<input type="radio" name="TIAR_TIPO" value="{{ $k }}" @checked($tipoSel === $k) data-ejemplo="{{ $ayudaTipos[$k]['ejemplo'] ?? '' }}" data-plantilla="{{ $ayudaTipos[$k]['plantilla'] ?? '' }}" data-icono="{{ $t['icon'] }}" data-nombre="{{ $t['label'] }}">
								<span class="kb-tipo__ico"><i class="{{ $t['icon'] }}"></i></span>
								<b>{{ $t['label'] }}</b>
								<small>{{ $ayudaTipos[$k]['texto'] ?? '' }}</small>
							</label>
						@endforeach
					</div>
				</section>

				{{-- 2 · Proceso --}}
				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">2</span><div><h3>¿De qué proceso es?</h3><p>Así lo encuentran en el filtro de la biblioteca.</p></div></header>
					<div class="kb-procs" role="radiogroup" aria-label="Proceso">
						<label class="kb-proc" style="--c: #64748b"><input type="radio" name="TIAR_PROCESO" value="" @checked($procSel === '') data-nombre="General" data-icono="fas fa-globe"><span><i class="fas fa-globe"></i> General</span></label>
						@foreach ($dominios as $k => $d)
							<label class="kb-proc" style="--c: {{ $d['color'] ?? '#1b6aa8' }}"><input type="radio" name="TIAR_PROCESO" value="{{ $k }}" @checked($procSel === $k) data-nombre="{{ $d['short'] ?? $d['name'] }}" data-icono="{{ $d['icon'] ?? 'fas fa-folder' }}"><span><i class="{{ $d['icon'] ?? 'fas fa-folder' }}"></i> {{ $d['name'] }}</span></label>
						@endforeach
					</div>
				</section>

				{{-- 3 · Nombre --}}
				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">3</span><div><h3>Ponle un nombre</h3><p>Escríbelo como lo buscaría la persona que lo necesita.</p></div></header>
					<div class="tic-fields">
						<label><span class="kb-lbl">Título <em class="kb-req">obligatorio</em></span>
							<input name="TIAR_TITULO" required maxlength="200" value="{{ old('TIAR_TITULO', $a->TIAR_TITULO) }}" placeholder="{{ $ayudaTipos[$tipoSel]['ejemplo'] ?? '' }}" data-titulo autocomplete="off">
						</label>
						<label><span class="kb-lbl">¿Para qué sirve? <span class="kb-cuenta" data-cuenta>0 / 400</span></span>
							<input name="TIAR_RESUMEN" maxlength="400" value="{{ old('TIAR_RESUMEN', $a->TIAR_RESUMEN) }}" placeholder="Una frase. Ej.: Pide lo que necesitas y sigue tu pedido hasta que llegue." data-resumen autocomplete="off">
						</label>
					</div>
					@error('TIAR_TITULO')<p class="kb-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</p>@enderror
				</section>

				{{-- 4 · Contenido --}}
				<section class="eg-card cp-step">
					<header class="cp-step__head"><span class="cp-step__n">4</span><div><h3>Agrega el contenido</h3><p>Sube el archivo, escribe los pasos, o las dos cosas.</p></div></header>
					@error('contenido')<p class="kb-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</p>@enderror

					<label class="kb-drop" data-drop>
						<input type="file" name="archivo" accept=".pdf,.mp4,.webm,.png,.jpg,.jpeg,.docx,.xlsx,.pptx" data-archivo>
						<span class="kb-drop__ico"><i class="fas fa-cloud-arrow-up"></i></span>
						<span class="kb-drop__txt" data-drop-txt>
							<b>Arrastra aquí el archivo o toca para buscarlo</b>
							<small>PDF, video, Word, Excel, PowerPoint o imagen · hasta 50 MB</small>
						</span>
						@if ($a->TIAR_ARCHIVO)
							<span class="kb-drop__actual"><i class="fas fa-paperclip"></i> Ya tiene: <b>{{ $a->TIAR_ARCHIVONOMBRE }}</b> · sube otro para cambiarlo</span>
						@endif
					</label>
					@error('archivo')<p class="kb-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</p>@enderror

					<div class="tic-editor kb-editor" data-editor data-preview="{{ route('tic.conocimiento.preview') }}">
						<div class="kb-editor__bar">
							<div class="kb-editor__tabs">
								<button type="button" class="is-active" data-tab="escribir"><i class="fas fa-pen"></i> Escribir</button>
								<button type="button" data-tab="ver"><i class="far fa-eye"></i> Así se verá</button>
							</div>
							<div class="kb-editor__tools" data-tools>
								<button type="button" data-md="titulo" title="Subtítulo"><i class="fas fa-heading"></i><span>Subtítulo</span></button>
								<button type="button" data-md="negrita" title="Negrita"><i class="fas fa-bold"></i><span>Negrita</span></button>
								<button type="button" data-md="pasos" title="Pasos numerados"><i class="fas fa-list-ol"></i><span>Pasos</span></button>
								<button type="button" data-md="lista" title="Lista con viñetas"><i class="fas fa-list-ul"></i><span>Lista</span></button>
								<button type="button" data-md="enlace" title="Enlace"><i class="fas fa-link"></i><span>Enlace</span></button>
								<button type="button" class="kb-plantilla" data-plantilla-btn title="Llenar con una estructura de ejemplo"><i class="fas fa-wand-magic-sparkles"></i><span>Usar plantilla</span></button>
							</div>
						</div>
						<textarea name="TIAR_CONTENIDO" rows="16" data-texto placeholder="Escribe aquí los pasos con tus palabras.&#10;&#10;¿No sabes por dónde empezar? Toca «Usar plantilla».">{{ old('TIAR_CONTENIDO', $a->TIAR_CONTENIDO) }}</textarea>
						<div class="tic-doc__body tic-editor__preview" data-vista hidden></div>
					</div>
				</section>
			</div>

			<aside class="cp-new__side">
				<section class="eg-card cp-step tic-sticky kb-lado">
					<h4 class="kb-lado__h">Así aparecerá en la biblioteca</h4>
					<div class="tic-art kb-muestra" data-muestra style="--c: #64748b; --i: 0;">
						<span class="tic-art__tipo"><i data-m-tipo-ico class="fas fa-book"></i> <span data-m-tipo>Manual</span></span>
						<h3 data-m-titulo>Tu título</h3>
						<p data-m-resumen>Para qué sirve, en una frase.</p>
						<footer><span><i data-m-proc-ico class="fas fa-globe"></i> <span data-m-proc>General</span></span><span data-m-clip hidden><i class="fas fa-paperclip"></i></span></footer>
					</div>

					<ul class="kb-falta" data-falta>
						<li data-ok="titulo"><i></i> Tiene título</li>
						<li data-ok="resumen"><i></i> Dice para qué sirve</li>
						<li data-ok="contenido"><i></i> Tiene archivo o pasos</li>
					</ul>

					<div class="kb-estado" role="radiogroup" aria-label="Quién lo ve">
						<label><input type="radio" name="TIAR_ESTADO" value="publicado" @checked($estadoSel === 'publicado')><span><i class="fas fa-globe"></i><b>Publicar ya</b><small>Lo ve todo el que entra a la biblioteca</small></span></label>
						<label><input type="radio" name="TIAR_ESTADO" value="borrador" @checked($estadoSel === 'borrador')><span><i class="fas fa-pen-ruler"></i><b>Borrador</b><small>Solo lo ve TIC mientras lo terminas</small></span></label>
					</div>

					<button class="eg-btn eg-btn--area cp-submit" data-enviar><i class="fas fa-check"></i> <span data-enviar-txt>Publicar</span></button>
					<a class="kb-cancelar" href="{{ $a->exists ? route('tic.conocimiento.show', $a->TIAR_ID) : route('tic.conocimiento.index') }}">Cancelar</a>
				</section>
			</aside>
		</form>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var f = document.querySelector('[data-kb]'); if (!f) return;
	var $ = function (s) { return f.querySelector(s); };
	var titulo = $('[data-titulo]'), resumen = $('[data-resumen]'), txt = $('[data-texto]'), arch = $('[data-archivo]'), ed = $('[data-editor]'), vista = $('[data-vista]');
	var tieneArchivo = {{ $a->TIAR_ARCHIVO ? 'true' : 'false' }};
	var tipo = function () { return f.querySelector('input[name="TIAR_TIPO"]:checked'); };
	var proc = function () { return f.querySelector('input[name="TIAR_PROCESO"]:checked'); };

	// Vista de la tarjeta y lista de lo que falta
	function pinta() {
		var t = tipo(), p = proc(), m = $('[data-muestra]');
		if (t) { $('[data-m-tipo]').textContent = t.dataset.nombre; $('[data-m-tipo-ico]').className = t.dataset.icono; titulo.placeholder = t.dataset.ejemplo; }
		if (p) { $('[data-m-proc]').textContent = p.dataset.nombre; $('[data-m-proc-ico]').className = p.dataset.icono; m.style.setProperty('--c', p.closest('.kb-proc').style.getPropertyValue('--c')); }
		$('[data-m-titulo]').textContent = titulo.value.trim() || 'Tu título';
		$('[data-m-resumen]').textContent = resumen.value.trim() || 'Para qué sirve, en una frase.';
		var hayArchivo = tieneArchivo || (arch.files && arch.files.length > 0);
		$('[data-m-clip]').hidden = !hayArchivo;
		$('[data-cuenta]').textContent = resumen.value.length + ' / 400';
		var ok = { titulo: !!titulo.value.trim(), resumen: !!resumen.value.trim(), contenido: hayArchivo || !!txt.value.trim() };
		f.querySelectorAll('[data-ok]').forEach(function (li) { li.classList.toggle('is-ok', ok[li.dataset.ok]); });
		var pub = (f.querySelector('input[name="TIAR_ESTADO"]:checked') || {}).value === 'publicado';
		$('[data-enviar-txt]').textContent = pub ? 'Publicar' : 'Guardar borrador';
	}
	f.addEventListener('input', pinta); f.addEventListener('change', pinta);

	// Archivo: arrastrar y soltar, y mostrar cuál se eligió
	var drop = $('[data-drop]'), dropTxt = $('[data-drop-txt]');
	['dragenter', 'dragover'].forEach(function (e) { drop.addEventListener(e, function (ev) { ev.preventDefault(); drop.classList.add('is-sobre'); }); });
	['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('is-sobre'); }); });
	drop.addEventListener('drop', function (ev) { ev.preventDefault(); if (ev.dataTransfer.files.length) { arch.files = ev.dataTransfer.files; arch.dispatchEvent(new Event('change', { bubbles: true })); } });
	arch.addEventListener('change', function () {
		var a = arch.files[0]; drop.classList.toggle('is-lleno', !!a);
		if (!a) return;
		var mb = a.size / 1048576, ext = (a.name.split('.').pop() || '').toLowerCase();
		var ico = { pdf: 'fa-file-pdf', mp4: 'fa-file-video', webm: 'fa-file-video', docx: 'fa-file-word', xlsx: 'fa-file-excel', pptx: 'fa-file-powerpoint', png: 'fa-file-image', jpg: 'fa-file-image', jpeg: 'fa-file-image' }[ext] || 'fa-file';
		drop.querySelector('.kb-drop__ico i').className = 'fas ' + ico;
		dropTxt.innerHTML = '';
		var b = document.createElement('b'); b.textContent = a.name;
		var s = document.createElement('small'); s.textContent = (mb >= 1 ? mb.toFixed(1) + ' MB' : Math.max(1, Math.round(a.size / 1024)) + ' KB') + (mb > 50 ? ' · pesa más de 50 MB, no se podrá subir' : ' · toca para cambiarlo');
		drop.classList.toggle('is-error', mb > 50);
		dropTxt.appendChild(b); dropTxt.appendChild(s);
	});

	// Botones de formato: insertan el código para que nadie tenga que saberlo
	function envolver(antes, despues, ejemplo) {
		var i = txt.selectionStart, j = txt.selectionEnd, sel = txt.value.slice(i, j) || ejemplo;
		txt.setRangeText(antes + sel + despues, i, j, 'end');
		if (i === j) { txt.selectionStart = i + antes.length; txt.selectionEnd = i + antes.length + sel.length; }
		txt.focus(); pinta();
	}
	function lineas(fn, ejemplo) {
		var i = txt.selectionStart, j = txt.selectionEnd;
		var ini = txt.value.lastIndexOf('\n', i - 1) + 1, fin = j > i ? j : txt.value.indexOf('\n', i);
		if (fin < 0) fin = txt.value.length;
		var sel = txt.value.slice(ini, fin) || ejemplo;
		txt.setRangeText(sel.split('\n').map(fn).join('\n'), ini, fin, 'end'); txt.focus(); pinta();
	}
	$('[data-tools]').addEventListener('click', function (e) {
		var b = e.target.closest('[data-md]'); if (!b) return;
		({
			titulo: function () { lineas(function (l) { return '## ' + l.replace(/^#+\s*/, ''); }, 'Subtítulo'); },
			negrita: function () { envolver('**', '**', 'texto importante'); },
			pasos: function () { var n = 0; lineas(function (l) { return (++n) + '. ' + l.replace(/^(\d+\.|-)\s*/, ''); }, 'Primer paso\nSegundo paso'); },
			lista: function () { lineas(function (l) { return '- ' + l.replace(/^(\d+\.|-)\s*/, ''); }, 'Un punto\nOtro punto'); },
			enlace: function () { envolver('[', '](https://)', 'texto del enlace'); },
		})[b.dataset.md]();
	});
	$('[data-plantilla-btn]').addEventListener('click', function () {
		var t = tipo(); if (!t) return;
		if (txt.value.trim() && !confirm('¿Cambiar lo que escribiste por la plantilla de «' + t.dataset.nombre + '»?')) return;
		txt.value = t.dataset.plantilla; txt.focus(); pinta();
	});

	// Escribir / Así se verá
	ed.querySelectorAll('[data-tab]').forEach(function (b) {
		b.addEventListener('click', function () {
			ed.querySelectorAll('[data-tab]').forEach(function (x) { x.classList.toggle('is-active', x === b); });
			var ver = b.dataset.tab === 'ver';
			txt.hidden = ver; vista.hidden = !ver; $('[data-tools]').hidden = ver;
			if (ver) {
				vista.innerHTML = '<p class="cp-muted">Cargando…</p>';
				fetch(ed.dataset.preview, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: JSON.stringify({ texto: txt.value }) })
					.then(function (r) { return r.json(); }).then(function (d) { vista.innerHTML = d.html || '<p class="cp-muted">Todavía no has escrito nada.</p>'; });
			}
		});
	});

	// Antes de enviar: que tenga archivo o texto
	f.addEventListener('submit', function (e) {
		if (!tieneArchivo && !(arch.files && arch.files.length) && !txt.value.trim()) {
			e.preventDefault(); drop.classList.add('is-error'); drop.scrollIntoView({ behavior: 'smooth', block: 'center' });
			dropTxt.querySelector('small').textContent = 'Sube un archivo o escribe los pasos abajo para poder guardar.';
		}
	});
	pinta();
})();
</script>
@endpush
