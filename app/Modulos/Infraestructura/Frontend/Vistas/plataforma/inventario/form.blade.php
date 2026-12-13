{{-- Plataforma TI · Nuevo equipo / editar equipo (invEditar html:3692): secciones Usuario, Equipo y Compra --}}
@extends('nucleo.layouts.menu')
@php($R = \App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario::class)
@php($nuevo = $e === null)
@php($v = fn ($k, $d = '') => old($k, $e[$k] ?? $d))
@section('title', $nuevo ? '/ Nuevo equipo' : '/ Editar '.($e['Etiqueta'] ?: $e['ID']))

@section('page_heading')
	<div class="row"><span id="titulo">{{ $nuevo ? 'Nuevo equipo' : 'Editar equipo '.($e['Etiqueta'] ?: $e['ID']) }}</span></div>
@endsection

@section('section')
	@include('infraestructura::plataforma._estilos')
	<div class="col-xs-12 pti pti-form">
		@if ($errors->any())
			<div class="pti-errores">@foreach ($errors->all() as $m)<div>{{ $m }}</div>@endforeach</div>
		@endif
		<form method="POST" action="{{ $nuevo ? route('infra.pti.inventario.store') : route('infra.pti.inventario.update', $e['id']) }}">
			@csrf
			@unless ($nuevo) @method('PUT') @endunless
			@foreach ($sugerencias as $k => $lista)
				<datalist id="sug{{ $k }}">@foreach ($lista as $x)<option value="{{ $x }}">@endforeach</datalist>
			@endforeach
			<datalist id="sugEmpresa">@foreach ($empresas as $x)<option value="{{ $x }}">@endforeach</datalist>

			<section class="pti-card">
				<h3><i class="fas fa-user"></i> Usuario</h3>
				<div class="tic-fields tic-mt">
					<label>Compañía *<input name="Empresa" list="sugEmpresa" required maxlength="80" value="{{ $v('Empresa', $empresas[0] ?? '') }}"></label>
					<label>Ciudad<input name="Ciudad" list="sugCiudad" maxlength="60" value="{{ $v('Ciudad') }}"></label>
					<label>Proceso<input name="Proceso" list="sugProceso" maxlength="80" value="{{ $v('Proceso') }}"></label>
					<label>Cargo<input name="Cargo" list="sugCargo" maxlength="100" value="{{ $v('Cargo') }}"></label>
					<label>Usuario actual<input name="Usuario" maxlength="150" value="{{ $v('Usuario') }}"></label>
					<label>Correo del usuario<input name="Correo" type="email" maxlength="150" value="{{ $v('Correo') }}"></label>
					@unless ($nuevo)<label>Usuario anterior<input value="{{ $e['UsuarioAnterior'] }}" readonly disabled></label>@endunless
				</div>
			</section>

			<section class="pti-card">
				<h3><i class="fas fa-laptop"></i> Equipo</h3>
				<div class="tic-fields tic-mt">
					<label>Tipo de equipo *<select name="Tipo" required>
						@foreach ($R::TIPOS as $k => $t)<option value="{{ $k }}" @selected(old('Tipo', $e['tipo'] ?? 'portatil') === $k)>{{ $t }}</option>@endforeach
					</select></label>
					<label>Etiqueta (placa)<input name="Etiqueta" maxlength="40" value="{{ $v('Etiqueta') }}"></label>
					<label>Estado<select name="Estado">@foreach ($R::ESTADOS as $s)<option @selected($v('Estado', 'Activo') === $s)>{{ $s }}</option>@endforeach</select></label>
					<label>Marca<input name="Marca" list="sugMarca" maxlength="50" value="{{ $v('Marca') }}"></label>
					<label>Modelo<input name="Modelo" maxlength="50" value="{{ $v('Modelo') }}"></label>
					<label>Serial<input name="Serial" maxlength="50" value="{{ $v('Serial') }}"></label>
					<label>Nombre del equipo<input name="NombreEquipo" maxlength="60" value="{{ $v('NombreEquipo') }}"></label>
					<label>Sistema operativo<input name="SO" list="sugSO" maxlength="60" value="{{ $v('SO') }}" placeholder="Ej.: Windows 11 Pro"></label>
					<label>Procesador<input name="Procesador" maxlength="100" value="{{ $v('Procesador') }}"></label>
					<label>RAM (GB)<input name="RamGB" type="number" min="0" step="0.5" value="{{ $v('RamGB') ?: '' }}"></label>
					<label>Disco (GB)<input name="DiscoGB" type="number" min="0" step="1" value="{{ $v('DiscoGB') ?: '' }}"></label>
					<label>Tipo de disco<select name="TipoDisco"><option value="">—</option>@foreach (['Sólido', 'Mecánico'] as $s)<option @selected($v('TipoDisco') === $s)>{{ $s }}</option>@endforeach</select></label>
					<label>Antivirus<select name="Antivirus"><option value="">—</option>@foreach (['Sí', 'No'] as $s)<option @selected($v('Antivirus') === $s)>{{ $s }}</option>@endforeach</select></label>
					<label>Office<input name="Office" list="sugOffice" maxlength="60" value="{{ $v('Office') }}"></label>
					<label>Último mantenimiento<input name="UltMantenimiento" type="date" max="{{ $hoy }}" value="{{ $v('UltMantenimiento') }}"></label>
					@if ($perm['sensibles'])
						<label>Cuenta registrada / licencia<input name="Cuenta" maxlength="150" value="{{ $v('Cuenta') }}"></label>
						<label>AnyDesk<input name="AnyDesk" maxlength="40" value="{{ $v('AnyDesk') }}"></label>
						<label>Celular asignado<input name="Celular" maxlength="20" value="{{ $v('Celular') }}"></label>
						<label>Cargador (modelo)<input name="CargadorModelo" maxlength="60" value="{{ $v('CargadorModelo') }}"></label>
						<label>Cargador (serial)<input name="CargadorSerial" maxlength="60" value="{{ $v('CargadorSerial') }}"></label>
					@endif
					<label class="full">Observaciones<textarea name="Observaciones" rows="3" maxlength="1000">{{ $v('Observaciones') }}</textarea></label>
				</div>
				@unless ($nuevo)<p class="pti-mu">Si cambias el último mantenimiento, se cierra el programado más antiguo y se agenda el siguiente.</p>@endunless
			</section>

			<section class="pti-card">
				<h3><i class="fas fa-network-wired"></i> Red y licencias</h3>
				<div class="tic-fields tic-mt">
					<label>Dirección IP<input name="IP" maxlength="45" value="{{ $v('IP') }}" placeholder="Ej.: 192.168.1.20"></label>
					<label>Dirección MAC<input name="MAC" maxlength="30" value="{{ $v('MAC') }}" placeholder="Ej.: 00:1A:2B:3C:4D:5E"></label>
					<label>IMEI (celulares y tabletas)<input name="IMEI" maxlength="30" inputmode="numeric" value="{{ $v('IMEI') }}"></label>
					<label class="full">Software licenciado<textarea name="Licencias" rows="2" maxlength="500" placeholder="Ej.: Office 365 E3, Adobe Acrobat Pro">{{ $v('Licencias') }}</textarea></label>
				</div>
			</section>

			@if ($perm['costos'])
				<section class="pti-card">
					<h3><i class="fas fa-receipt"></i> Compra</h3>
					<div class="tic-fields tic-mt">
						<label>Forma de compra<select name="FormaCompra"><option value="">—</option>@foreach ($R::FORMAS_COMPRA as $s)<option @selected($v('FormaCompra') === $s)>{{ $s }}</option>@endforeach</select></label>
						<label>Valor de compra ($)<input name="ValorCompra" type="number" min="0" step="1" value="{{ $v('ValorCompra') ?: '' }}"></label>
						<label>Proveedor<input name="Proveedor" list="sugProveedor" maxlength="150" value="{{ $v('Proveedor') }}"></label>
						<label>Número de factura<input name="Factura" maxlength="40" value="{{ $v('Factura') }}"></label>
						<label>Fecha de factura<input name="FechaFactura" type="date" value="{{ $v('FechaFactura') }}"></label>
					</div>
				</section>
			@endif

			@unless ($nuevo)
				<section class="pti-card tic-fields"><label>Nota para la hoja de vida (opcional)<input name="nota" maxlength="300" placeholder="Por qué se hizo el cambio"></label></section>
			@endunless

			<div class="pti-acts">
				<a class="eg-btn eg-btn--line" href="{{ $nuevo ? route('infra.pti.inventario.index') : route('infra.pti.inventario.show', $e['id']) }}">Cancelar</a>
				<button class="eg-btn eg-btn--area"><i class="fas fa-check"></i> {{ $nuevo ? 'Registrar equipo' : 'Guardar cambios' }}</button>
			</div>
		</form>
	</div>
@endsection
