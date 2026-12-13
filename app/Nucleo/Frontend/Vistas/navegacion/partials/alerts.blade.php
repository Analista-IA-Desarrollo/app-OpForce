{{-- Hallazgos: lo que hay que mirar para tomar decisiones. --}}
<section class="eg-card eg-alerts">
	<header class="eg-card__head">
		<h3><i class="fas fa-lightbulb"></i> {{ $title ?? 'Lo que debes mirar' }}</h3>
	</header>
	@forelse ($alerts as $a)
		<div class="eg-alert eg-alert--{{ $a['level'] }}" style="--i: {{ $loop->index }};">
			<span class="eg-alert__icon"><i class="fas fa-{{ ['crit' => 'circle-exclamation', 'warn' => 'triangle-exclamation', 'info' => 'circle-info', 'ok' => 'circle-check'][$a['level']] ?? 'circle-info' }}"></i></span>
			<div>
				<strong>{{ $a['title'] }}</strong>
				@if (! empty($a['detail']))<p>{{ $a['detail'] }}</p>@endif
			</div>
		</div>
	@empty
		<div class="eg-alert eg-alert--ok">
			<span class="eg-alert__icon"><i class="fas fa-circle-check"></i></span>
			<div><strong>Todo bajo control</strong><p>No hay hallazgos para este periodo.</p></div>
		</div>
	@endforelse
</section>
