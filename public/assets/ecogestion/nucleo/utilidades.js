/**
 * Clase para manipular fechas y realizar operaciones relacionadas.
 * @constructor
 */
function Fecha(){
	this.f = new Date();
	this.dia=function(f){
		return f.getDate() < 10 ? "0" + f.getDate() : f.getDate();
	}

	this.mes=function(f){
		return f.getMonth() < 9 ? "0" + (f.getMonth() + 1) : (f.getMonth() + 1); 
	}	

	this.hoy = function(){
		return "".concat(this.f.getFullYear()).concat("-"+this.mes(this.f)).concat("-"+this.dia(this.f));
	}

	this.varFecha=function(fechaP){
		return new Date(fechaP);
	}
	this.formatoFecha=function(f){
		return "".concat(f.getFullYear()).concat("-"+this.mes(f)).concat("-"+this.dia(f));
	}
	this.validaFecha = function (fechaMenor,FechaMayor) {
		var f1=new Date($("#"+fechaMenor).val());
		var f2=new Date($("#"+FechaMayor).val());
		if (f1>f2) {			
			return true;
		}
		return false;
	}
	this.limpiaElemento=function(elemento){
		$('#'+ elemento).val("");
	}

	this.elementoFechaActual=function(elemento){
		$('#'+ elemento).val(this.hoy());
	}

	this.mensaje=function(msj){
		toastr.error(msj,'Error en la fecha',
			{"hideMethod": "fadeOut",
			"timeOut": "5000",
			"progressBar": true,
			"closeButton": true,
			"positionClass": "toast-top-left",
		});
	};
	
	this.cantDias=function(fechaIni,fechaFin){
		var fecha1 = moment(fechaIni);
		var fecha2 = moment(fechaFin);
		return fecha2.diff(fecha1, 'days')+1;
	}
	this.fechaElemento=function(elemento){
		return $('#'+ elemento).val();
	}
	this.sumaDias=function(fecha, dias){
		var f=new Date(fecha);
		f.setDate(f.getDate() + (parseInt(dias)+1));
		return this.formatoFecha(f);
	}
	
}

/**
 * Formatea un número agregando puntos como separadores de miles.
 * @param {number} num - El número a formatear.
 * @returns {string} El número formateado como cadena de texto.
 */
function formatNumber(num)
{
	const exp = /(\d)(?=(\d{3})+(?!\d))/g;
	const rep = '$1.';
	try{
		num = num.toString().replace(exp,rep) ?? 'ERR';
		//(new Intl.NumberFormat().format(num));
	} catch(e){
		console.warn(e);
	}
	return num;
}

/**
 * Convierte una cadena de texto en un número, eliminando puntos y símbolos de dólar.
 * @param {string} nStr - La cadena de texto que representa un número.
 * @returns {number} El número convertido.
 */
function strAsNumber(nStr)
{
	nStr = nStr.replace(/\./g, '').replace('$', '')
	if(~nStr.indexOf('%')){
		nStr.replace('%', '');
		nStr = parseFloat(nStr)/100;
	}
	return nStr;
}

/**
 * Convierte una cadena de texto en un número entero, eliminando puntos y símbolos de dólar.
 * @param {string} nStr - La cadena de texto que representa un número entero.
 * @returns {number} El número entero convertido.
 */
function strToInt(nStr)
{
	return parseInt(strAsNumber(nStr)) || 0;
}

/**
 * Convierte una cadena de texto en un número de punto flotante, eliminando puntos y símbolos de dólar.
 * @param {string} nStr - La cadena de texto que representa un número de punto flotante.
 * @returns {number} El número de punto flotante convertido.
 */
function strToFloat(nStr)
{
	return parseFloat(strAsNumber(nStr),2) || 0;
}

/**
 * Pausa la ejecución del programa durante un período de tiempo dado en milisegundos.
 * @param {number} ms - La cantidad de milisegundos para pausar.
 * @returns {Promise} Una promesa que se resuelve después de la pausa.
 */
function sleep(ms) {
	return new Promise(resolve => setTimeout(resolve, ms));
}

/**
 * Obtiene el valor de un parámetro de URL de la dirección actual.
 * @param {string} name - El nombre del parámetro a buscar.
 * @returns {string} El valor del parámetro de URL o '0' si no se encuentra.
 */
function urlParam(name){
	var results = new RegExp('[\?&]' + name + '=([^&#]*)').exec(window.location.href);
	return results ? results[1] : 0;
}

/**
 * Convierte la primera letra de un texto en mayúscula y el resto en minúscula.
 * @param {string} string - La cadena de texto a convertir.
 * @returns {string} La cadena con la primera letra en mayúscula y las demás en minúscula.
 */
function ucwords(string){
	return string.charAt(0).toUpperCase() + string.slice(1).toLowerCase();
}

/**
 * Alternar el modo de pantalla completa de un elemento HTML.
 * @param {string} btn - El botón o elemento que inicia o finaliza el modo de pantalla completa.
 * @param {string} elem - El elemento HTML que se debe mostrar en pantalla completa.
 */
function toggleFullscreen(btn, elem) {
	elem = $(elem)[0] || document.documentElement;
	icon = $(btn).find('i.fas');
	if (!document.fullscreenElement && !document.mozFullScreenElement &&
		!document.webkitFullscreenElement && !document.msFullscreenElement) {
		if (elem.requestFullscreen) {
			elem.requestFullscreen();
		} else if (elem.msRequestFullscreen) {
			elem.msRequestFullscreen();
		} else if (elem.mozRequestFullScreen) {
			elem.mozRequestFullScreen();
		} else if (elem.webkitRequestFullscreen) {
			elem.webkitRequestFullscreen(Element.ALLOW_KEYBOARD_INPUT);
		}
		$('#page-wrapper').css('overflow-y','scroll')
						.css('padding','0 5px')
						.css('background-color', '#fff');
	} else {
		if (document.exitFullscreen) {
			document.exitFullscreen();
		} else if (document.msExitFullscreen) {
			document.msExitFullscreen();
		} else if (document.mozCancelFullScreen) {
			document.mozCancelFullScreen();
		} else if (document.webkitExitFullscreen) {
			document.webkitExitFullscreen();
		}
		$('#page-wrapper').css('overflow-y','')
						.css('padding','')
						.css('background-color', '');
	}
	icon.toggleClass('fa-expand-arrows-alt').toggleClass('fa-compress-arrows-alt');
}

/**
 * Valida si un string corresponde a un JSON válido
 * @param {string} $str - Texto a evaluar
 * @returns {boolean}
 */
function isJSON(str) {
    if (typeof str !== 'string') {
        return false;  // No es un string, por lo tanto no es un JSON
    }
    try {
        JSON.parse(str);
        return true;  // Si JSON.parse no falla, es un JSON válido
    } catch (e) {
        return false;  // Si falla, no es un JSON válido
    }
}

/**
 * Realiza una solicitud AJAX para obtener datos y ejecutar una función de retorno.
 * @param {string} $url - La URL de la solicitud AJAX.
 * @param {string} $funcName - El nombre de la función de retorno.
 * @param {object} $data - Los datos a enviar en la solicitud AJAX.
 * @param {string} $type - El tipo de solicitud (por defecto, 'POST').
 * @param {object} $obj - El objeto relacionado con la solicitud.
 * @param {boolean} $reload - Indica si se debe recargar la página después de la solicitud.
 */
function ajaxGetData($url, $funcName, $data={}, $type='POST', $obj=null, $reload=false) {
	$('body').css('cursor', 'progress');
	let csrfToken = $('input[name="_token"]').val();
	var contentType = isJSON($data) ? 'application/json' : false;

	try {
		$.ajax({
			url: $url,
			type: $type,
			data: $data,
			dataType: 'json',
			processData: false,
			contentType: contentType,
			headers: { 'X-CSRF-TOKEN': csrfToken }
		}).done(function( data, textStatus, jqXHR ) {
			clearAlertErrors();
			if ( data.status==='OK' ){
				if( $reload ){
					var url = window.location.origin + window.location.pathname;
					window.location.href = url;
					//location.reload()
				} else {
					window[$funcName](data.data ?? data, textStatus, jqXHR, $obj);
				}
			}
			else if( data.status==='ERR' ){
				if( data.reload && $reload ){
					location.reload()
				} else {
					showFailValidation(data.data ?? data.msg);
				}
			}
			else {
				toastr['error']('Error en controlador');
				console.warn(data, textStatus, jqXHR);
			}
		})
		.always(function() {
			if($.isFunction(window['completed'])){
				window['completed']();
			}
		})
	} catch(err) {
		console.warn(err.message);
		if($.isFunction(window['completed'])){
			window['completed']();
		}
	}
}

/**
 * Convierte la respuesta de error del servidor ({msg|message, errors:{campo:[texto]}})
 * en texto para el usuario: el mensaje y cada error en su propia línea, sin repetir.
 * Devuelve '' si la respuesta no trae mensajes.
 * @param {jqXHR} jqXHR
 * @returns {string} HTML escapado, listo para toastr.
 */
function mensajeErrorLegible(jqXHR) {
	var r = jqXHR.responseJSON;
	if (!r) {
		try { r = JSON.parse(jqXHR.responseText); } catch (e) { return ''; }
	}
	if (!r || typeof r !== 'object') return '';

	var esc = function (t) { return $('<div>').text(String(t)).html(); };
	var lineas = [];
	if (r.errors && typeof r.errors === 'object') {
		$.each(r.errors, function (campo, textos) {
			$.each($.isArray(textos) ? textos : [textos], function (i, t) {
				if (t && lineas.indexOf(String(t)) < 0) lineas.push(String(t));
			});
		});
	}
	var titulo = r.msg || r.message || '';
	// Laravel repite el primer error en "message"; si hay lista, no lo dupliques.
	if (lineas.length && (!r.msg || lineas.indexOf(titulo) >= 0 || /\(and \d+ more errors?\)$/.test(titulo))) {
		titulo = lineas.length > 1 ? 'Revise lo siguiente:' : '';
	}
	if (!lineas.length) return titulo ? esc(titulo) : '';
	if (lineas.length === 1 && !titulo) return esc(lineas[0]);

	return (titulo ? esc(titulo) + '<br>' : '') + lineas.map(function (t) { return '• ' + esc(t); }).join('<br>');
}

/**
 * Configuración inicial de ajax
 */
$.ajaxSetup({
	error: function( jqXHR, textStatus, errorThrown ) {
		var contentType = jqXHR.getResponseHeader('content-type');
		if(contentType === null || !contentType.includes('text/plain')){
			// Mensajes para el usuario: qué pasó y qué hacer, nunca el JSON crudo.
			var legible = jqXHR.status >= 400 && jqXHR.status < 500 ? mensajeErrorLegible(jqXHR) : '';
			if (textStatus === 'abort') {
				msgErr = 'Se canceló la consulta.';
			} else if (jqXHR.status === 0) {
				msgErr = 'No hay conexión con el servidor. Revise su red e intente de nuevo.';
			} else if (jqXHR.status == 404) {
				msgErr = 'No se encontró lo que pidió (puede haber sido borrado). Recargue la página con F5.';
			} else if (jqXHR.status == 419 || jqXHR.statusText === 'Unauthorized' || ((contentType || '').includes('text/html') && textStatus==='parsererror')) {
				msgErr = 'Su sesión caducó. Presione F5 e ingrese de nuevo.';
			} else if (jqXHR.status == 403) {
				msgErr = legible || 'No tiene permiso para hacer esto. Si lo necesita, pídalo a su administrador.';
			} else if (legible) {
				msgErr = legible;
			} else if (jqXHR.status >= 500) {
				msgErr = 'Ocurrió un error en el servidor. Intente de nuevo; si se repite, avise a soporte.';
			} else if (textStatus === 'parsererror') {
				msgErr = 'El servidor respondió algo que no se pudo leer. Recargue la página e intente de nuevo.';
			} else if (textStatus === 'timeout') {
				msgErr = 'El servidor tardó demasiado en responder. Intente de nuevo en un momento.';
			} else {
				msgErr = 'No se pudo completar la acción. Intente de nuevo; si se repite, avise a soporte.';
			}

			if(errorThrown!='abort'){
				toastr['error'](msgErr);
			}
			console.warn(msgErr, jqXHR, textStatus, errorThrown );
		}
	},
	complete: function(xhr, status) {
		$('#msgModalLoading').modal('hide');
		$('body').css('cursor', 'auto');
	}
});


/**
 * Resetea las alertas creadas en los formularios. 
 * @returns void
 */
function clearAlertErrors(){
	$('form').find('.form-group').each(function(){
		$(this).removeClass('has-error')
			.find('.help-block').remove();
	});
}

/**
 * Muestra alertas en caso de error al guardar un registro por ajax.
 * @param {string} msg - texto JSON con mensajes de error.
 * @returns void
 */
function showFailValidation(msg) {
	if(msg.FAIL){
		msg = JSON.parse(msg.FAIL);
		for (let key in msg) {
			let div = $('#'+key).closest('.form-group');
			if(div.length>0){
			    div.addClass('has-error');
				div.append(`<span class="help-block">
					<strong>${msg[key]}</strong>
				</span>`);
			} else {
				toastr['error'](msg[key], key);
			}
			//console.log(`Campo: ${key}, Error: ${msg[key]}`);
		}
	} else {
		try {
			msg = JSON.stringify(JSON.parse(msg));;
		} catch(err) {
			console.warn(msg);
		}
		toastr['error'](msg);
	}
};


/**
 * Genera un color aleatorio en formato RGBA.
 * @returns {string} El color aleatorio en formato RGBA.
 */
function randomColorFactor() {
	return Math.round(Math.random() * 255);
};

/**
 * Valida si un valor es un número.
 * @param {*} x - El valor a validar.
 * @returns {boolean} `true` si el valor es un número, `false` en caso contrario.
 */
function randomColor() {
	return 'rgba(' + randomColorFactor() + ',' + randomColorFactor() + ',' + randomColorFactor() + ',0.8)';
};

/**
 * Valida si un valor es un número entero. (Compatibilidad para IE11 e inferiores)
 * @param {*} x - El valor a validar.
 * @returns {boolean} `true` si el valor es un número, `false` en caso contrario.
 */
function isNumber(x) {
	return ! isNaN (x-0) && x !== null && x !== "" && x !== false;
}

/**
 * Obtiene un color predeterminado en formato RGBA a partir de su nombre o índice.
 * @param {string|number} name - El nombre o índice del color.
 * @returns {string|false} El color en formato RGBA o `false` si no se encuentra.
 */
function getColor(name) {
	var colorsRGB = {
		'rosybrown':     'rgba(247, 202, 201, 1)', //Rosa pastel suave
		'mintcream':     'rgba(178, 219, 191, 1)', //Verde menta pastel
		'peachpuff':     'rgba(255, 211, 181, 1)', //Melocotón pastel suave
		'palegreen':     'rgba(197, 225, 165, 1)', //Verde pastel claro
		'thistle':       'rgba(224, 187, 228, 1)', //Lila pastel suave
		'mistyrose':     'rgba(255, 223, 211, 1)', //Melocotón pastel claro
		'paleturquoise': 'rgba(181, 234, 215, 1)', //Verde agua pastel suave
		//'pink':          'rgba(243, 224, 220, 1)', //Rosa pastel claro
		'lavenderblush': 'rgba(215, 189, 226, 1)', //Lila pastel claro
		//'lightpink':     'rgba(249, 213, 229, 1)', //Rosa pastel suave
		'beige':         'rgba(230, 213, 184, 1)', //Beige pastel
		'lavender':      'rgba(199, 206, 234, 1)', //Azul lavanda pastel
		'thistle':       'rgba(217, 201, 232, 1)', //Lila pastel suave
		'skyblue':       'rgba(178, 223, 238, 1)', //Azul cielo pastel
		'peachpuff':     'rgba(255, 235, 205, 1)', //Durazno pastel
		'honeydew':      'rgba(224, 238, 224, 1)', //Verde menta pastel suave
		'palegoldenrod': 'rgba(240, 230, 140, 1)', //Amarillo pastel suave
		'goldenrod':     'rgba(218, 165, 32, 1)',  //Oro pastel
		'burlywood':     'rgba(238, 213, 183, 1)', //Marrón pastel suave
		'lightskyblue':  'rgba(191, 239, 255, 1)', //Celeste pastel suave
		'olive':         'rgba(107, 142, 35, 1)',  //Verde oliva
		'royalblue':     'rgba(65, 105, 225, 1)',  //Azul real
		'darkviolet':    'rgba(153, 50, 204, 1)',  //Violeta oscuro
		'deeppink':      'rgba(255, 20, 147, 1)',  //Rosa intenso
		'teal':          'rgba(0, 128, 128, 1)',   //Azul verdoso oscuro
		'coral':         'rgba(255, 127, 80, 1)',  //Naranja coralino
		'turquoise':     'rgba(0, 206, 209, 1)',   //Turquesa claro
		'lightsalmon':   'rgba(255, 160, 122, 1)', //Salmón claro
		'tan':           'rgba(210, 180, 140, 1)', //Marrón claro
		'darkorchid':    'rgba(186, 85, 211, 1)'   //Orquídea oscuro
	};

	//Si name es un número, entonces se debe buscar el indice en el arreglo
	if(isNumber(name)){
		index = name;
		var keys = Object.keys(colorsRGB);
		if(index >= 0 && index < keys.length )
			return colorsRGB[keys[index]];
		else
			return randomColor();
	}//Sino, entonces se buscará por llave asociativa.
	else if (typeof colorsRGB[name.toLowerCase()] != 'undefined'){
		return colorsRGB[name.toLowerCase()];
	}
	//No se encontró...
	return false;
};

/**
 * Convierte un color en varios formatos (nombre, RGB, RGBA, hexadecimal) a RGB estándar.
 * @param {string} color - El color a convertir.
 * @returns {string} El color en formato RGB estándar.
 */
function colorToRGB(color) {
    var standardizedColor = color;
    if (color.startsWith("rgba")) {
        var rgbaValues = color.match(/[\d.]+/g);
        if (rgbaValues.length >= 3) {
            standardizedColor = "rgb(" + rgbaValues[0] + "," + rgbaValues[1] + "," + rgbaValues[2] + ")";
        }
    } else if (color.startsWith("#")) {
        standardizedColor = hexToRGB(color);
    }
    return standardizedColor;
}

/**
 * Convierte un color en formato hexadecimal a RGB.
 * @param {string} hex - El color en formato hexadecimal.
 * @returns {string} El color en formato RGB.
 */
function hexToRGB(hex) {
    var r = parseInt(hex.slice(1, 3), 16);
    var g = parseInt(hex.slice(3, 5), 16);
    var b = parseInt(hex.slice(5, 7), 16);
    return "rgb(" + r + "," + g + "," + b + ")";
}

/**
 * Determina el color de texto adecuado (blanco o negro) en función de la luminosidad del color de fondo.
 * @param {string} backgroundColor - El color de fondo.
 * @returns {string} El color de texto (blanco o negro).
 */
function getTextColorForBackground(backgroundColor) {
    var standardizedColor = colorToRGB(backgroundColor);
    var rgbValues = standardizedColor.match(/[\d.]+/g);
    if (Array.isArray(rgbValues) && rgbValues.length === 3) {
        var r = parseFloat(rgbValues[0]);
        var g = parseFloat(rgbValues[1]);
        var b = parseFloat(rgbValues[2]);
        var luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        if (luminance > 0.5) {
            return '#333';
        } else {
            return 'white';
        }
    }
    return 'black'; // Valor predeterminado si no se pudo determinar el color
}