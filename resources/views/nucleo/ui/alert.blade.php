<div class="alert alert-{{ $class }} @if (isset($dismissable)) alert-dismissable @endif" role="alert">
	@if (isset($dismissable))
		<button type="button" class="close" data-dismiss="alert" aria-label="Close">
			<span aria-hidden="true">&times;</span>
		</button>
	@endif

	@if (isset($title))
		<h4 class="alert-heading">
			<i class="{{ $icon ?? 'fas fa-info-circle' }} fa-fw" aria-hidden="true"></i>
			<b>{{ $title }}</b>
		</h4>
		<p>{{ $message }}</p>
	@else
		<p style="text-align: center;">
			<i class="{{ $icon ?? 'fas fa-info-circle' }} fa-2x fa-fw"></i>
			<span style="font-size: 2em;">{{ $message }}</span>
		</p>
	@endif

	@if (isset($foot))
		<hr>
		<p>{{ $foot }}</p>
	@endif

	@if (isset($link))
		<a href="#" class="alert-link">{{ $link }}</a>
	@endif
</div>
