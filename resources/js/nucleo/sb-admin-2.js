var sidebarMenu = $('#sidebar .nav-first-level');
var sidebarMenuSubs = $('#sidebar .nav-second-level, #sidebar .nav-third-level');
var btnMenuToogle = $('#btn-menu-toogle');
// var btnZoom = $('.btn-zoom');

$(function() {
	// Configuración inicial del menú lateral
	btnMenuToogle.click(function(event) {
		event.preventDefault();
		handleSidebarToggler(btnMenuToogle);
	});
	handleSidebarToggler(btnMenuToogle);
	$('body.sidebar-closed #wrapper .sidebar').css('display','')

	// Evento para colapsar/expandir elementos del menú (con soporte táctil)
	$('#sidebar-area .dropdown-collapse').on((jQuery.support.touch ? 'tap' : 'click'), function(e) {
		var menu = $(this); // Elemento del menú que fue clickeado
		var $parent_li = menu.parent('li'); // Elemento padre LI del menú

		// Manejo de grupos de menú al mismo nivel
		var menuGroup = menu.siblings('.nav');
		if(menuGroup.attr('class')){
			// Busca clases que coincidan con el patrón nav-[palabra]-level
			var regexClass = /nav-[a-z]+-level/;
			var classSiblings = menuGroup.attr('class').match(regexClass);
			// Encuentra todos los menús con la misma clase de nivel
			var menusSiblings = $('#sidebar .'+classSiblings)
			// Cierra todos los menús hermanos y quita la clase active
			menusSiblings.collapse('hide').parent('li').removeClass('active');
		}

		// Si el sidebar está cerrado y no es un encabezado de nivel y no tiene enlace real
		if ( $('body').hasClass('sidebar-closed') 
			&& !$parent_li.hasClass('nav-header-level') 
			&& ( menu.attr('href')=='#' || menu.attr('href')=='undefined' )
		) {
			return false; // No hace nada en este caso
		}
		
		// Alterna la clase 'active' en el elemento padre y muestra/oculta el submenú
		$parent_li.toggleClass('active').children('ul').collapse('show');
	});

	// Muestra mensaje de carga al hacer clic en enlaces del menú
	$('.nav a.dropdown-collapse, .nav a.dropdown-toggle, .dropdown-menu a').on((jQuery.support.touch ? 'tap' : 'click'), function(e) {
		var menu = $(this);
		
		// Si es Ctrl+Click, Cmd+Click (Mac) o Click con rueda del mouse (abre en nueva pestaña)
		if (e.ctrlKey || e.metaKey || e.which === 2 || menu.attr('target') === '_blank') {
			return true; // Permite el comportamiento normal sin mostrar el modal
		}

		// Si el enlace no es # o undefined, muestra modal de carga
		if (menu.attr('href')!=='#' && menu.attr('href')!=='undefined') {
			$('#msgModalLoading').modal('show');
		}
	});
});


//Loads the correct sidebar on window load,
//collapses the sidebar on window resize.
// Sets the min-height of #page-wrapper to window size
$(function() {
	var width = (window.innerWidth > 0) ? window.innerWidth : screen.width;
	
	$(window).bind('load resize', function() {
		let topOffset = 50;
		var body = $('body');
		
		width = (this.window.innerWidth > 0) ? this.window.innerWidth : this.screen.width;
		
		if (width < 768) {
			$('div.navbar-collapse').addClass('collapse');
			topOffset = 100; // 2-row-menu

			if (isSidebarClosed()) {
				body.removeClass('sidebar-closed');
			}
			btnMenuToogle.hide();
			// btnZoom.hide();
		} else {
			$('div.navbar-collapse').removeClass('collapse');
			body.toggleClass('sidebar-closed', Boolean(+getCookieValue('sidebarClosed')));
			btnMenuToogle.show();
			// btnZoom.show();
		}

		var height = ((this.window.innerHeight > 0) ? this.window.innerHeight : this.screen.height) - 1;
		height = height - topOffset;
		if (height < 1) height = 1;
		if (height > topOffset) {
			var heightNavTop = $('nav.navbar-fixed-top').outerHeight();
			var heightFooter = $('footer.navbar-fixed-bottom').outerHeight();
			$('#page-wrapper').css('min-height', (height-(heightNavTop+heightFooter+45)) + 'px');
		}
	});

	var url = window.location.href.replace('#', '');

	var element = $('ul.nav a').filter(function() {
			return this.href == url;
		}).addClass('active').parent().parent().addClass('in').parent();

	if (element.is('li')) {
		element.addClass('active').parent().addClass('in').closest('.nav-first-level').addClass('active');
	}
});

//Top Toggler
var handleSidebarToggler = function (btn) {
	var body = $('body');
	var isClosed = isSidebarClosed();

	btn.find('.fas')
		.toggleClass('fa-caret-right', !isClosed)
		.toggleClass('fa-caret-left', isClosed);

	body.toggleClass('sidebar-closed', !isClosed);
	
	var sidebarMenuSubs = $('#sidebar .nav-second-level.collapse, #sidebar .nav-third-level.collapse');
	
	$('#sidebar-area .dropdown-collapse').parent('li').children('ul').css('height', '');
	$('.sidebar-search', $('.page-sidebar')).removeClass('open');

	if (isClosed) {
		btn.find('span.side-menu-title')
			.text('Menú Compacto');
		sidebarMenuSubs.removeClass('in');
	} else {
		btn.find('span.side-menu-title')
			.text('Menú Completo');
		// sidebarMenuSubs.addClass('collapse');
	}

	setCookieValue('sidebarClosed', +!isClosed);
	// $(window).trigger('resize');
};


//getNavigator
function getNavigator() {
	var browserName = navigator.userAgent.toLowerCase();

	if (browserName.indexOf('chrome') > -1) {
		browserName = 'chrome';
	} else if (browserName.indexOf('firefox') > -1) {
		browserName = 'firefox';
	} else if (browserName.indexOf('safari') > -1) {
		browserName = 'safari';
	} else if (browserName.indexOf('edge') > -1) {
		browserName = 'edge';
	} else if (browserName.indexOf('msie') > -1 || browserName.indexOf('trident') > -1) {
		browserName = 'msie';
	} else {
		browserName = 'nd';
	}
	return browserName;
}


//Obtener estado del menú lateral. true=Cerrado, false=Abierto
function isSidebarClosed() {
	return $('body').hasClass('sidebar-closed');
}

//Input de filtro
$('.sidebar-search a').on('click', function (event) {
	$('#search-menu').focus().select();
})
$('#search-menu').on('input', function (event) {
	var filter = $(this).val().toLowerCase();
	var sidebar = $('#sidebar').find('.nav-first-level');
	
	sidebar.each(function(){
		var itemsMenu = $(this).find('.nav-second-level > li');
		var count = 0; 

		itemsMenu.each(function(){
			var item = $(this);

			if(item.text().trim().toLowerCase().indexOf(filter) == -1){
				item.hide();
			} else {
				item.show();
				count++;
			}

			if(count>0)
				itemsMenu.parent().parent().show();
			else
				itemsMenu.parent().parent().hide();
		});
	});
})


//Validar inputs
$(document).on('dp.hide dp.change', '.dttmpicker', function(e){
	var input = $(this).find('input');
	checkValidInput(input);
});
$(document).on('change keyup focus select2:open select2:close', 'label+input, .selectpicker, .selectpickerAjax', function(e){
	var input = $(this);
	checkValidInput(input);
});
function checkValidInput(input) {
	var parent = input.closest('.form-group');
	var helpExist = parent.find('.help-block').length > 0;
	if(!helpExist){
		parent.toggleClass('has-error', input.is(':invalid'));
	}
}


// Labels con animación para los formularios
$(document).ready(function () {
	// Función para agregar o quitar la clase 'with-data' en función de los cambios en el input
	$(document).on('input change dp.change', '.form-control, .input-group.dttmpicker', function () {
		var input = $(this).hasClass('form-control') ? $(this) : $(this).find('input.form-control');
		let isEmpty = input.val() !== '' && input.val() !== null;
		input.toggleClass('with-data', isEmpty);
	});

	window.checkInputWithData = function () {
		$('.selectpicker, .input-group.dttmpicker input.form-control, .form-control').each(function () {
			var input = $(this);
			if (input.val() !== '' && input.val() !== null) {
				input.addClass('with-data');
			}
		})
	}
	checkInputWithData();
});


$(document).ready(function () {
	// Zoom
	// if(+getCookieValue('sizeZoom')!==null){
	// 	zoom();
	// }
	// $('#btn-zoom-up, #btn-zoom-down').click(function () {
	// 	var up = $(this).attr('id')==='btn-zoom-up' ? true : false;
	// 	zoom(up);
	// });

	//Dark mode
	// Evento para cambiar a modo nocturno cuando se presiona el botón
	$('#darkModeToggle').change(function() {
		var isChecked = $(this).is(':checked');
		$('#darkColor').prop('disabled', !isChecked);
		setCookieValue('darkMode', +isChecked);
	});


});

function zoom(up=null) {
	var sizeZoom = +getCookieValue('sizeZoom') ?? 0;

	if(up!==null){
		sizeZoom = up ? ++sizeZoom : --sizeZoom;
		if(sizeZoom===0){
			deleteCookie('sizeZoom');
		} else {
			setCookieValue('sizeZoom', sizeZoom);
		}
	}

	if(getNavigator()!=='nd'){
		$('body, .sidebar .sidebar-nav .nav li i, h1, h2, h3, h4, h5, .btn, input, .form-control, .control-label, .navbar-brand').each(function(){
			changeCss($(this), 'fontSize', sizeZoom);
		})
		
		$('.navbar-brand img').each(function(){
			changeCss($(this), 'width', sizeZoom);
		})

		// var navTop = $('nav.navbar-fixed-top');//.css('min-height', 'auto');
		// changeCss(navTop, 'height', sizeZoom);

		$('#btn-group-zoom>small').text(sizeZoom+'px');
	} else {
		var valZoom = (100+(sizeZoom*5))+'%';
		// document.body.style.zoom = valZoom;
		$('body').css({
					'zoom': valZoom,
					'-moz-transform': 'scale(' + valZoom + ')',
					'-moz-transform-origin': '0 0'
				});
		$('#btn-group-zoom>small').text(valZoom);
	}

	if(sizeZoom===5){
		$('#btn-zoom-up').prop('disabled',true);
		return;
	}
	if(sizeZoom===-5){
		$('#btn-zoom-down').prop('disabled',true);
		return;
	}
	$('#btn-zoom-up, #btn-zoom-down').prop('disabled',false);
};


function changeCss(obj, attr, sizeZoom) {
	var defaultSize = parseInt(obj.css(attr, '').css(attr));
	var newSize = defaultSize + sizeZoom;
	obj.css(attr, newSize + 'px');
}


//Retorna el valor de una llave en la cookie de sesión.
function getCookieValue(name) {
	var cookies = document.cookie.split('; ');

	for (var i = 0; i < cookies.length; i++) {
		var cookie = cookies[i].split('=');
		if (cookie[0] === name) {
		  return cookie[1];
		}
	}
	return null;
}

//Asigna valor a una llave en la cookie de sesión.
function setCookieValue(name, value) {
	document.cookie = name+'='+value+'; path=/';
}

// Elimina una llave de la cookie estableciendo la fecha de caducidad en el pasado.
function deleteCookie(name) {
	document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
}
