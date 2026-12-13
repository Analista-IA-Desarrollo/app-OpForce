@once
	@push('scripts')
		<script src="{{ asset('assets/scripts/ckeditor/ckeditor.js') }}"></script>
		<script src="{{ asset('assets/scripts/ckeditor/adapters/jquery.js') }}"></script>
		<script type="text/javascript">
			$(function() {
				$('.ckeditor').ckeditor();
				$('.ckeditor').change(function() {
					divHidden = $(this).parents('.checkbox').parent();
					if ($(this).is(":checked")) {
						divHidden.removeClass('hidden');
					} else {
						divHidden.addClass('hidden');
					}
				}).trigger('change');
			});
		</script>
	@endpush
@endonce
