{{-- Mini guía de la pantalla: para qué sirve, cómo se usa y qué impacta (config/guias.php) --}}
@php($guia = \App\Nucleo\Backend\Servicios\Navegacion\GuiaServicio::actual($item ?? null, $area ?? null))
@if ($guia)
	<details class="eg-guia" data-eg-guia="{{ request()->path() }}">
		<summary title="¿Para qué sirve esta pantalla?"><i class="fas fa-circle-question"></i> <span>Guía</span></summary>
		<div class="eg-guia__card" role="note">
			<button type="button" class="eg-guia__cerrar" data-eg-guia-cerrar aria-label="Cerrar la guía"><i class="fas fa-xmark"></i></button>
			<header><span class="eg-guia__ico"><i class="fas fa-lightbulb"></i></span><div><small>Mini guía</small><strong>{{ $guia['titulo'] }}</strong></div></header>
			<section><h4><i class="fas fa-bullseye"></i> Para qué sirve</h4><p>{{ $guia['para'] }}</p></section>
			@if (! empty($guia['pasos']))
				<section><h4><i class="fas fa-list-ol"></i> Cómo se usa</h4><ol>@foreach ($guia['pasos'] as $p)<li>{{ $p }}</li>@endforeach</ol></section>
			@endif
			@if (! empty($guia['impacta']))
				<section class="eg-guia__impacto"><h4><i class="fas fa-diagram-project"></i> Qué impacta</h4><p>{{ $guia['impacta'] }}</p></section>
			@endif
			<footer><a href="{{ url('tic/conocimiento') }}"><i class="fas fa-book"></i> Más manuales</a><a href="{{ \App\Modulos\Tic\Backend\Servicios\Soporte\ContextoAyudaServicio::enlace() }}"><i class="fas fa-headset"></i> Pedir ayuda</a></footer>
		</div>
	</details>
@endif
