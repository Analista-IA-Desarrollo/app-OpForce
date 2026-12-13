{{-- Mantenimiento · Nueva orden de trabajo (por defecto correctiva: reportar un daño) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Nueva orden de mantenimiento')
@section('page_heading', 'Nueva orden de mantenimiento')
@include('mantenimiento::partials.recursos')

@section('section')
<div class="col-xs-12 mt">
	<form class="eg-card mt-wiz" method="post" action="{{ route('mtto.ordenes.store') }}" data-mt-once style="max-width:760px">
		@csrf
		@if ($errors->any())<div class="mt-aviso"><i class="fas fa-triangle-exclamation"></i><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>@endif
		<div class="mt-campos">
			<div class="mt-campo mt-campo--full"><span>Equipo <b>*</b></span>@include('mantenimiento::partials.equipo-picker', ['name' => 'ACFI_ID', 'inicial' => $inicial, 'requerido' => true])</div>
			<div class="mt-campo mt-campo--full"><span>Tipo</span>
				<div class="mt-seg">
					@foreach ($TIPOS_OT as $k => $t)
						<label style="--k: {{ $t['color'] }}"><input type="radio" name="ORTR_TIPO" value="{{ $k }}" @checked(old('ORTR_TIPO', $tipo) === $k)><span><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}</span></label>
					@endforeach
				</div>
			</div>
			<label class="mt-campo mt-campo--full"><span>¿Qué pasó o qué hay que hacer? <b>*</b></span><textarea class="mt-in" name="ORTR_DESCRIPCION" rows="3" maxlength="1000" required placeholder="Ej. El motor no prende, bota humo negro y pierde aceite por la pata.">{{ old('ORTR_DESCRIPCION') }}</textarea></label>
			@if ($planes->count())
				<label class="mt-campo mt-campo--full"><span>¿Corresponde a una rutina del plan? <small>(al cerrar, reinicia su conteo)</small></span>
					<select class="mt-in" name="MTPL_ID"><option value="">— No —</option>@foreach ($planes as $id => $n)<option value="{{ $id }}" @selected(old('MTPL_ID') == $id)>{{ $n }}</option>@endforeach</select>
				</label>
			@endif
			<div class="mt-campo"><span>Prioridad</span>
				<div class="mt-seg">
					@foreach (['ALTA' => 'var(--danger)', 'MEDIA' => 'var(--warning)', 'BAJA' => 'var(--muted)'] as $p => $col)
						<label style="--k: {{ $col }}"><input type="radio" name="ORTR_PRIORIDAD" value="{{ $p }}" @checked(old('ORTR_PRIORIDAD', 'MEDIA') === $p)><span>{{ ucfirst(strtolower($p)) }}</span></label>
					@endforeach
				</div>
			</div>
			<label class="mt-campo"><span>Para cuándo</span><input class="mt-in" type="date" name="ORTR_FECHAESTIMADA" value="{{ old('ORTR_FECHAESTIMADA', now()->toDateString()) }}"></label>
			<label class="mt-campo"><span>El equipo queda</span>
				<select class="mt-in" name="estado_operativo">
					<option value="OPERATIVO">Operando (se puede usar)</option>
					<option value="EN MANTENIMIENTO" @selected(old('estado_operativo') === 'EN MANTENIMIENTO')>En mantenimiento</option>
					<option value="FUERA DE SERVICIO" @selected(old('estado_operativo') === 'FUERA DE SERVICIO')>Fuera de servicio (no usar)</option>
				</select>
			</label>
			<label class="mt-campo"><span>Técnico o taller</span><input class="mt-in" name="ORTR_TECNICO" value="{{ old('ORTR_TECNICO') }}" maxlength="120"></label>
		</div>
		<div class="mt-nav">
			<a class="mt-btn" href="{{ url()->previous() }}">Cancelar</a>
			<button type="submit" class="mt-btn mt-btn--pri"><i class="fas fa-check"></i> Crear orden</button>
		</div>
	</form>
</div>
@endsection
