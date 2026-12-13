{{-- Lista de chequeo, cuenta de Google, observaciones y datos del acta FOR-TI-002 (mantDatosActa html:4297). Va dentro de un <form> con marcado=1. --}}
<div>
	<span class="pti-mu">Lista de chequeo (desmarca lo que no se hizo)</span>
	@foreach ($items as $k => $t)
		<label class="pti-chk"><input type="checkbox" name="chequeo[]" value="{{ $k }}" @checked($guardado['chk'][$k] ?? true)> {{ $t[1] }}</label>
	@endforeach
	<label class="pti-chk"><input type="checkbox" name="cuentaGoogle" value="1" @checked($guardado['cg'] ?? false)> Se revisó la cuenta de Google del usuario</label>
</div>
<label>Observaciones<textarea name="obs" rows="2" maxlength="600" placeholder="Fallas encontradas, repuestos, recomendaciones">{{ $guardado['obs'] ?? '' }}</textarea></label>
@php($vacios = collect(['Correo', 'Cargo', 'Proceso', 'Etiqueta', 'Modelo', 'SO', 'Office', 'Antivirus'])->filter(fn ($k) => ($datos[$k] ?? '') === '')->count())
<details @if ($vacios) open @endif>
	<summary style="cursor:pointer;font-weight:700">Datos del acta{{ $vacios ? ' · faltan '.$vacios : '' }}</summary>
	<p class="pti-mu">Salen de la hoja de vida. Completa lo que falte: va al acta y queda guardado en el equipo para la próxima vez.</p>
	<div class="tic-fields" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
		@foreach (['Correo' => 'Correo del usuario', 'Cargo' => 'Cargo', 'Proceso' => 'Proceso', 'Etiqueta' => 'Activo (etiqueta)', 'Modelo' => 'Modelo del equipo', 'SO' => 'Sistema operativo', 'Office' => 'Office'] as $k => $l)
			<label>{{ $l }}<input name="datos[{{ $k }}]" type="{{ $k === 'Correo' ? 'email' : 'text' }}" maxlength="120" value="{{ $datos[$k] ?? '' }}"></label>
		@endforeach
		@foreach (['Antivirus' => 'Antivirus', 'WinRAR' => 'WinRAR'] as $k => $l)
			<label>{{ $l }}<select name="datos[{{ $k }}]"><option value="">—</option><option value="Sí" @selected(($datos[$k] ?? '') === 'Sí')>Instalado</option><option value="No" @selected(($datos[$k] ?? '') === 'No')>No instalado</option></select></label>
		@endforeach
	</div>
</details>
