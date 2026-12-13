{{-- Plataforma TI · Administración: configuración (TIC_CONFIGURACION; vacío = valor por defecto). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Configuración Plataforma TI')

@section('page_heading')
	<div class="row">
		<span id="titulo">Administración · Plataforma TI</span>
		<span id="btns-top" class="pull-right">
			<form method="POST" action="{{ route('tic.pti.administracion.correo-prueba') }}" style="display:inline">@csrf<button class="btn btn-default"><i class="fas fa-envelope"></i> Enviar correo de prueba</button></form>
		</span>
	</div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	@php($defs = \App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto::valores())
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.pestanas')
		@include('tic::administracion.partials.errores')
		<form method="POST" action="{{ route('tic.pti.administracion.configuracion.update') }}" class="pti-cfg">@csrf @method('PUT')
			@foreach ($grupos as [$titulo, $desc, $campos])
				<fieldset class="eg-card">
					<legend>{{ $titulo }}</legend>
					@if ($desc)<p class="pti-cfg__d">{{ $desc }}</p>@endif
					<div class="pti-cfg__grid">
						@foreach ($campos as $k => $c)
							@php($v = old($k, is_bool($cfg[$k] ?? null) ? ($cfg[$k] ? 'SI' : 'NO') : ($cfg[$k] ?? '')))
							<label class="cp-lbl {{ in_array($c[1], ['textarea'], true) || mb_strlen($c[0]) > 70 ? 'is-full' : '' }}" @error($k) style="color:var(--danger)" @enderror>
								{{ $c[0] }}
								@switch($c[1])
									@case('sino')
										<select name="{{ $k }}" class="form-control"><option value="SI" @selected($v === 'SI')>Sí</option><option value="NO" @selected($v !== 'SI')>No</option></select>
										@break
									@case('select')
										<select name="{{ $k }}" class="form-control">@foreach ($c[2] as $ov => $ol)<option value="{{ $ov }}" @selected((string) $v === (string) $ov)>{{ $ol }}</option>@endforeach</select>
										@break
									@case('textarea')
										<textarea name="{{ $k }}" rows="2" class="form-control">{{ $v }}</textarea>
										@break
									@case('num')
										<input name="{{ $k }}" inputmode="decimal" class="form-control" value="{{ is_float($v) ? rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.') : $v }}" placeholder="{{ $defs[$k] ?? '' }}">
										@break
									@default
										<input name="{{ $k }}" type="{{ $c[1] === 'email' ? 'email' : 'text' }}" class="form-control" value="{{ $v }}">
								@endswitch
							</label>
						@endforeach
					</div>
				</fieldset>
			@endforeach
			<div class="pti-acciones" style="position:sticky;bottom:12px;z-index:5"><button class="eg-btn eg-btn--area"><i class="fas fa-floppy-disk"></i> Guardar configuración</button></div>
		</form>
	</div>
	@include('tic::administracion.partials.script')
@endsection
