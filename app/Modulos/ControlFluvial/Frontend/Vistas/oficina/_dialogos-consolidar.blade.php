{{-- Control Fluvial · Fase 3: pasar una jornada a TIEMPOS_FLUVIALES (vista previa) y revertir.
     Variables: $j (Jornada), $rutasLista. La lógica está en oficina-jornadas.js. --}}
<dialog id="cfo-dlg-consolidar" class="cfo-dlg cfo-dlg--ancho" aria-labelledby="cfo-cons-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora">
		<h3 id="cfo-cons-tit"><i class="fas fa-file-import"></i> Pasar a Viajes registrados</h3>
		<p class="cfo-ayuda">Cada viaje se vuelve una fila de «Viajes registrados» (la misma del registro manual, el panel y los reportes).
			Las cantidades son lo que subió en el viaje; remesas, agrícolas y construcción van en kg. Las horas de motor se reparten entre los viajes según su duración.</p>
		<div class="cfo-grid cfo-grid--3">
			<label>Ruta<select class="form-control" name="ruta_id">
				<option value="">— Elegir —</option>
				@foreach ($rutasLista as $r)
					<option value="{{ $r->RUTA_ID }}" @selected($r->RUTA_ID == $j->RUTA_ID)>{{ $r->RUTA_SERVICIO ? $r->RUTA_SERVICIO.' · ' : '' }}{{ $r->RUTA_NOMBRE }}{{ $r->RUTA_CODIGO ? ' ('.$r->RUTA_CODIGO.')' : ' — sin código' }}</option>
				@endforeach
			</select></label>
			<label>Horómetro inicial<input class="form-control" name="horometro_ini" type="number" data-medida="no" step="0.1" min="0" value="{{ $j->JORN_HOROMETROINI }}"></label>
			<label>Horómetro final<input class="form-control" name="horometro_fin" type="number" data-medida="no" step="0.1" min="0" value="{{ $j->JORN_HOROMETROFIN }}"></label>
		</div>
		<p class="cfo-ayuda">Si corriges la ruta o el horómetro (por ejemplo, leyéndolo en la foto), el cambio queda anotado en la jornada.</p>
		<div data-previa aria-live="polite"><p class="cfo-ayuda"><i class="fas fa-spinner fa-spin"></i> Revisando…</p></div>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-primary" data-ok disabled><i class="fas fa-file-import"></i> Pasar</button>
		</div>
	</form>
</dialog>

<dialog id="cfo-dlg-revertir" class="cfo-dlg" aria-labelledby="cfo-rev-tit">
	<form method="dialog" class="cfo-dlg__cuerpo eg-sin-mejora">
		<h3 id="cfo-rev-tit"><i class="fas fa-rotate-left"></i> Revertir consolidación</h3>
		<p class="cfo-ayuda">Se retiran (borrado lógico, recuperables desde la papelera de Viajes registrados) las filas que creó esta jornada y la jornada vuelve a «Cerrada» para corregirla. Si alguien editó esas filas a mano, esos cambios se pierden.</p>
		<label>Motivo<textarea class="form-control" name="motivo" rows="3" maxlength="300" required placeholder="Ej.: faltó un conteo de remesa en el viaje 2"></textarea></label>
		<div class="cfo-dlg__acciones">
			<button type="button" class="btn btn-default" data-cfo-cerrar>Cancelar</button>
			<button type="button" class="btn btn-danger" data-ok><i class="fas fa-rotate-left"></i> Revertir</button>
		</div>
	</form>
</dialog>
