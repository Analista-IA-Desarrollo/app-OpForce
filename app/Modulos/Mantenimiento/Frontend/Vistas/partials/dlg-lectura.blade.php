{{-- Diálogo «Registrar lectura» para un equipo conocido. Variables: $equipo (fila con ACFI_ID, ACFI_CODIGO, MEDIDOR, ACFI_LECTURAACTUAL) --}}
@php($und = ['HORAS' => 'h', 'KM' => 'km'][$equipo->MEDIDOR] ?? '')
<dialog class="mt-dlg" id="dlgLectura">
	<form method="post" action="{{ route('mtto.lecturas.store') }}" data-mt-once>
		@csrf
		<input type="hidden" name="ACFI_ID" value="{{ $equipo->ACFI_ID }}">
		<input type="hidden" name="volver" value="{{ url()->current() }}">
		<header><i class="fas fa-gauge"></i><h3>{{ $equipo->MEDIDOR === 'KM' ? 'Odómetro' : 'Horómetro' }} de {{ $equipo->ACFI_CODIGO }}</h3><button type="button" class="mt-iconbtn" data-mt-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></header>
		<div class="mt-dlg__body">
			<div class="mt-campos">
				<label class="mt-campo"><span>Lectura <b>*</b></span><span class="mt-addon"><input class="mt-in" type="number" step="0.1" min="0" name="valor" required inputmode="decimal" placeholder="{{ $equipo->ACFI_LECTURAACTUAL !== null ? number_format((float) $equipo->ACFI_LECTURAACTUAL, 1, '.', '') : '' }}"><em>{{ $und }}</em></span></label>
				<label class="mt-campo"><span>Fecha y hora</span><input class="mt-in" type="datetime-local" name="fecha" value="{{ now()->format('Y-m-d\TH:i') }}" max="{{ now()->format('Y-m-d\TH:i') }}"></label>
				<label class="mt-campo mt-campo--full" style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="confirmar" value="1"> <span style="font-weight:600">Es correcta aunque sea menor o muy distinta (cambio de medidor)</span></label>
			</div>
			<p class="mt-muted" style="font-size:12px;margin:8px 0 0">Última: {{ $equipo->ACFI_LECTURAACTUAL !== null ? number_format((float) $equipo->ACFI_LECTURAACTUAL, 1, ',', '.').' '.$und : 'sin lecturas' }}@if ($equipo->ACFI_FECHALECTURA) · {{ \Carbon\Carbon::parse($equipo->ACFI_FECHALECTURA)->format('d/m/Y H:i') }}@endif</p>
		</div>
		<footer><button type="button" class="mt-btn" data-mt-cerrar>Cancelar</button><button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar lectura</button></footer>
	</form>
</dialog>
