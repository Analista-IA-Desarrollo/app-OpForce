{{-- Gestión de usuarios: datos de la solicitud de Gestión Humana (TISO_DATOS) y, para TI, completar con la respuesta o rechazar. --}}
@php($d = $u['datos'])
<section class="eg-card" id="usuario">
	<h3 class="tic-side-h"><i class="fas {{ $u['ingreso'] ? 'fa-user-plus' : 'fa-user-slash' }}"></i> Solicitud de usuario de Gestión Humana</h3>
	<dl class="cp-dl">
		@foreach ($u['filas'] as $etq => $val)
			<dt>{{ $etq }}</dt><dd>{{ $val }}</dd>
		@endforeach
	</dl>
	@if (($d['resultado'] ?? '') === 'rechazada')
		<p class="pti-nota"><i class="fas fa-circle-xmark"></i> TI rechazó la solicitud{{ ! empty($d['motivo']) ? ': '.$d['motivo'] : '.' }}</p>
	@elseif (($d['resultado'] ?? '') === 'anulada')
		<p class="pti-nota"><i class="fas fa-ban"></i> Gestión Humana anuló la solicitud{{ ! empty($d['motivo']) ? ': '.$d['motivo'] : '.' }}</p>
	@endif
	@if (! empty($d['respuesta']) && ($cap['equipo'] || $esSolicitante))
		<details style="margin-top:8px">
			<summary class="pti-nota" style="cursor:pointer">Respuesta de TI{{ ! empty($d['respuesta_para']) ? ' (para '.$d['respuesta_para'].')' : '' }}{{ ! empty($d['respuesta_envio']) ? ' · '.$d['respuesta_envio'] : '' }}</summary>
			<pre class="tic-desc" style="white-space:pre-wrap;margin-top:8px">{{ $d['respuesta'] }}</pre>
		</details>
	@endif

	@if ($cap['equipo'] && $u['pendiente'])
		<form method="POST" action="{{ route('tic.pti.casos.usuario', $s->TISO_ID) }}" class="tic-fields" style="margin-top:14px">
			@csrf
			<h4 style="margin:0;font-size:14px;font-weight:750">{{ $u['ingreso'] ? 'Completar: usuario creado' : 'Completar: cuentas inactivadas' }}</h4>
			<div class="tic-2col">
				<label>{{ $u['ingreso'] ? 'Correo creado *' : 'Correo inactivado' }}
					<input type="email" name="correo_asignado" maxlength="150" value="{{ old('correo_asignado', $u['correo']) }}" @required($u['ingreso'])>
				</label>
				<label>Nota (opcional)<input type="text" name="nota" maxlength="2000" value="{{ old('nota') }}"></label>
			</div>
			@if ($u['ingreso'])
				<div>
					<span class="pti-nota">Sistemas entregados</span>
					<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:4px">
						@foreach ($u['sistemas'] as $sis)
							<label class="pti-check"><input type="checkbox" name="sistemas_entregados[]" value="{{ $sis }}" @checked(in_array($sis, old('sistemas_entregados', (array) ($d['sistemas'] ?? [])), true))> {{ $sis }}</label>
						@endforeach
					</div>
				</div>
			@endif
			<label class="pti-check"><input type="checkbox" name="enviar" value="1" @checked(old('enviar', true))> Enviar la respuesta por correo</label>
			<label>Para<input type="text" name="para" maxlength="500" value="{{ old('para', $u['para']) }}" placeholder="correo@empresa.com, otro@empresa.com"></label>
			<label>Respuesta<textarea name="respuesta" rows="12" maxlength="10000">{{ old('respuesta', $u['plantilla']) }}</textarea></label>
			<p class="pti-nota">La plantilla usa el correo de arriba tal como estaba al abrir el caso: revísala antes de enviar. El caso queda Resuelto y, al resolverse, la persona queda {{ $u['ingreso'] ? 'activa en OpForce (y su usuario toma el correo creado si no tenía uno real)' : 'inactiva en OpForce' }}.</p>
			<div><button class="eg-btn eg-btn--area"><i class="fas fa-circle-check"></i> Completar y marcar resuelto</button></div>
		</form>
		<details style="margin-top:10px">
			<summary class="pti-nota" style="cursor:pointer">Rechazar la solicitud</summary>
			<form method="POST" action="{{ route('tic.pti.casos.usuario.rechazar', $s->TISO_ID) }}" class="tic-fields" style="margin-top:8px">
				@csrf
				<label>Motivo *<textarea name="motivo" rows="3" maxlength="2000" required></textarea></label>
				<div><button class="eg-btn eg-btn--line"><i class="fas fa-circle-xmark"></i> Rechazar</button></div>
			</form>
		</details>
	@endif
</section>
