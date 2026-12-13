@once
	@push('head')
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/datatable/datatables.min.css?v=20230718') }}" media="all">

		<style type="text/css">
			table.dataTable tbody tr.selected,
			table.dataTable tbody th.selected,
			table.dataTable tbody td.selected {
				color: blue;
				font-weight: bold;
			}

			div.dataTables_processing {
				z-index: 1;
			}

			.dataTables_scrollHeadInner th[class*="sorting_"]:not(.sorting_disabled) {
				border-top: 1px solid var(--color-background) !important;
				border-radius: 10px 10px 0 0;
			}

			.dataTables_scrollHeadInner th[class*="sorting_"]:not(.sorting_disabled) {
				background: linear-gradient(to bottom, var(--color-background-op50, #00000040), #ffffff);
			}

			td[class*="sorting_"],
			th.sorting_asc,
			th.sorting_desc {
				border-left: 1px solid var(--color-background);
				border-right: 1px solid var(--color-background);
			}

			td[class*="sorting_"]+td[class*="sorting_"],
			th[class*="sorting_"]+th[class*="sorting_"] {
				border-left: none;
			}

			.dataTables_scrollBody tr:last-child>td[class*="sorting_"] {
				border-bottom: 1px solid var(--color-background) !important;
			}
		</style>
	@endpush

	@push('scripts')
		<script src="{{ asset('assets/scripts/datatable/datatables.min.js?v=20230718') }}"></script>
		<script src="{{ asset('assets/scripts/datatable/init.js?v=20240214') }}"></script>
	@endpush
@endonce
