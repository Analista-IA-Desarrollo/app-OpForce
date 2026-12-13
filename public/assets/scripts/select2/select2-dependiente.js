function fillDropDownAjax($selectPadre, $selectHijo, $url, $idBusqueda, $nombreBusqueda, $msgModel, $optgroup) {
    // Normalizar: siempre trabajar con array de padres
    let padres = Array.isArray($selectPadre) ? $selectPadre : [$selectPadre];

    // Escuchar a todos los padres
    padres.forEach(function(padre) {
        $(document).on('change', '#' + padre, function() {
            actualizarHijo();
        });
    });

    function actualizarHijo() {
        $selectHijo.empty().prop('disabled', true);

        // Obtener valores de todos los padres
        let valores = padres.map(function(padre) {
            return $('#' + padre).val();
        });

        // Verificar que todos tengan valor
        if (valores.some(v => v === null || v === '')) {
            return; // No disparamos AJAX aún
        }

        // Construir id con coma
        let padre_id = valores.join(',');

        $.ajax({
            type: 'get',
            url: $url,
            data: { id: padre_id },
            success: function(data) {
                data = data.data ? data.data : data;
                if (data.length == 0) {
                    var msg = 'No se encontraron datos de ' + $msgModel + ' para la opción seleccionada.';
                    toastr['warning'](msg, $msgModel);
                    $selectHijo.next().find('input').attr('placeholder', msg);
                } else {
                    let grp = [];
                    $.each(data, function(index, value) {
                        let opt = $('<option value="' + value[$idBusqueda] + '">' +
                            value[$nombreBusqueda] +
                            '</option>');

                        if (value['tags']) {
                            $.each(value['tags'], function(tag, val) {
                                opt.attr('data-' + tag, val);
                            });
                        }

                        if (value[$optgroup]) {
                            if (grp[value[$optgroup]] === undefined) {
                                grp[value[$optgroup]] = $('<optgroup label="' + value[$optgroup] + '"></optgroup>');
                                $selectHijo.append(grp[value[$optgroup]]);
                            }
                            grp[value[$optgroup]].append(opt);
                        } else {
                            $selectHijo.append(opt);
                        }
                    });
                    $selectHijo.prop('disabled', false);

                    $selectHijo.val([]).trigger('change');

                    // Disparar evento personalizado
                    $selectHijo.trigger('dropdown-filled', [$selectHijo]);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                var msgErr;
                if (errorThrown === 'Unauthorized')
                    msgErr = 'Sesión ha caducado. Presione F5 e inicie sesión.';
                else if (errorThrown === 'Forbidden')
                    msgErr = 'Error en la conexión con el servidor. Presione F5.';
                else
                    msgErr = 'No hay datos disponibles para las listas dependientes';

                toastr['error'](msgErr, 'Error');
            }
        });
    }
}
