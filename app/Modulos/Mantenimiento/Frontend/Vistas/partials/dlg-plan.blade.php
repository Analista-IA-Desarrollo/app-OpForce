{{-- Diálogo para agregar o editar una rutina (hoja de vida y biblioteca). Se abre con data-mt-dlg="dlgPlan" data-action data-method data-json --}}
<dialog class="mt-dlg" id="dlgPlan" style="width:min(680px, calc(100vw - 24px))">
	<form method="post" action="#" data-mt-once>
		@csrf
		<input type="hidden" name="_method" value="POST" data-default="POST">
		<header><i class="fas fa-calendar-check"></i><h3 data-mt-dlg-titulo>Rutina</h3><button type="button" class="mt-iconbtn" data-mt-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></header>
		<div class="mt-dlg__body">
			<div class="mt-campos">
				<label class="mt-campo mt-campo--full"><span>Nombre <b>*</b></span><input class="mt-in" name="MTPL_NOMBRE" maxlength="150" required placeholder="Cambio de aceite y filtro"></label>
				<label class="mt-campo"><span>Tipo</span><select class="mt-in" name="MTPL_TIPO"><option value="PREVENTIVO">Preventivo</option><option value="INSPECCION">Inspección</option><option value="LEGAL">Legal (documentos)</option></select></label>
				<label class="mt-campo"><span>Prioridad</span><select class="mt-in" name="MTPL_PRIORIDAD"><option value="MEDIA">Media</option><option value="ALTA">Alta</option><option value="BAJA">Baja</option></select></label>
			</div>
			<div class="mt-sec"><i class="fas fa-rotate"></i> Cada… <small class="mt-muted" style="font-weight:500">lo que ocurra primero; deje vacío lo que no aplica</small></div>
			<div class="mt-campos">
				<label class="mt-campo"><span>Horas</span><span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" name="MTPL_CADAHORAS" inputmode="decimal"><em>h</em></span></label>
				<label class="mt-campo"><span>Kilómetros</span><span class="mt-addon"><input class="mt-in" type="number" step="1" min="0" name="MTPL_CADAKM" inputmode="numeric"><em>km</em></span></label>
				<label class="mt-campo"><span>Días</span><span class="mt-addon"><input class="mt-in" type="number" step="1" min="0" name="MTPL_CADADIAS" inputmode="numeric"><em>días</em></span></label>
			</div>
			<details style="margin-top:10px"><summary class="mt-link" style="cursor:pointer">Aviso de «Próximo», duración y costo</summary>
				<div class="mt-campos" style="margin-top:10px">
					<label class="mt-campo"><span>Avisar a falta de (h)</span><input class="mt-in" type="number" step="0.1" min="0" name="MTPL_AVISOHORAS"></label>
					<label class="mt-campo"><span>Avisar a falta de (km)</span><input class="mt-in" type="number" step="1" min="0" name="MTPL_AVISOKM"></label>
					<label class="mt-campo"><span>Avisar a falta de (días)</span><input class="mt-in" type="number" step="1" min="0" name="MTPL_AVISODIAS"></label>
					<label class="mt-campo"><span>Duración (h)</span><input class="mt-in" type="number" step="0.1" min="0" name="MTPL_DURACIONHORAS"></label>
					<label class="mt-campo"><span>Costo estimado ($)</span><input class="mt-in" type="number" step="1" min="0" name="MTPL_COSTOESTIMADO"></label>
				</div>
			</details>
			<div class="mt-campos" style="margin-top:12px">
				<label class="mt-campo mt-campo--full"><span>Tareas <small>(una por línea)</small></span><textarea class="mt-in" name="MTPL_TAREAS" rows="4" placeholder="Cambiar aceite del motor&#10;Cambiar filtro de aceite"></textarea></label>
				<label class="mt-campo mt-campo--full"><span>Repuestos sugeridos <small>(una por línea: descripción | cantidad | unidad)</small></span><textarea class="mt-in" name="MTPL_REPUESTOS" rows="3" placeholder="Aceite 10W-30 | 1 | GAL&#10;Filtro de aceite | 1 | UND"></textarea></label>
				<input type="hidden" name="MTPL_DESCRIPCION">
			</div>
			@isset($extraPlan){!! $extraPlan !!}@endisset
		</div>
		<footer><button type="button" class="mt-btn" data-mt-cerrar>Cancelar</button><button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar</button></footer>
	</form>
</dialog>
