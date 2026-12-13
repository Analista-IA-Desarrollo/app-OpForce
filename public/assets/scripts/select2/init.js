function select2Init(){

	$('.modal .selectpicker, .modal .selectpickerAjax ').each(function(i) {
		idModal = '#'+$(this).closest('.modal').attr('id');
		$(this).attr('data-dropdown-parent', idModal);
	})

	jQuery('select.readonly option:not(:selected)').attr('disabled',true);
	$.fn.select2.defaults.set('theme', 'bootstrap');
	$.fn.select2.defaults.set('width', '100%');
	$('.selectpicker').select2();
	initSelect2Ajax();
};

function initSelect2Ajax(){
	$('.selectpickerAjax').select2({
		ajax: {
			cache: true,
			scroll: true,
			delay: 450,
			//headers : {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
			dataType: 'json',
			data: function (params) {
				return { q: params.term, page: params.page };
			},
			processResults: function (data, params) {
				params.page = params.page || 1;
				return {
					results: data.data,
					pagination: {
						more: (params.page * 30) < data.total
					}
				};
			}
		},
	});
};

$(function () {
	select2Init();
	$('form').on('reset', function() {
		$('.selectpicker').val([]).trigger('change');
	});

	// on first focus (bubbles up to document), open the menu
	$(document).on('focus', '.select2-selection.select2-selection--single', function (e) {
		$(this).closest(".select2-container").siblings('select:enabled').select2('open');
	});

	// steal focus during close - only capture once and stop propogation
	$('.selectpicker, .selectpickerAjax').on('select2:closing', function (e) {
		$(e.target).data("select2").$selection.one('focus focusin', function (e) {
			e.stopPropagation();
		});
	});

	// Al resetear el formulario, los select2 refrescan sus valores.
	$('button[type="reset"], input[type="reset"]').click(function() {
		const $form = $(this).closest('form');
		setTimeout(() => {
			$form.find('.selectpicker').trigger('change');
		}, 10);
	});
});