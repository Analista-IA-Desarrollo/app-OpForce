{{-- Un proceso del mapa (tarjeta o flecha de la cadena de valor) --}}
<div class="pm-proc {{ $grande ? 'pm-proc--chev' : '' }}" style="--c: {{ $d['color'] }}; --i: {{ $i }};" data-pm-proc="{{ $d['id'] }}" tabindex="0" role="button" aria-label="Ver el proceso {{ $d['nombre'] }}">
	<span class="pm-proc__glow" aria-hidden="true"></span>
	<span class="pm-proc__ico"><i class="{{ $d['icono'] }}"></i></span>
	<span class="pm-proc__txt">
		<b>{{ $d['nombre'] }}</b>
		<small>{{ $subs->count() }} {{ $subs->count() === 1 ? 'subproceso' : 'subprocesos' }} · {{ $subs->sum(fn ($a) => count($a['hijos'])) }} actividades</small>
	</span>
	@if ($subs->isNotEmpty())
		<span class="pm-proc__subs">
			@foreach ($subs->take($grande ? 6 : 4) as $a)
				<em style="--c2: {{ $a['color'] }};" data-pm-area="{{ $a['id'] }}"><i class="{{ $a['icono'] }}"></i>{{ $a['nombre'] }}</em>
			@endforeach
			@if ($subs->count() > ($grande ? 6 : 4))<em class="pm-more">+{{ $subs->count() - ($grande ? 6 : 4) }}</em>@endif
		</span>
	@endif
	<span class="pm-proc__go" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
</div>
