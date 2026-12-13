@once
	@push('head')
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/spectrum.min.css') }}" media="all">
	@endpush

	@push('scripts')
		<script src="{{ asset('assets/scripts/spectrum.min.js') }}"></script>
		<script type="text/javascript">
			$(function() {
				$('input.select-color').spectrum({
					allowEmpty: true,
					showAlpha: true,
					preferredFormat: "rgb",
					showPalette: true,
					showSelectionPalette: false,
					chooseText: 'Elegir',
					cancelText: 'Cancelar',
					clearText: 'Quitar color',
					noColorSelectedText: 'Sin color',
					palette: [
						["#ea9999", "#f9cb9c", "#ffe599", "#b6d7a8", "#a2c4c9", "#9fc5e8", "#b4a7d6",
							"#d5a6bd"
						],
						["#c00", "#e69138", "#f1c232", "#6aa84f", "#45818e", "#3d85c6", "#674ea7", "#a64d79"],
						["#600", "#783f04", "#7f6000", "#274e13", "#0c343d", "#073763", "#20124d", "#4c1130"],
						["#f00", "#f90", "#ff0", "#0f0", "#0ff", "#00f", "#90f", "#f0f"],
						["#000", "#444", "#666", "#999", "#ccc", "#eee", "#f3f3f3", "#fff"],
						['rgba(247, 202, 201, 1)', 'rgba(178, 219, 191, 1)', 'rgba(255, 211, 181, 1)',
							'rgba(197, 225, 165, 1)', 'rgba(224, 187, 228, 1)', 'rgba(255, 223, 211, 1)',
							'rgba(181, 234, 215, 1)', 'rgba(243, 224, 220, 1)',
						],
						['rgba(215, 189, 226, 1)', 'rgba(249, 213, 229, 1)', 'rgba(230, 213, 184, 1)',
							'rgba(199, 206, 234, 1)', 'rgba(217, 201, 232, 1)', 'rgba(178, 223, 238, 1)',
							'rgba(255, 235, 205, 1)', 'rgba(224, 238, 224, 1)',
						],
						['rgba(240, 230, 140, 1)', 'rgba(218, 165, 32, 1)', 'rgba(238, 213, 183, 1)',
							'rgba(191, 239, 255, 1)', 'rgba(107, 142, 35, 1)', 'rgba(65, 105, 225, 1)',
							'rgba(153, 50, 204, 1)', 'rgba(255, 20, 147, 1)',
						],
						['rgba(0, 128, 128, 1)', 'rgba(255, 127, 80, 1)', 'rgba(0, 206, 209, 1)',
							'rgba(255, 160, 122, 1)', 'rgba(210, 180, 140, 1)', 'rgba(186, 85, 211, 1)'
						],
					]
				});

				$('.sp-colorize-container.sp-add-on').on('click', function(event) {
					var inputColor = $(this).siblings('input.select-color');
					inputColor.spectrum('show');
					return false;
				});
			});
		</script>
	@endpush
@endonce
