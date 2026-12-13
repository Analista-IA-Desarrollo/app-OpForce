{{-- Plataforma TI · Cargar requerimientos (§3.5, html:4643-4694): pegar la tabla o subir el CSV, vista previa y crear el proyecto con sus tareas. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Cargar requerimientos TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Cargar requerimientos</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ route('tic.pti.requerimientos.plantilla') }}"><i class="fas fa-file-csv"></i> Descargar plantilla</a>
		</span>
	</div>
@endsection

@section('section')
	@php($Cat = \App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::class)
	<div class="col-xs-12 pp">
		@include('tic::pti-proyectos._nav', ['actual' => 'requerimientos', 'sinEmpresa' => true])

		<div class="pp-show">
			<div class="pp-show__main">
				<section class="eg-card pp-card">
					<h3><i class="fas fa-paste"></i> 1. Pega los requerimientos</h3>
					<p class="pp-small pp-muted" style="margin:0 0 10px">Copia la tabla desde Excel, desde la plantilla o desde la respuesta del asistente (con la fila de encabezados). Separador: tabulación, punto y coma o coma. Las filas que empiezan por «EJEMPLO» se ignoran. Máximo 150 por carga.
						Arriba de la tabla puedes poner líneas como <span class="pp-mono">Proyecto: …</span>, <span class="pp-mono">Compañía: …</span>, <span class="pp-mono">Responsable: …</span>, <span class="pp-mono">Compromiso: …</span> o <span class="pp-mono">Enlace: …</span>.</p>
					<form class="pp-form" id="rqTextoForm" onsubmit="return false">
						<div class="pp-full"><textarea id="rqTexto" rows="12" class="pp-mono" placeholder="Tipo&#9;Código&#9;Requerimiento&#9;Descripción&#9;Criterio de aceptación&#9;Prioridad&#9;Categoría&#9;Horas"></textarea></div>
						<div><label for="rqArchivo">O sube el CSV</label><input id="rqArchivo" type="file" accept=".csv,.txt,text/csv,text/plain"></div>
						<div><label for="rqHoras">Horas por requerimiento si no trae</label><input id="rqHoras" type="number" min="0" max="500" step="0.5" value="8"></div>
						<div class="pp-full" style="display:flex;gap:16px;flex-wrap:wrap">
							<label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" id="rqEstandar" checked style="width:auto"> Agregar tareas estándar (análisis, diseño, pruebas, implementación y documentación: 34 h)</label>
							<label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" id="rqAsignar" style="width:auto"> Asignar las tareas al responsable del proyecto</label>
						</div>
					</form>
					<div class="pp-acts"><button type="button" class="eg-btn eg-btn--area" id="rqPrevia"><i class="fas fa-eye"></i> Vista previa</button></div>
				</section>

				<section class="eg-card pp-card" id="rqResultado" hidden aria-live="polite">
					<h3><i class="fas fa-list-check"></i> 2. Revisa <span class="pp-sp"></span><span class="pp-small pp-muted" data-rq-resumen></span></h3>
					<div data-rq-avisos></div>
					<div class="pp-leg" data-rq-fases style="margin:0 0 10px"></div>
					<div class="pp-table"><table>
						<thead><tr><th>Código</th><th>Requerimiento</th><th class="pp-hide-sm">Tipo</th><th class="pp-hide-sm">Prioridad</th><th class="n">Horas</th></tr></thead>
						<tbody data-rq-filas></tbody>
					</table></div>
				</section>

				<details class="eg-card pp-card">
					<summary class="pp-h3" style="cursor:pointer;margin:0"><i class="fas fa-robot"></i> ¿No tienes la tabla? Pídesela a un asistente</summary>
					<p class="pp-small pp-muted" style="margin:10px 0 6px">Copia este texto, agrégale la necesidad (correo, acta o idea) y pega aquí la tabla que te devuelva.</p>
					<textarea id="rqInstrucciones" rows="10" readonly class="pp-mono" style="width:100%;border-radius:10px;border:1px solid var(--border-2,#d5dbe5);padding:8px 10px">{{ $instrucciones }}</textarea>
					<div class="pp-acts"><button type="button" class="eg-btn eg-btn--line" id="rqCopiar"><i class="far fa-copy"></i> Copiar instrucciones</button></div>
				</details>
			</div>

			<aside class="pp-show__side">
				<section class="eg-card pp-card">
					<h3><i class="fas fa-diagram-project"></i> 3. El proyecto</h3>
					<div class="pp-aviso pp-aviso--bad" id="rqErrores" hidden role="alert"></div>
					<form class="pp-form" id="rqProyecto" style="grid-template-columns:1fr" onsubmit="return false">
						<div><label for="rqNombre">Nombre del proyecto *</label><input id="rqNombre" name="Nombre" maxlength="120"><div class="pp-small pp-muted" data-rq-sugerido hidden>Nombre sugerido: revísalo.</div></div>
						<div><label for="rqEmpresa">Compañía</label><select id="rqEmpresa" name="Empresa">@foreach ($Cat::EMPRESAS as $e)<option @selected($empresa === $e)>{{ $e }}</option>@endforeach</select></div>
						<div><label for="rqLinea">Línea</label><select id="rqLinea" name="Linea">@foreach ($Cat::LINEAS_PROYECTO as $l)<option>{{ $l }}</option>@endforeach</select></div>
						<div><label for="rqResp">Responsable</label><select id="rqResp" name="Responsable"><option value="">— Sin responsable —</option>@foreach ($equipo as $id => $u)<option value="{{ $id }}" @selected($yo === $id)>{{ $u['nombre'] }}</option>@endforeach</select></div>
						<div><label for="rqPrio">Prioridad</label><select id="rqPrio" name="Prioridad">@foreach ($Cat::PRIORIDADES as $pr)<option @selected($pr === 'Media')>{{ $pr }}</option>@endforeach</select></div>
						<div><label for="rqComp">Compromiso</label><input id="rqComp" type="date" name="Compromiso"></div>
						<div><label for="rqDesc">Descripción</label><textarea id="rqDesc" name="Descripcion" rows="3" maxlength="400"></textarea></div>
						<div><label for="rqEnlace">Enlace al documento de requerimientos (opcional)</label><input id="rqEnlace" type="url" name="enlace" maxlength="500" placeholder="https://…"><div class="pp-small pp-muted">Si lo pones, queda registrado en Documentos.</div></div>
					</form>
					<div class="pp-acts"><button type="button" class="eg-btn eg-btn--area" id="rqCrear" disabled><i class="fas fa-wand-magic-sparkles"></i> Crear proyecto y tareas</button></div>
					<p class="pp-small pp-muted" style="margin:8px 0 0">Haz primero la vista previa. El proyecto queda «Planeado» y las tareas «Por hacer».</p>
				</section>
			</aside>
		</div>
	</div>
@endsection

@push('scripts')
<script>
(function () {
	var token = document.querySelector('meta[name=csrf-token]').content;
	var URL_PREVIA = @json(route('tic.pti.requerimientos.previa')), URL_CREAR = @json(route('tic.pti.requerimientos.crear'));
	var texto = document.getElementById('rqTexto'), res = document.getElementById('rqResultado'), btnCrear = document.getElementById('rqCrear');
	var pf = document.getElementById('rqProyecto'), errBox = document.getElementById('rqErrores'), listo = null;
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
	function num(n) { return Number(n || 0).toLocaleString('es-CO', { maximumFractionDigits: 1 }); }
	function opciones() { return { estandar: document.getElementById('rqEstandar').checked, horas: document.getElementById('rqHoras').value, asignar: document.getElementById('rqAsignar').checked, enlace: pf.elements.enlace.value.trim() }; }
	function post(url, cuerpo) {
		return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(cuerpo) })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
	}
	function mensajes(r) { return r.j && r.j.errors ? Object.keys(r.j.errors).reduce(function (a, k) { return a.concat(r.j.errors[k]); }, []) : [(r.j && r.j.message) || 'Ocurrió un error. Intenta de nuevo.']; }
	function errores(lista) { errBox.innerHTML = lista.map(esc).join('<br>'); errBox.hidden = !lista.length; }
	function invalidar() { listo = null; btnCrear.disabled = true; }
	texto.addEventListener('input', invalidar);
	['rqEstandar', 'rqHoras', 'rqAsignar'].forEach(function (id) { document.getElementById(id).addEventListener('change', function () { if (listo) previa(); }); });

	document.getElementById('rqArchivo').addEventListener('change', function () {
		var a = this.files && this.files[0]; if (!a) return;
		var rd = new FileReader();
		rd.onload = function () { texto.value = String(rd.result || ''); invalidar(); previa(); };
		rd.readAsText(a, 'UTF-8');
	});
	document.getElementById('rqCopiar').addEventListener('click', function () {
		var t = document.getElementById('rqInstrucciones'); t.select();
		(navigator.clipboard ? navigator.clipboard.writeText(t.value) : Promise.resolve(document.execCommand('copy')))
			.then(function () { if (window.toastr) toastr.success('Instrucciones copiadas.'); });
	});

	function previa() {
		errores([]);
		var b = document.getElementById('rqPrevia'); b.disabled = true;
		post(URL_PREVIA, { texto: texto.value, opciones: opciones() }).then(function (r) {
			if (!r.ok) { invalidar(); res.hidden = true; errores(mensajes(r)); if (window.toastr) toastr.error(mensajes(r)[0]); return; }
			var d = r.j; listo = d; btnCrear.disabled = false;
			var s = d.sugerido || {};
			if (s.Nombre && (!pf.elements.Nombre.value || pf.elements.Nombre.dataset.auto === '1')) { pf.elements.Nombre.value = s.Nombre; pf.elements.Nombre.dataset.auto = '1'; }
			pf.querySelector('[data-rq-sugerido]').hidden = !s.NombreSugerido;
			['Empresa', 'Linea', 'Prioridad', 'Compromiso', 'Descripcion'].forEach(function (k) { if (s[k]) pf.elements[k].value = s[k]; });
			if (s.Responsable) pf.elements.Responsable.value = s.Responsable;
			if (s.Enlace && !pf.elements.enlace.value) pf.elements.enlace.value = s.Enlace;
			res.querySelector('[data-rq-resumen]').textContent = d.f + ' funcionales · ' + d.nf + ' no funcionales → ' + d.tareas + ' tareas, ' + num(d.horas) + ' h estimadas';
			res.querySelector('[data-rq-avisos]').innerHTML = (d.avisos || []).length ? '<div class="pp-aviso"><b>Avisos</b><ul style="margin:4px 0 0 18px;padding:0">' + d.avisos.map(function (a) { return '<li>' + esc(a) + '</li>'; }).join('') + '</ul></div>' : '';
			res.querySelector('[data-rq-fases]').innerHTML = Object.keys(d.fases || {}).map(function (f) { return '<span class="pp-tag pp-tag--mu">' + esc(f) + ': ' + d.fases[f] + '</span>'; }).join('');
			res.querySelector('[data-rq-filas]').innerHTML = d.reqs.map(function (q) {
				return '<tr><td class="pp-mono">' + esc(q.Codigo) + '</td><td><b>' + esc(q.Titulo) + '</b>' + (q.Criterio ? '<span class="pp-small pp-muted" style="display:block">Criterio: ' + esc(q.Criterio) + '</span>' : '') + '</td>'
					+ '<td class="pp-hide-sm">' + esc(q.Tipo) + (q.Categoria ? '<span class="pp-small pp-muted" style="display:block">' + esc(q.Categoria) + '</span>' : '') + '</td><td class="pp-hide-sm">' + esc(q.Prioridad) + '</td><td class="n">' + (q.Horas ? num(q.Horas) : '<span class="pp-muted">' + num(document.getElementById('rqHoras').value || 8) + '</span>') + '</td></tr>';
			}).join('');
			res.hidden = false;
		}).catch(function () { errores(['Sin conexión. Intenta de nuevo.']); }).finally(function () { b.disabled = false; });
	}
	document.getElementById('rqPrevia').addEventListener('click', previa);
	pf.elements.Nombre.addEventListener('input', function () { this.dataset.auto = ''; });

	btnCrear.addEventListener('click', function () {
		if (!listo) return;
		errores([]);
		var p = {}; ['Nombre', 'Empresa', 'Linea', 'Responsable', 'Prioridad', 'Compromiso', 'Descripcion'].forEach(function (k) { p[k] = pf.elements[k].value; });
		if (!p.Nombre.trim()) { errores(['Escribe el nombre del proyecto.']); pf.elements.Nombre.focus(); return; }
		if (!window.confirm('Se creará el proyecto «' + p.Nombre + '» con ' + listo.tareas + ' tareas. ¿Continuar?')) return;
		btnCrear.disabled = true;
		post(URL_CREAR, { proyecto: p, texto: texto.value, opciones: opciones() }).then(function (r) {
			if (!r.ok) { btnCrear.disabled = false; errores(mensajes(r)); return; }
			window.location = r.j.url;
		}).catch(function () { btnCrear.disabled = false; errores(['Sin conexión. Intenta de nuevo.']); });
	});
})();
</script>
@endpush
