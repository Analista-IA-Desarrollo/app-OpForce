@once
	@push('head')
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/bootstrap/bootstrap-datetimepicker.min.css?v=20230914') }}" media="all">
	@endpush

	@push('scripts')
		<script src="{{ asset('assets/scripts/momentjs/moment-with-locales.min.js') }}"></script>
		<script src="{{ asset('assets/scripts/bootstrap/bootstrap-datetimepicker.min.js?v=20230914') }}"></script>
		<script>{!! file_get_contents(resource_path('js/plataforma/fechas.js')) !!}</script>
	@endpush
@endonce
