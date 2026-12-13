{{-- Mantenimiento · Editar datos del equipo (tipo, código, especificaciones, padre, enlace con la operación) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Editar '.$e->ACFI_CODIGO)
@section('page_heading')
	<div class="row">
		<span id="titulo">Editar {{ $e->ACFI_CODIGO }}</span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('mtto.equipos.show', $e->ACFI_ID) }}"><i class="fas fa-arrow-left"></i> Hoja de vida</a></span>
	</div>
@endsection
@include('mantenimiento::partials.recursos')

@section('section')
@php
	$tipo = $tipos->firstWhere('MTTI_ID', $e->MTTI_ID);
	$cols = ['placa' => 'MTES_PLACA', 'matricula' => 'MTES_MATRICULA', 'motor_marca' => 'MTES_MOTORMARCA', 'motor_modelo' => 'MTES_MOTORMODELO', 'motor_serial' => 'MTES_MOTORSERIAL', 'potencia' => 'MTES_POTENCIA', 'combustible' => 'MTES_COMBUSTIBLE', 'anio' => 'MTES_ANIO'];
	$aliasVal = optional($aliasActual->first(), fn ($a) => $a->MTAL_ORIGEN.'|'.$a->MTAL_VALOR);
@endphp
<div class="col-xs-12 mt">
	<form class="eg-card mt-wiz" method="post" action="{{ route('mtto.equipos.update', $e->ACFI_ID) }}" data-mt-once>
		@csrf @method('PUT')
		@if ($errors->any())<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>@endif
		<div class="mt-campos">
			<label class="mt-campo mt-campo--2"><span>Tipo de equipo</span>
				<select class="mt-in" name="MTTI_ID"><option value="">— Sin tipo —</option>@foreach ($tipos as $t)<option value="{{ $t->MTTI_ID }}" @selected(old('MTTI_ID', $e->MTTI_ID) == $t->MTTI_ID)>{{ $t->MTTI_NOMBRE }}</option>@endforeach</select>
			</label>
			<label class="mt-campo"><span>Código <b>*</b></span><input class="mt-in" name="codigo" value="{{ old('codigo', $e->ACFI_CODIGO) }}" maxlength="20" required></label>
			<label class="mt-campo mt-campo--2"><span>Nombre <b>*</b></span><input class="mt-in" name="nombre" value="{{ old('nombre', $e->ACFI_DESCRIPCION) }}" maxlength="100" required></label>
			<label class="mt-campo"><span>Marca</span><input class="mt-in" name="marca" value="{{ old('marca', $e->ACFI_MARCA) }}" maxlength="50"></label>
			<label class="mt-campo"><span>Modelo</span><input class="mt-in" name="modelo" value="{{ old('modelo', $e->ACFI_MODELO) }}" maxlength="50"></label>
			<label class="mt-campo"><span>Serial</span><input class="mt-in" name="serial" value="{{ old('serial', $e->ACFI_SERIAL) }}" maxlength="50"></label>
			<div class="mt-campo mt-campo--2"><span>Pertenece a</span>@include('mantenimiento::partials.equipo-picker', ['name' => 'ACFI_PADRE_ID', 'inicial' => $padre])</div>
			@if ($alias)
				<label class="mt-campo"><span>En la operación es</span>
					<select class="mt-in" name="alias"><option value="">— No enlazar —</option>
						@foreach ($alias as $o => $g)<optgroup label="{{ $g['label'] }}">@foreach ($g['items'] as $i)@php($v = $o.'|'.$i['v'])<option value="{{ $v }}" @selected(old('alias', $aliasVal) === $v) @disabled($i['usado'] && $i['usado'] !== $e->ACFI_CODIGO)>{{ $i['d'] }}{{ $i['usado'] && $i['usado'] !== $e->ACFI_CODIGO ? ' (ya es '.$i['usado'].')' : '' }}</option>@endforeach</optgroup>@endforeach
					</select>
				</label>
			@endif
			<label class="mt-campo"><span>Responsable</span><select class="mt-in" name="TERC_ID"><option value="">—</option>@foreach ($personas as $id => $n)<option value="{{ $id }}" @selected(old('TERC_ID', $e->TERC_ID) == $id)>{{ $n }}</option>@endforeach</select></label>
			<label class="mt-campo"><span>Ubicación</span><select class="mt-in" name="ACLO_ID"><option value="">—</option>@foreach ($ubicaciones as $id => $n)<option value="{{ $id }}" @selected(old('ACLO_ID', $e->ACLO_ID) == $id)>{{ $n }}</option>@endforeach</select></label>
			<label class="mt-campo"><span>Grupo de activos</span><select class="mt-in" name="ACGR_ID">@foreach ($grupos as $g)<option value="{{ $g->ACGR_ID }}" @selected(old('ACGR_ID', $e->ACGR_ID) == $g->ACGR_ID)>{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach</select></label>
			<label class="mt-campo"><span>Medidor de uso</span><select class="mt-in" name="medidor">
				<option value="">El del tipo ({{ ['HORAS' => 'horas', 'KM' => 'km', 'NINGUNO' => 'ninguno'][$tipo->MTTI_MEDIDOR ?? 'NINGUNO'] ?? '' }})</option>
				@foreach (['HORAS' => 'Horómetro (horas)', 'KM' => 'Odómetro (km)', 'NINGUNO' => 'Ninguno'] as $k => $l)<option value="{{ $k }}" @selected(old('medidor', $f->ACFI_MEDIDOR) === $k)>{{ $l }}</option>@endforeach
			</select></label>
			<label class="mt-campo"><span>Fecha de compra</span><input class="mt-in" type="date" name="fecha_compra" value="{{ old('fecha_compra', $e->ACFI_FECHACOMPRA ? substr($e->ACFI_FECHACOMPRA, 0, 10) : '') }}" max="{{ now()->toDateString() }}"></label>
			<label class="mt-campo"><span>Precio de compra</span><span class="mt-addon"><input class="mt-in" type="number" min="0" name="precio_compra" value="{{ old('precio_compra', $f->ACFI_PRECIOCOMPRA) }}"><em>$</em></span></label>
		</div>
		@if ($tipo && $tipo->campos)
			<div class="mt-sec"><i class="fas fa-list-ul"></i> Especificaciones</div>
			<div class="mt-campos">
				@foreach ($tipo->campos as $c)
					@php($val = old('esp.'.$c['clave'], isset($cols[$c['clave']]) ? ($esp->{$cols[$c['clave']]} ?? '') : ($datosEsp[$c['clave']] ?? '')))
					<label class="mt-campo"><span>{{ $c['etiqueta'] }}</span>
						@if (($c['tipo'] ?? '') === 'select')
							<select class="mt-in" name="esp[{{ $c['clave'] }}]"><option value="">—</option>@foreach ($c['opciones'] ?? [] as $o)<option @selected($val == $o)>{{ $o }}</option>@endforeach</select>
						@else
							<span class="mt-addon"><input class="mt-in" name="esp[{{ $c['clave'] }}]" value="{{ $val }}" @if (($c['tipo'] ?? '') === 'numero') type="number" step="any" @endif>@if (! empty($c['unidad']))<em>{{ $c['unidad'] }}</em>@endif</span>
						@endif
					</label>
				@endforeach
			</div>
		@endif
		<div class="mt-nav">
			<a class="mt-btn" href="{{ route('mtto.equipos.show', $e->ACFI_ID) }}">Cancelar</a>
			<button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Guardar</button>
		</div>
	</form>
</div>
@endsection
