@once
	@push('head')
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/font-awesome/fontawesome-iconpicker.min.css') }}" media="all">
	@endpush

	@push('scripts')
		<script src="{{ asset('assets/scripts/font-awesome/fontawesome-iconpicker.min.js') }}"></script>
		<script type="text/javascript">
			$(function() {
				var inputIcon = $('.icp');
				if (inputIcon.val() == '') {
					inputIcon.val('fas fa-comment-alt');
				}
				inputIcon.iconpicker();
			});
		</script>
	@endpush
@endonce
