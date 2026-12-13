@once
	@push('scripts')
		<script src="{{ asset('assets/scripts/chart.js/chart.umd.min.js?v4.4.5') }}"></script>
		<script src="{{ asset('assets/scripts/chart.js/chartjs-plugin-datalabels.min.js?v2.2.0') }}"></script>
		{{-- <script src="{{ asset('assets/scripts/momentjs/moment-with-locales.min.js') }}"></script> --}}
	@endpush
@endonce
