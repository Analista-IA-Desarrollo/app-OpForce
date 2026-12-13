{{-- Plataforma TI · Administración: registro de notificaciones (TIC_NOTIFICACIONES). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Notificaciones Plataforma TI')

@section('page_heading')
	<div class="row"><span id="titulo">Administración · Plataforma TI</span></div>
@endsection

@section('section')
	@include('tic::administracion.partials.estilos')
	<div class="col-xs-12 pti">
		@include('tic::administracion.partials.pestanas')
		<form class="pti-filtros" method="GET">
			<select name="tipo" onchange="this.form.submit()" aria-label="Tipo"><option value="">Todos los tipos</option>@foreach ($tipos as $t)<option @selected($tipo === $t)>{{ $t }}</option>@endforeach</select>
			<select name="resultado" onchange="this.form.submit()" aria-label="Resultado">
				<option value="">Todos los resultados</option>
				@foreach (['enviado' => 'Enviados', 'omitido' => 'Omitidos', 'error' => 'Con error'] as $k => $l)<option value="{{ $k }}" @selected($resultado === $k)>{{ $l }}</option>@endforeach
			</select>
		</form>
		<div class="eg-card">
			<div class="table-responsive"><table class="table pti-tabla">
				<thead><tr><th>Fecha</th><th>Tipo</th><th class="pti-ocultar-cel">Para</th><th>Asunto</th><th>Resultado</th></tr></thead>
				<tbody>
					@forelse ($filas as $n)
						<tr>
							<td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($n->TINF_FECHA)->format('d/m/Y H:i') }}</td>
							<td>{{ $n->TINF_TIPO }}@if($n->TINF_REFERENCIA)<span class="pti-sub">{{ $n->TINF_REFERENCIA }}</span>@endif</td>
							<td class="pti-ocultar-cel" style="max-width:260px;overflow-wrap:anywhere">{{ \Illuminate\Support\Str::limit($n->TINF_PARA, 120) }}</td>
							<td>{{ $n->TINF_ASUNTO }}</td>
							<td><span class="{{ str_starts_with((string) $n->TINF_RESULTADO, 'Error') ? 'pti-error' : ($n->TINF_RESULTADO === 'Enviado' ? 'pti-ok' : 'cp-muted') }}">{{ \Illuminate\Support\Str::limit($n->TINF_RESULTADO, 160) }}</span></td>
						</tr>
					@empty
						<tr><td colspan="5" class="cp-muted" style="text-align:center;padding:40px">No hay notificaciones registradas.</td></tr>
					@endforelse
				</tbody>
			</table></div>
			{{ $filas->links() }}
		</div>
	</div>
@endsection
