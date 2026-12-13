{{-- Control Fluvial · diálogos del supervisor sobre una parada o novedad (detalle de jornada y bandeja).
     Variables: $categorias (config control_fluvial.categorias). La lógica está en oficina-jornadas.js. --}}
<dialog id="cfo-dlg-confirmar" class="cfo-dlg" aria-labelledby="cfo-con-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora">
		<h3 id="cfo-con-tit"><i class="fas fa-check"></i> Confirmar parada</h3>
		<p class="cfo-ayuda" data-resumen></p>
		<label>Zona<select class="form-control" name="zona"></select></label>
		<p class="cfo-ayuda">Las zonas se ordenan por cercanía al punto donde quedó la lancha. Si cambias la zona queda anotado.</p>
		<label>Nota (opcional)<input class="form-control" name="nota" maxlength="300" placeholder="Ej.: confirmada con el patrón por teléfono"></label>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-primary" data-ok><i class="fas fa-check"></i> Confirmar</button>
		</div>
	</form>
</dialog>

<dialog id="cfo-dlg-descartar" class="cfo-dlg" aria-labelledby="cfo-des-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora">
		<h3 id="cfo-des-tit"><i class="fas fa-xmark"></i> Descartar parada</h3>
		<p class="cfo-ayuda">Solo se descartan paradas sin conteos (la lancha se detuvo pero no subió ni bajó nada). Queda en la auditoría.</p>
		<label>Motivo<textarea class="form-control" name="nota" rows="3" maxlength="300" required placeholder="Ej.: se detuvo por el oleaje, no era punto de embarque…"></textarea></label>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-danger" data-ok><i class="fas fa-xmark"></i> Descartar</button>
		</div>
	</form>
</dialog>

<dialog id="cfo-dlg-ajuste" class="cfo-dlg" aria-labelledby="cfo-aju-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora">
		<h3 id="cfo-aju-tit"><i class="fas fa-pen-to-square"></i> Ajuste de conteo</h3>
		<p class="cfo-ayuda">Lo que contó la tripulación no se borra: el ajuste se suma (o resta) con su motivo y tu usuario.</p>
		<div class="cfo-grid">
			<label>Movimiento<select class="form-control" name="tipo"><option value="SUBE">Suben</option><option value="BAJA">Bajan</option></select></label>
			<label>Categoría<select class="form-control" name="categoria">
				@foreach ($categorias as $k => $c)<option value="{{ $k }}">{{ $c[0] }}</option>@endforeach
			</select></label>
			<label>Hoy hay<output name="actual">0</output></label>
			<label>Nuevo total<input class="form-control" name="nuevo" type="number" data-medida="no" min="0" max="9999" step="1" required></label>
			<label class="cfo-c2">Motivo<input class="form-control" name="motivo" maxlength="300" required placeholder="Ej.: el patrón reportó 2 personas más por radio"></label>
		</div>
		<p class="cfo-ayuda" data-diferencia></p>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-primary" data-ok><i class="fas fa-check"></i> Registrar ajuste</button>
		</div>
	</form>
</dialog>

<dialog id="cfo-dlg-novedad" class="cfo-dlg" aria-labelledby="cfo-nov-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora">
		<h3 id="cfo-nov-tit"><i class="fas fa-check"></i> Marcar novedad como revisada</h3>
		<label>Nota (opcional)<input class="form-control" name="nota" maxlength="300" placeholder="Ej.: se programó mantenimiento del motor"></label>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-primary" data-ok><i class="fas fa-check"></i> Revisada</button>
		</div>
	</form>
</dialog>
