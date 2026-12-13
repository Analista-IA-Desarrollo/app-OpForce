@once
	@push('head')
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/jquery/jquery-ui.min.css?v1.13.2') }}" media="all">
	@endpush

	@push('scripts')
		<script src="{{ asset('assets/scripts/jquery/jquery-ui.min.js?v1.13.2') }}"></script>
	@endpush
@endonce
