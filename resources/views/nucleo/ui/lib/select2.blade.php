@once
	@push('head')
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/select2/select2.min.css?v=20220628') }}" media="all">
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/select2/select2-bootstrap.min.css?v=20230725') }}" media="all">
	@endpush

	@push('scripts')
		<script src="{{ asset('assets/scripts/select2/select2.min.js?v=20220628') }}"></script>
		<script src="{{ asset('assets/scripts/select2/es.js?v=20220628') }}"></script>
		<script src="{{ asset('assets/scripts/select2/init.js?v=20250417') }}"></script>
	@endpush
@endonce
