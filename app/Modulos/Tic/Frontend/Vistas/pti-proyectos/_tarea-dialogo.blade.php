{{--
	Plataforma TI · Ventana para crear o editar una tarea (§1.5). La usan el tablero y la ficha del proyecto.
	Variables: $equipo, $fases, $proyectosLista, $edita, $admin. Datos de cada tarea en window.ppTareas[id] (TareasControlador::json).
	Abrir: botón con data-pp-tarea="<id>" (editar) o data-pp-tarea="" data-pp-proyecto="<TIPR_ID>" (nueva).
--}}
@php($Cat = \App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::class)
<dialog class="pp-dialog" id="ppTareaDlg" aria-labelledby="ppTareaTit">
	<form class="pp-dialog__in" id="ppTareaForm" novalidate
		data-crear="{{ route('tic.pti.tareas.store') }}" data-base="{{ url('tic/pti/tareas') }}">
		<div class="pp-dialog__head">
			<h3 id="ppTareaTit">Tarea</h3>
			<span class="pp-mono pp-muted" data-t-codigo></span>
			<button type="button" class="pp-x" data-pp-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
		</div>
		<div class="pp-aviso pp-aviso--bad" data-t-errores hidden role="alert"></div>
		<fieldset class="pp-form" style="border:0;padding:0;margin:0" @disabled(! $edita)>
			<div class="pp-full"><label for="tTitulo">Título *</label><input id="tTitulo" name="Titulo" maxlength="200" required></div>
			<div class="pp-full">
				<label for="tProy">Proyecto</label>
				<select id="tProy" name="ProyectoID">
					<option value="">— Sin proyecto (tarea suelta) —</option>
					@foreach ($proyectosLista as $pl)<option value="{{ $pl->TIPR_ID }}">{{ $pl->codigo }} · {{ $pl->TIPR_NOMBRE }}</option>@endforeach
				</select>
			</div>
			<div data-t-suelta><label for="tEmp">Compañía</label><select id="tEmp" name="Empresa">@foreach ($Cat::EMPRESAS as $e)<option>{{ $e }}</option>@endforeach</select></div>
			<div data-t-suelta><label for="tLinea">Línea</label><select id="tLinea" name="Linea">@foreach ($Cat::LINEAS_PROYECTO as $l)<option>{{ $l }}</option>@endforeach</select></div>
			<div>
				<label for="tResp">Responsable</label>
				<select id="tResp" name="Responsable">
					<option value="">— Sin asignar —</option>
					<option value="correo" data-t-correo hidden></option>
					@foreach ($equipo as $id => $u)<option value="{{ $id }}">{{ $u['nombre'] }}</option>@endforeach
				</select>
			</div>
			<div><label for="tEstado">Estado</label><select id="tEstado" name="Estado">@foreach ($Cat::ESTADOS_TAREA as $e)<option>{{ $e }}</option>@endforeach</select></div>
			<div><label for="tPrio">Prioridad</label><select id="tPrio" name="Prioridad">@foreach ($Cat::PRIORIDADES as $pr)<option @selected($pr === 'Media')>{{ $pr }}</option>@endforeach</select></div>
			<div><label for="tFase">Fase</label><select id="tFase" name="Fase"><option value="">—</option>@foreach ($fases as $fa)<option>{{ $fa }}</option>@endforeach</select></div>
			<div><label for="tComp">Compromiso</label><input id="tComp" type="date" name="Compromiso"></div>
			<div><label for="tHoras">Horas estimadas</label><input id="tHoras" type="number" name="HorasEst" min="0" max="5000" step="0.5"></div>
			<div class="pp-full"><label for="tDesc">Descripción</label><textarea id="tDesc" name="Descripcion" rows="4" maxlength="4000"></textarea></div>
			<div class="pp-full pp-small pp-muted" data-t-info></div>
		</fieldset>
		<div class="pp-acts">
			@if ($admin)<button type="button" class="eg-btn pp-btn--bad" data-t-borrar hidden><i class="fas fa-trash"></i> Eliminar</button>@endif
			<span class="pp-sp"></span>
			<button type="button" class="eg-btn eg-btn--line" data-pp-cerrar>{{ $edita ? 'Cancelar' : 'Cerrar' }}</button>
			@if ($edita)<button type="submit" class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button>@endif
		</div>
	</form>
</dialog>

@push('scripts')
<script>
(function () {
	var dlg = document.getElementById('ppTareaDlg'); if (!dlg || !dlg.showModal) return;
	var f = document.getElementById('ppTareaForm'), token = document.querySelector('meta[name=csrf-token]').content;
	var errBox = f.querySelector('[data-t-errores]'), optCorreo = f.querySelector('[data-t-correo]'), borrar = f.querySelector('[data-t-borrar]');
	var actual = null;
	function sueltas() { var s = !f.elements.ProyectoID.value; f.querySelectorAll('[data-t-suelta]').forEach(function (el) { el.hidden = !s; }); }
	f.elements.ProyectoID.addEventListener('change', sueltas);
	function fecha(s) { return s ? s.split('-').reverse().join('/') : ''; }
	window.ppAbrirTarea = function (id, proyecto) {
		var t = id ? (window.ppTareas || {})[id] : null;
		actual = t ? t.id : null;
		f.reset(); errBox.hidden = true;
		optCorreo.hidden = true; optCorreo.textContent = '';
		document.getElementById('ppTareaTit').textContent = t ? 'Editar tarea' : 'Nueva tarea';
		f.querySelector('[data-t-codigo]').textContent = t ? t.codigo : '';
		if (borrar) borrar.hidden = !t;
		var d = t || { ProyectoID: proyecto || '', Estado: 'Por hacer', Prioridad: 'Media' };
		if (d.Responsable === 'correo') { optCorreo.hidden = false; optCorreo.textContent = (d.responsableNombre || 'Correo importado') + ' (ya no es usuario)'; }
		['Titulo', 'ProyectoID', 'Empresa', 'Linea', 'Responsable', 'Estado', 'Prioridad', 'Fase', 'Compromiso', 'HorasEst', 'Descripcion'].forEach(function (k) {
			var el = f.elements[k]; if (!el) return;
			if (d[k] !== undefined && d[k] !== null) el.value = d[k];
		});
		var info = [];
		if (t) {
			if (t.Inicio) info.push('Inicio: ' + fecha(t.Inicio));
			if (t.Cierre) info.push('Hecha el ' + fecha(t.Cierre));
			info.push('Horas reales (automáticas): ' + Number(t.horasReal || 0).toLocaleString('es-CO', { maximumFractionDigits: 1 }));
		}
		f.querySelector('[data-t-info]').textContent = info.join(' · ');
		sueltas();
		dlg.showModal();
		setTimeout(function () { f.elements.Titulo.focus(); }, 30);
	};
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-pp-tarea]');
		if (b) { e.preventDefault(); window.ppAbrirTarea(b.getAttribute('data-pp-tarea'), b.getAttribute('data-pp-proyecto')); return; }
		if (e.target.closest('[data-pp-cerrar]')) { var d = e.target.closest('dialog'); if (d) d.close(); }
	});
	function errores(lista) { errBox.innerHTML = ''; lista.forEach(function (m) { var p = document.createElement('div'); p.textContent = m; errBox.appendChild(p); }); errBox.hidden = false; }
	function enviar(url, cuerpo) {
		return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(cuerpo) })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
	}
	function resultado(r) {
		if (r.ok) { if (window.toastr) toastr.success(r.j.mensaje || 'Listo.'); dlg.close(); setTimeout(function () { window.location.reload(); }, 400); return; }
		if (r.status === 422 && r.j.errors) { errores(Object.keys(r.j.errors).reduce(function (a, k) { return a.concat(r.j.errors[k]); }, [])); return; }
		errores([r.j.message || 'No se pudo guardar la tarea.']);
	}
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		var d = {}; ['Titulo', 'ProyectoID', 'Empresa', 'Linea', 'Responsable', 'Estado', 'Prioridad', 'Fase', 'Compromiso', 'HorasEst', 'Descripcion'].forEach(function (k) { d[k] = f.elements[k].value; });
		if (!d.Titulo.trim()) { errores(['Escribe el título de la tarea.']); return; }
		var btn = f.querySelector('button[type=submit]'); if (btn) btn.disabled = true;
		if (actual) d._method = 'PUT';
		enviar(actual ? f.dataset.base + '/' + actual : f.dataset.crear, d).then(resultado)
			.catch(function () { errores(['Sin conexión. Intenta de nuevo.']); }).finally(function () { if (btn) btn.disabled = false; });
	});
	if (borrar) borrar.addEventListener('click', function () {
		if (!actual || !window.confirm('¿Eliminar esta tarea con sus comentarios? Sus requerimientos quedan sin tarea.')) return;
		enviar(f.dataset.base + '/' + actual, { _method: 'DELETE' }).then(resultado).catch(function () { errores(['Sin conexión. Intenta de nuevo.']); });
	});
})();
</script>
@endpush
