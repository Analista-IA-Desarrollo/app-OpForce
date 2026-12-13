{{--
	Plataforma Proservis · armazón de la aplicación (diseño «Petróleo»).
	Arriba eliges la categoría (proceso); a la izquierda aparecen sus áreas y cada área
	despliega sus opciones. Siempre el mismo orden.
	Se activa con config('areas.enabled'). Mantiene #page-wrapper, .page-header y las
	secciones page_heading / section para que las pantallas existentes funcionen igual.
--}}
@php($ui = \App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio::build())
@php($area = $ui['current'])
@php($domain = $ui['currentDomain'])
@php($item = $ui['currentItem'])
@php($compacto = ($_COOKIE['pxCompacto'] ?? '0') === '1')
@php($isHome = request()->is('/') || request()->is('app') || request()->is('mapa-procesos'))
@php($activo = $domain['key'] ?? 'inicio')
{{-- El proceso «personal» (herramientas propias, p. ej. el asistente de correo) vive dentro de «Mi espacio» --}}
@php($activo = $activo === 'personal' ? 'inicio' : $activo)

<div class="sui-shell px-shell {{ $area ? 'has-area' : '' }} {{ $compacto ? 'is-compacto' : '' }}" style="--area: {{ $area['color'] ?? '#18509E' }};" @if($area) data-area="{{ $area['key'] }}" @endif>

	@include('nucleo.shell.topbar')

	<div class="px-body">
		@include('nucleo.shell.sidebar')

		<main id="page-wrapper" class="sui-content px-main">
			@if (isset($page_heading) and $page_heading or !isset($page_heading))
				<div class="row page-head">
					<div class="col-xs-12 sui-pagehead px-pagehead">
						<div class="sui-pagehead__body">
							@if ($area)
								<nav class="sui-crumbs px-crumbs" aria-label="Ubicación">
									<button type="button" data-sui-mega="{{ $domain['key'] ?? '' }}">{{ $domain['short'] ?? ($domain['name'] ?? '') }}</button>
									<span aria-hidden="true">›</span>
									<a href="{{ $area['hub'] ?? $area['first'] }}">{{ $area['name'] }}</a>
									@if ($item && $item['section'] !== 'hub')
										<span aria-hidden="true">›</span>
										<span>{{ $item['label'] }}</span>
									@endif
								</nav>
							@endif
							<div class="sui-pagehead__title">
								<h1 class="page-header">@yield('page_heading', 'Bienvenido!')</h1>
								@include('nucleo.shell.guia')
							</div>
							@if ($item && $item['description'] && $item['section'] !== 'hub')
								<p class="sui-pagehead__desc">{{ $item['description'] }}</p>
							@endif
						</div>
						@if ($area && $area['primary'] && ! $area['primary']['active'])
							<a href="{{ $area['primary']['href'] }}" class="px-btn px-btn--primario px-pagehead__cta" title="{{ $area['primary']['description'] }}">
								<i class="fas fa-plus" aria-hidden="true"></i><span>{{ $area['primary']['label'] }}</span>
							</a>
						@endif
					</div>
				</div>
			@endif

			<div class="row page-section">
				@yield('section', '')
			</div>

			<footer class="sui-footer px-footer">
				<span>{{ config('areas.brand.name', 'OpForce') }} · {{ config('areas.brand.company') }} · {{ config('app.version') }}</span>
				<span>powered by <a href="https://www.dihekesoftware.com" target="_blank" rel="noopener">DihekeSoft</a></span>
			</footer>
		</main>
	</div>
</div>
<div class="px-velo" data-px-cerrar-lateral hidden></div>

@include('nucleo.shell.command')

<script>
	window.SUI_NAV = {{ Js::from(\App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio::searchIndex()) }};
	window.SUI_CURRENT = {{ Js::from($item ? [
		'label' => $item['label'],
		'href' => $item['href'],
		'area' => $area['name'] ?? '',
		'color' => $area['color'] ?? '',
		'icon' => $item['icon'],
	] : null) }};
</script>
