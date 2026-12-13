{{-- Plataforma TI · Administración: usuarios y roles (perfiles TI). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Administración Plataforma TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Administración · Plataforma TI</span>
		<span id="btns-top" class="pull-right">
			<form method="POST" action="{{ route('tic.pti.administracion.perfiles.costo-hora') }}" style="display:inline" data-pti-confirmar="Se recalcula el costo por hora de Admin y Equipo con el presupuesto del año. ¿Continuar?">@csrf
				<button class="btn btn-default"><i class="fas fa-calculator"></i> Costo/hora desde el presupuesto</button></form>
			<button type="button" class="btn btn-primary" data-pti-abrir="dlgPerfil" data-pti-reset data-pti-titulo="Agregar persona"><i class="fas fa-user-plus"></i> Agregar persona</button>
		</span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	@php($tonos = ['Admin' => 'pti-badge--bad', 'Equipo' => 'pti-badge--info', 'Gerencia' => 'pti-badge--warn', 'Solicitante' => ''])
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.pestanas')
		@include('tic::administracion.partials.errores')
		<p class="pti-intro">Admin: todo. Equipo: soporte, proyectos y tareas. Gerencia: solo lectura con presupuesto. Quien no esté aquí entra como Solicitante (solo ve sus propios casos). «Inactivo» saca a la persona de la asignación, los avisos y las listas, sin desactivar su usuario de {{ config('areas.brand.name', 'OpForce') }}.</p>
		<div class="eg-card">
			<div class="table-responsive"><table class="table pti-tabla">
				<thead><tr><th>Nombre</th><th class="pti-ocultar-cel">Correo</th><th>Rol</th><th class="pti-ocultar-cel">Línea</th><th class="num">Costo/hora</th><th>Activo</th><th></th></tr></thead>
				<tbody>
					@forelse ($lista as $u)
						<tr>
							<td>{{ $u->nombre }}@if($u->retirado)<span class="pti-sub pti-error">Usuario retirado de {{ config('areas.brand.name', 'OpForce') }}</span>@endif</td>
							<td class="pti-ocultar-cel">{{ $u->correo }}</td>
							<td><span class="pti-badge {{ $tonos[$u->rol] ?? '' }}">{{ $u->rol }}</span></td>
							<td class="pti-ocultar-cel">{{ $u->linea }}</td>
							<td class="num">{{ $u->costoHora ? '$'.number_format($u->costoHora, 0, ',', '.') : '—' }}</td>
							<td>{{ $u->activo ? 'Sí' : 'No' }}</td>
							<td class="num"><div class="pti-acciones" style="justify-content:flex-end">
								<button type="button" class="cp-iconbtn" title="Editar" data-pti-abrir="dlgPerfil" data-pti-titulo="{{ $u->nombre }}"
									data-pti-datos="{{ json_encode(['user_id' => $u->id, 'rol' => $u->rol === '—' ? 'Solicitante' : $u->rol, 'linea' => $u->linea, 'costo_hora' => $u->costoHora, 'activo' => $u->activo ? '1' : '0']) }}"><i class="fas fa-pen"></i></button>
								@if ($u->id !== auth()->id())
									<form method="POST" action="{{ route('tic.pti.administracion.perfiles.destroy', $u->id) }}" data-pti-confirmar="¿Quitar a {{ $u->nombre }} de la Plataforma TI? Su usuario de {{ config('areas.brand.name', 'OpForce') }} sigue activo.">@csrf @method('DELETE')
										<button class="cp-iconbtn cp-iconbtn--bad" title="Quitar de la Plataforma TI"><i class="fas fa-user-minus"></i></button></form>
								@endif
							</div></td>
						</tr>
					@empty
						<tr><td colspan="7" class="cp-muted" style="text-align:center;padding:40px">Todavía nadie tiene rol en la Plataforma TI. Usa «Agregar persona».</td></tr>
					@endforelse
				</tbody>
			</table></div>
		</div>
	</div>

	<dialog class="cp-dialog" id="dlgPerfil">
		<form method="POST" action="{{ route('tic.pti.administracion.perfiles.store') }}">@csrf
			<input type="hidden" name="_dlg" value="dlgPerfil">
			<h3><i class="fas fa-user-shield"></i> <span data-pti-titulo>Perfil TI</span></h3>
			<label class="cp-lbl">Usuario de {{ config('areas.brand.name', 'OpForce') }} *<select name="user_id" required class="form-control">
				<option value="">— elegir —</option>
				@foreach ($lista as $u)<option value="{{ $u->id }}">{{ $u->nombre }} · {{ $u->correo }}</option>@endforeach
				@foreach ($candidatos as $u)<option value="{{ $u->id }}">{{ $u->name }} · {{ $u->email }}</option>@endforeach
			</select></label>
			<div class="cp-row2">
				<label class="cp-lbl">Rol *<select name="rol" required class="form-control">@foreach ($roles as $r)<option>{{ $r }}</option>@endforeach</select></label>
				<label class="cp-lbl">Activo<select name="activo" class="form-control"><option value="1">Sí</option><option value="0">No</option></select></label>
			</div>
			<label class="cp-lbl">Línea / especialidad<input name="linea" maxlength="150" class="form-control" list="ptiLineas"></label>
			<datalist id="ptiLineas">@foreach ($lineas as $l)<option value="{{ $l }}">@endforeach</datalist>
			<label class="cp-lbl">Costo por hora (COP) para costear casos<input name="costo_hora" inputmode="decimal" class="form-control"></label>
			<footer><button type="button" class="eg-btn eg-btn--line" data-pti-cerrar>Cancelar</button><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar</button></footer>
		</form>
	</dialog>
	@include('tic::administracion.partials.script')
@endsection
