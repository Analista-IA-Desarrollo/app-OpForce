{{--
	Plataforma TI · Proyectos: pestañas del frente B y filtro de compañía.
	Filtro local mientras no exista el componente común Tic/Frontend/Componentes/filtro-plataforma (frente A / fase 1).
	Variables: $actual (portafolio|tablero|desarrollo|requerimientos), $empresa (opcional), $sinEmpresa (opcional).
--}}
@include('tic::pti-proyectos._estilos')
@php($emp = $empresa ?? '')
@php($q = $emp ? ['empresa' => $emp] : [])
<nav class="pp-nav" aria-label="Secciones de proyectos">
	<div class="pp-nav__tabs">
		<a href="{{ route('tic.pti.proyectos.index', $q) }}" class="{{ $actual === 'portafolio' ? 'is-on' : '' }}"><i class="fas fa-diagram-project"></i> Portafolio</a>
		<a href="{{ route('tic.pti.tareas.index', $q) }}" class="{{ $actual === 'tablero' ? 'is-on' : '' }}"><i class="fas fa-table-columns"></i> Tablero de tareas</a>
		<a href="{{ route('tic.pti.desarrollo', $q) }}" class="{{ $actual === 'desarrollo' ? 'is-on' : '' }}"><i class="fas fa-gauge-high"></i> Desarrollo</a>
		@if ($edita ?? false)
			<a href="{{ route('tic.pti.requerimientos.cargar', $q) }}" class="{{ $actual === 'requerimientos' ? 'is-on' : '' }}"><i class="fas fa-file-import"></i> Cargar requerimientos</a>
		@endif
	</div>
	<span class="pp-nav__sp"></span>
	@unless ($sinEmpresa ?? false)
		<form method="GET" class="pp-filtros" style="margin:0">
			@foreach (request()->except(['empresa', 'page']) as $k => $v)
				@if (is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
			@endforeach
			<select name="empresa" onchange="this.form.submit()" aria-label="Compañía">
				<option value="">Todas las compañías</option>
				@foreach (\App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo::EMPRESAS as $e)
					<option value="{{ $e }}" @selected($emp === $e)>{{ $e }}</option>
				@endforeach
			</select>
			<noscript><button class="eg-btn eg-btn--line">Filtrar</button></noscript>
		</form>
	@endunless
</nav>
@if ($errors->any())
	<div class="pp-aviso pp-aviso--bad" role="alert">
		<b><i class="fas fa-triangle-exclamation"></i> Revisa lo siguiente</b>
		<ul style="margin:4px 0 0 18px;padding:0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
	</div>
@endif
