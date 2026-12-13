{{-- Medidor semicircular animado (0–100). --}}
@php($v = $value ?? null)
@php($tone = $v === null ? 'flat' : ($v >= 80 ? 'ok' : ($v >= 60 ? 'warn' : 'crit')))
<div class="eg-gauge eg-gauge--{{ $tone }} {{ $class ?? '' }}" style="--v: {{ $v ?? 0 }};">
	<div class="eg-gauge__dial">
	<svg viewBox="0 0 120 70" aria-hidden="true">
		<path d="M10 64 A50 50 0 0 1 110 64" class="eg-gauge__track" pathLength="100"/>
		<path d="M10 64 A50 50 0 0 1 110 64" class="eg-gauge__bar" pathLength="100"/>
	</svg>
	<div class="eg-gauge__value">
		@if ($v !== null)<strong data-eg-count="{{ $v }}" data-eg-format="int">{{ $v }}</strong><small>/100</small>@else<strong>—</strong>@endif
	</div>
	</div>
	@isset($label)<span class="eg-gauge__label">{{ $label }}</span>@endisset
</div>
