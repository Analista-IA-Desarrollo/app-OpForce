<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
    type="select" column="12 col-md-4"
    name="VEHI_ID" label="Placa del vehículo"
    :data="$arrVehiculos" required
/>
<x-forms.input
    type="text"
    column="12 col-md-4"
    name="VEHI_TIPO_DISPLAY"
    label="Tipo de vehículo"
    readonly
/>

<!--
    Reemplaza, en el mismo lugar y con la misma etiqueta "Tipo de
    vehículo", al campo de solo lectura de arriba cuando en "Placa del
    vehículo" se está escribiendo una placa NUEVA (que todavía no existe
    en Vehículos): en ese caso el usuario elige aquí si es TRACTOMULA o
    SENCILLO. Para una placa ya existente queda oculto y se ve el texto
    de solo lectura con el tipo ya guardado. Ver actualizarDatosVehiculo()
    y el bloque de Select2 de VEHI_ID más abajo en este mismo archivo.
-->
<x-forms.input
    type="select" column="12 col-md-4"
    name="VEHI_TIPO_NUEVO"
    id="VEHI_TIPO_NUEVO"
    label="Tipo de vehículo"
    :data="['TRACTOMULA' => 'TRACTOMULA', 'SENCILLO' => 'SENCILLO']"
    hidden
/>

<!--
    Siempre visible: avisa si la placa escrita es una que todavía no
    existe en Vehículos ("VEHÍCULO NUEVO") o si ya estaba guardada
    ("VEHÍCULO YA EXISTE EN LA BD"). Ver actualizarDatosVehiculo().
-->
<x-forms.input
    type="text"
    column="12 col-md-4"
    name="VEHI_ESTADO_PLACA"
    id="VEHI_ESTADO_PLACA"
    label="Estado de la Placa"
    readonly
/>

<x-forms.input
    type="select" column="12 col-md-4"
    name="PLNT_ID" label="Planta"
    :data="$arrPlantas"
    :value="old('PLNT_ID', $plantaSeleccionada ?? null)"
    required
/>

<x-forms.input
    type="select" column="12 col-md-4"
    name="MUEL_ID" label="Muelle"
    :data="$arrMuelles" required
/>

<x-forms.input
    type="select"
    column="12 col-md-4"
    name="CARG_TIPO_ACTIVIDAD"
    label="Tipo Actividad"
    :data="[
        'CARGUE' => 'CARGUE',
        'DESCARGUE' => 'DESCARGUE',
        'RE-ESTIBADO' => 'RE-ESTIBADO',
        'POLAR' => 'POLAR',
        'MOVIMIENTO DE PRODUCTO TERMINADO' => 'MOVIMIENTO DE PRODUCTO TERMINADO',
    ]"
    :value="old(
        'CARG_TIPO_ACTIVIDAD',
        isset($cargue) ? $cargue->CARG_TIPO_ACTIVIDAD : 'CARGUE'
    )"
    required
/>

<x-forms.input
    type="select"
    column="12 col-md-4"
    name="CLIENTE_ID"
    label="Cliente"
    :data="$arrClientes"
    :value="old('CLIENTE_ID', isset($cargue) ? $cargue->CLIENTE_ID : null)"
    required
/>

<x-forms.input
    type="select"
    column="12 col-md-4"
    name="CARG_DESTINO"
    label="Destino"
    :data="$arrDestinos"
    :value="old('CARG_DESTINO', isset($cargue) ? $cargue->CARG_DESTINO : null)"
/>
<!-- ==========================================================
     PRODUCTOS
     ========================================================== -->

<div class="col-xs-12" style="margin-top: 20px;">

    <h4>
        <strong>PRODUCTOS</strong>
    </h4>

    <div id="contenedor-productos">

        <!-- Los productos se agregan dinámicamente aquí -->

    </div>

    <button
        type="button"
        id="btn-agregar-producto"
        class="btn btn-primary"
        style="margin-top: 10px;"
    >
        <i class="fa fa-plus"></i>
        Agregar producto
    </button>

</div>

<x-forms.input
    type="select"
    column="12 col-md-4"
    name="TERC_ID"
    label="Responsable"
    :data="
        old('TERC_ID')
        ? [
            old('TERC_ID') => $arrTerceros[old('TERC_ID')] ?? old('TERC_ID')
        ]
        : (
            isset($cargue) && $cargue->TERC_ID
            ? [
                $cargue->TERC_ID => $arrTerceros[$cargue->TERC_ID] ?? $cargue->TERC_ID
            ]
            : []
        )
    "
    :value="old('TERC_ID', isset($cargue) ? $cargue->TERC_ID : null)"
    :dependiente="[
        'selectPadre' => 'PLNT_ID',
        'url' => 'gestion-operativa/control-cargues/cargues/responsables-por-planta',
        'idBusqueda' => 'TERC_ID',
        'nombreBusqueda' => 'TERC_NOMBRE',
        'msgModel' => 'Responsables',
    ]"
    required
/>

<x-forms.input
    type="select"
    column="12 col-md-12"
    name="AUXILIARES[]"
    id="AUXILIARES"
    label="Auxiliares"
    :data="[]"
    :value="old('AUXILIARES', $auxiliaresSeleccionados ?? [])"
    multiple="true"
    required
    disabled
/>

    <x-forms.input
    type="number" column="12 col-md-4"
    name="CARG_BULTOS_FALTANTES" label="Bultos Faltantes"
    value="0"
    readonly
/>

<x-forms.input
    type="number" column="12 col-md-4"
    name="CARG_BULTOS_SOBRANTES" label="Bultos Sobrantes"
    value="0"
    readonly
/>

        <div class="modal fade" id="modalChecklist" role="dialog" tabindex="-1">
        <div class="modal-dialog modal-lg" style="width: 95%; max-width: 1600px;">
            <div class="modal-content">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">
                        Check List - Control Despacho Producto Terminado / Inspección de Vehículos
                    </h4>
                </div>

                <div class="modal-body" style="max-height: 82vh; overflow-y: auto;">

                    {{--
                        ======================================================
                        ENCABEZADO OFICIAL DEL FORMATO (fijo, igual en las
                        dos páginas del formato impreso Sanimax). Son datos
                        fijos del formato en sí, no del cargue: no se leen de
                        ninguna variable ni se guardan en la base de datos.

                        NOTA: el logo de Sanimax queda pendiente (todavía no
                        se tiene el archivo); por ahora se muestra el nombre
                        en texto en su lugar. En cuanto se tenga el logo se
                        puede reemplazar aquí mismo, sin tocar nada más.
                        ======================================================
                    --}}
                    <div style="display:flex; align-items:stretch; border:1px solid #000; margin-bottom:15px; font-size:13px; clear:both; width:100%;">
                        <div style="flex:0 0 150px; padding:8px; border-right:1px solid #000; display:flex; align-items:center; justify-content:center; text-align:center;">
                            <img src="data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/2wBDAQMDAwQDBAgEBAgQCwkLEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBD/wAARCABnAUADASIAAhEBAxEB/8QAHgABAAICAwEBAQAAAAAAAAAAAAgJBgcBBAUDAgr/xABQEAABAwMCAwQFBQsHCgcAAAABAgMEAAUGBxEIEiEJEzFBFCJRYXEVMjdStBYjJDU4QnV2gZGyFzNic4KhxDREU1R0g5Ois9EYNkNjcpLB/8QAHAEBAAIDAQEBAAAAAAAAAAAAAAMEAgUGAQcI/8QAPxEAAQMCAwUECAIIBwEAAAAAAQACAwQRBSExEkFRYYEGE3HBFCIyNZGhsdEVciM0NoKywuHwBxYkRVLS8WL/2gAMAwEAAhEDEQA/ALU6UpREpSlESlK05r7xX6Q8ORt0bPbhNkXK5nmZtlrZS/KSzuQX1oUpIS2CNtyd1HokHY7SwwyVDxHE0kncFHJKyFu3IbBbjpWlNMeMrhy1ZkM27GNSYEe5vnlRbrqlUCQpXklKXgAs+5BVW6t6TQS07tmVpaeYskcscw2oyCOS5pSlRKRKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESvi3JS7IejhJBZ5dyfA8w3//ACvtXRi/jOb8Gv4TRF3qUrw8vy61YZaBdLmXHFvPNxIcVkBT8yU4dmmGk/nLUf2ABSlEJSoj1rS42Gq8JDRcr3KVr3UfWbENEcC+7fV69xLWn5qY8bd1x98gqEeOnop5e3TfYDoVHlHhX9qT2oeruW3c2bRfDYNgjPu9zEXKjm5XJ9R6J2bH3pKj9QJc+JrZUWEVVfcwj1RvOQ/r0VKqxGno7CU5ncNVaF0PTeo/Z9wKcOmpWQXDLcsxy8yr1dHC7KnfL8zvFq8B0LhSABsAkDlAAAAFRwwFfat5l3d6+WI1jiv7FKchh26NuPewllTqfHzSDUkcGe4r0tM2TXXT/Asnt7qghyfjV3djSmhv89TD6EoX/YcQfcakkpajDbupp2F3Br7fE2+/gom1EdaLSQutu2m5ea0ZqD2UGn9wjOvaaaj3qzydt0Rrw03OjqV5DmQG3Ej3+t8KwvEtS+K/gMukSwa22aZl+mKnRHbnx5BloiJJ2BjSFbKbPsYfCQdtkFPjU2r9pRf43NP051CvllkpPMmHLmLlxFn2EOFSk/8AMPdWFt6xXC2S5GnfEBiMVcaY2WX5Ho4cjvsq6EuNHdLjZ81J8PNIrRv7cyUjhTY7Ee7cbBxsW35PFi0/mAVaSihgftxXjdxGbT4j/wAW48GzjFtSMVt2a4XeGLpZ7qyHo0lo9FDzBB6pUDuFJIBBBBG4r3qiVj+FHg7zcZZgs9yZoXmkpv5Vhd6Xk4vMdISzOaUSSYiyUocPigFJJITuJaAgjcVeqYo2EPhdtMdmD5HmP66FbWnldI20gs4a/cciuaUpVZTpSvFyjNcPwiD8p5llVosUQ77P3Ka3GbOw3ICnCAf2VhEHij4cblLRBha5YO48s8qU/Lkccx9gJUAalZBLINpjSRyBUbpY2GznAHxW0aV1rfcbfdojVwtc6PMivJ5m32HUuNrHtCkkg/sNdmoiLZFSapSlKIlKUoiUpSiJSlYbqRrDphpBAj3LUvOLTjzMtRRH9Mf5Vvkbc3doG617bjfYHbcb+NZMY6RwawXJ4LFzmsG042CzKlYPpprbpPrEzKf0zzy05B6Fy+ktxHvvrIV80rbUAtIPXYkbHY1nFevjfE7ZeLHgUa9rxtNNwlKUrBZJSlKIlKUoiUpSiJSlKIlKUoiV0Yv4zm/Br+E13q6MX8Zzfg1/CaIu6elR50vy2JrVqrl2ss2YgYXp0/JxrGFLV95ckoRvc7mfInYhhtXk2l3bbvFVlfFlqTI0o4es1zKBIDNwatxh29e+ykypKgw0pPvSpzm/s1oTC4ruAdl3LkWdKm5UrCrhOccA2UVS1uFSifaEOePsFbWjpr05l3vcGDlfMn4WHgSqFRN+m7v/AIguPTT79FB7X7V7N+LjXNL1mjy5jEyaLRidoQejcdS+Vvp4Bx07OOKPt2J5UDazThU4PsF4c8djXCREjXfOJTI+Ur0tHMWlKHrMRt/5toeG42UvxUfBIhx2WOl8TI9V8h1JuMZLreHwERoPMN+SXK5k8496WW3B/vKtLrb9oa0wEYdT5MaBe2/l8M+Z1WrwWl74Gumzc45clxttXNKVya6NKxDU7Ty2ajY09aZSENzGgXIMoj1mHtunX6p8FDzHvArL6VBVU0VbC6nnbdrhYhYvaHtLXaFRf0Fyxce5XDRnNoqJFtuKZERMSUkLQh3ZSXo6gehQsc3q+G+/1q3zgNnm4taBh8l9+TGs+zNukvEqW5C/9FK1H5y20juyT1IQlR6qNRs1gYOMa7/KUDdtTkqFcU8v1yUhX7yk/vqXIrk+xlVNHFUYVMdruH7IPLO30PQgblRor3cw6tNui5rUfFLrtG4edH7pnwjtSropSIFoiuk8j013fk5tuvIkBS1beIQR03rblQb7WG23WRpHh9zjIWqBDyIplbDolbkZwNk/tCh8TX0LC4GVNZHFJoTn9uqkxCZ1PTPkZqAoHY3atWOLvWqBZLjkTt5ybIn1lU64uEtRWUJK3FhI6NtIQDshAHkANzUxb52Scb5BP3Oa0PuXhKAeW4WhAiOr9n3tfOge/wBfb2GoQaJauZBoZqZZtTcajsSZdpWsLjPkhuSw4godaUR1TuknZQ8CAdjttVs+h3HToPrWmLbEZAnF8jfASbPelpZUtz6rL382918ACFH6ors8cmxGjLXUQtGBuAOfMcLdFy+ER0VW1wqjeQnefpzWnez64ctXtDtSM9Y1JgzbdDiQYsSChmUpy3T1uuKWqQzsQhZSlpI3KQtPeEEAnrOWVKjQmFypj7bDLQ5luOLCUpHtJPQV9BtUZuOnh1zjiLw/FMfwOWwzLg3zmmelylNRURHGlBbriRv3nIpLeyQkq9Y7bbkjkJJ/xWsD6lwZe1zuFh5rpmQ/h9MWQAutoN5zWwMk4suGzE31xb3rZiTbzZ2W2xcUSFpPsIa5iK7OGcUHD5qDPatWI6v4xPnPkJai+nJaedJ8AhDnKpR9wBqLdq7JjAWrGGbvq3kbl3LfV+HDjNRUr28mlBSiAfasE+6oBa1aWXfRbVC/6YXycxPk2KQlAlNJ2Q+2tCXGnAkklJKFpJTudjuNztvW5o8HwzECY6eZxcOXztbzWrqsUrqIB80Q2TzV+NYteNV9LsduT9mv+pOLWy4RiA9EmXmMy80SkKHMhawpO4IPUeBBqPPZu6s5TqboRJt+X3GRcZmJ3VdoYmSFlbrsXuW3WkrUeqigOFG56lKU77kb1BbtEG2//FvmZLSCSzbCTyjr+BNVRosF9IrpKKV1tkE3HiPurdXiogpGVTG3DrZHr9lb1btQMDvFnl5FaM1sM61W8kS50a5Mux45ABIccSopR0IPUjoRWt3uMvhcYunyQ5rjivf83LzJmczW++386B3f/NVUmhOleuXENa5Wjemq0DHIU0Xy5pkvejwGpC0JabcfUAS4rlb2QgBRGyyAOprzdfOG7VDhwvUCz6hxYSmrq0t2BOt8gvRpHIQHEgqSlSVJ5k7pUkdFAjcVtY+zdGJjTyT+vuAte3P+9Frn47U90J44fV3k6K8i0Xi05BbY95sV0iXGBKR3jEqI+l5l1P1krSSlQ94NQp7Qjh2Z1dyjG8nturuFY3d7dbHISrVkt2RBEhgvFYeZUdzvzFSVbp2OyeoI2rSnZcasZDZtWJ2kbs952wX+3SJ7MRSiW481jlUXEDwTztlQVt4lKCeor1O1qQg6i4AVNoJ+RJnUpB/zhFVqPDpcPxdtOx+4kG26x3fJT1NdHWYaZ3Ny0IvvvxWx+z+4b4+k+fXjL7xrFg+QXeTaFwWLPjV5ROUhkuoUt55Q2OwKEAAJIHNuTvsKmjkeomAYfLagZbnOP2SS833zbNxubEZxaN9uZKXFAkbgjcdNxVavZOttDWrLlBpAUMW6EJAP+VtV2+1mQhWqmDFSEk/c8/1KQf8AOjWVbQOrsYNNM/Ua2HC+i8paxtJhoniZlfS/PirH7BqHgGWLkN4tnGP3lcNvvZCbfc2JBZR9ZYQo8o6Hqela+vPGDwyWC7qsdz1sxVEtCy2tLczvkIUPEKcbCkJ/aqqhdCMO1f1OvVy0k0fW4hzKIyflhKHhHZVDYVzbyHdtw0FKG6RvzEpGyugr1+IDhT1Y4bBa3s9atb9vvCltRZtrlKdZ71CQpTSgpCFIVyncbp2IB2PQ1O3s3SMn7iWfM6AWBUJx2odD30cOQ1O5XZY5k+OZfaGL/it+t94tkkbszIMlD7LnwWgkGteZnxU8O+n90csmWav41CuDCuR6KJffOsq+qtLQUUH3K2qnfRrOtcIL0zSXRvIrvGcz1xu3vW+C6EGQsnxSo/zKuUEKcSUnk5gTsOmc60cDuuWhOD/yhZW3YploacbRMVa5y3XIZcUEpLiVNo3SVEJ5kk9SN+nWsR2bpoZ+6qJ7bXsjIE/H4c/ksvx2aWHvIIr29o7grf8ABNTdPtT7Yq8ae5laMhhtkJcct8tD3dKPglYB3QengoA1k1UZcKuqd/0k12xPIbLOeZYm3KNbLowlWyJcN91La21jwVtzBSd/BSQRVw/ETg181L0PzPB8ZcdTd7ranWoHdyO4UqQnZbaefccoUpISdyBsTv03rU4phAw6pZFt+o7ed2ed/BbHDsS9OgdIG+s3dxX7zDiG0MwF5cXMNWsUtclvcKjPXRovjb2tpJX/AHVjdl4yuF6/zEwLfrfiweWrkSJEsxkk+zmdSlP99RX037J22rsjUzVbUqcxdX0BbkLH2Gksx1H80vPJUXSPMhCR7N/Goy8YHCxJ4YMrtNvi5Mq+WTIGHXoD77QbkNqaKQ426lJ5TtzoIUNgQT0BHW/S4VhdVL6PHO4v8LA24ZeaqVOI19NH3z4gG+OYV0cOZEuEVqdAlNSY76A408ysLQ4kjcKSodCD7RXi5HqFgOHyWoWW5xj9kkPt960zcbmxGW4jfbmSlxQJG/TcedV39lXqvk6c1yDRyZcX5FgctK7zBjOKKkw5DbzaHO73+alaXQSkdN0A7Ak7yT4/uH5GtWjEi9WW3IfyjDQ5dLdsgFb7AT+Exx7eZCeYD67aR51rZsMZSV4pJ3+qbet46f1V6GvdU0ZqYW58PDVbytGrOll/uLFnsWpWK3KfJJSxFiXmM886QCSEoSsqUdgT0HgDWV1/PZiGT3jB8otOZ4vJTEutlmNT4T4SPVdbUFJ39qT4EeYJHnVumoPGziNk4VYGu2PrYVeMkjehWi2LUFKbu2xS62seJSwpK1KPmlKfrpq3ifZ6SjfG2A7QebeB/v6FVaDGo6pj3SDZLc+i30NTdN1X77lU6gY0b16QYnyaLtH9K78eLfdc/Pz9Pm7b168T8Zzfg1/Cagd2a2gEuau5cUOoTC5l3vj0huxvSk8zqgtZ9KnEnrzOr5kJV9UOHwWKnjF/Gc34NfwmtViNNFRzmCJ21bU899vBbKjnfUxCV7bX0HJRI7Uu6LhcOttgNucouOVQWnE/WQhp9zb/AOyEn9lZTw1WaDrDwHWDDXHklN3xWZjzilH+acSXo+5+CkpP7qxntSbWudw3wpzbfN8m5RAfWrb5qFtvNfxOJFYh2UuprN0wLKdJpj6fSrFPF3hoJ9ZUWSAlwAexLrZJ/rR7a3DYy7BGyx6sffy8wtY6QNxUxv0cy39/NdPs2lztPNItYpdythTeMbuzvpkRz1Vd7FhkltXmPXSsVOPC8ts+eYnaMysD4et95htTI6gdyErSDyn2KB3BHkQRWEWvRO22HPNQ8itC2mbXqVAY+VYoGxbuDaHGVPoA6bOtOJ5h9ZvfrznaInCDxEq0Vv8AL0Q1RlKiWVFwdixpTx9W1zUuFDiHCfmsrUCd/BCjueiiRyuO4uwYk2R+TJBrwcAMvqF9E7K9kZMYwGpdRjanpi07I1dG7avYbyLA25ka2CsMpX5QtDiAttQUlQ3BB3BFfqpFzCUpXB2260RRyzDF5OoHEgi3x2SuHZ24bs90D1W0IHecpPtUSlIHvJ8jUjaxHFMjxu55flFixmNHUq0Psi7y2uvPPcTzFoq/OWhsNlXX1edKfIge7GyOxS79NxiNdGHLrbo7EqVECvvjTLxWGlkexRacA/8Aia02D4W2idPODtOle5xI0AvYDpx43XjqN9C8tmFnOsehFx8jdelWK6oaa4rq9gt209zSEZNqu7PdOcp5XGlg7odbV+atCgFJPtHmNxWVV1p1zt1sSyu5T48VMh5EZovupQHHVnZDaST1Uo9APEnoK3bHOY4OZqNF45rXNLXaFU3cQHAprXojMl3KDZn8uxVtSltXe1MFxbbXkZMdO62iB4qAUj+kPARw6KGx2UD+0V/RR0NQQ7Sjh30yjaYyNbLDYodlyaBcIzUx2I2GkXJp5zuyHUJ2SpxJUFBe3NsFA7jbbuMJ7SunkbT1LczkCOPMfb4LksSwFsTHT05yGdj5Fa57O/i4yyFmtu0F1BvUi6WS8hTFhky3S49AlJSVJj86uqmVpSQlJ35VBIHRWwn3q9rbproZjQynUnJGbZFdUW4rISXZEtwDfkZaTupZ9uw2G+5IHWqX+GKDcLhxFaaRrYFmR91NudHISCEIeStZ6eXIlW/urPuP3UG85zxOZTBuEpwwsXcRZLewVHkZbQhKnCB7VuKUonz9UeQrOvwSGsxINb6oLdp1vG3zXlHi0tNh5c7Mg2F/DyUhs87U/Ir9O+53QvSRx2VLWWIki7lUmQ6o9B3cOP4q89i4feKhBrE3qanUi9SdY485nMJrqJtzRNSlLwU82laOZKeiPvakbIG3KNhsNtqso7MnSTELFoo3qum3R38kyWXLbcnLSFOx4rLqmkMIP5gJQpattioqG+4SNoVcfzrTvFrnZZcSsIXBQrlO+yhCY3HxFT4TJSxV8lHSx2DQbu1JIIHwUOJsqJKNlTUPuXEWGgAIJ+Kl52Tf0R5t+tCfsTFRO7RD8rfMv6i2fYmqlj2Tf0R5t+tCfsTFRO7RD8rfMv6i2fYmqhoPf0/5f+qmr/c8PiPoVKbsl2Wk6d56+G0hxd+jIUrbqUiKkgfAFSv3muh2twH3Labq2G4udxG/+4ar0uyY+jXO/wBYGPsiK87tbv8Ayrpv+lLj/wBBuqLf2j6/yq273H081Hfs3PyrbF+irp/0K2j2tP0iYB+hJn2hFau7Nz8q2xfoq6f9Cto9rT9ImAfoSZ9oRWzm9/x/k/7LXxe5X/m8wvN7J76acv8A1W/xbVdrtZfpTwb9XpH2o11eye+mnL/1W/xbVdrtZfpTwb9XpH2o1Ef2i/d/lUn+ydfNdTsoPpoy79V/8W1W7O1fSk6LYmspBUnKEbHbqN4j+9aT7KD6aMu/Vf8AxbVbt7V76FMU/WlH2V+q1V+0LOn0U0HuR3X6qG/AH+VtgX9ZP+wv1ZJx7/kj6h/7JE+2sVW3wBflbYF/WT/sL9WSce/5I+of+yRPtrFeY574p/3f4issH92S/vfwhU9aefSJi/6dt/2pur8ckyfHsNsM7J8qvMS1Wm3NKflTJbobaaQPMqP7gPEkgDcmqDtPPpExf9O2/wC1N1OntYdQL43csK0vjSnGrS7GfvktpKiEyHg53TXMPMIAcI96t/IVcx2iOIVsEF7X2rnkLKrg9UKKjmmtexCyvVXtWMHsz0i3aR4NNyNaCUoud0dMGITv85LYBdWnw+cG6hjxLZxxAap3Kyala32SXaol2Zeax6OuGYkdMdBSpzuGlkucpK0EuL3KumxIAA3j2XukOI53qFkueZTb49xexBiKLZGkIC225L5c/CCk9CpCWtk7+BUT4gEZd2ty2/lfTRsLHOI11UU79duaP1pSCjw/Em0NPH61s3HM6Xy8/ovak1Nbh7qud+W5o01tmtddlr+UjcP1SnfaYtWykbjY1U12Wv5SNw/VOd9pi1bG442y2p11aUIQCpSlHYADxJPsrQ9qP1/oFt+z/wCpDxKpl46tAjobrZOXZ4JZxjKiu7WgpTs2yVK+/wAYHwHduHcD6i0VrzQXBF6z6qYdpFdsnVbrPc7mvm76QUobSpAW+GUn1Q86hlKE9OqgjfwFbz4h8uz/AI6eIGdieksZdysGIQZirS2FlLTjTI3flE7fOfcCG2/aC0Om6iIn2y5XSwXWJeLVLegXG3SG5MZ9G6XI77awpCh7FJUkH4iu1oTNJRtikdaUN6i97E8+PVcrViKOrMjB+jLuhtqByX9B9jstqxuzQcfsUFqFbrbGbiRIzQ2Qyy2kJQhI9gSAKRfxnN+DX8JrXvDXrTbtfNH7FqHFLbc19r0a7RkH/Jp7WyXm9vIE7LT/AEFoPnWwov4zm/Br+E18smjfFI5kntA5+K+hRPbIwPZoRktT8Y2DO6h8NGf49FZ72U3al3GMkDdRdiqTISB7z3RT+2qk+F/Wt/QXWiwagBxz5KC/Qrw0jr3tve2DvQeJRslxI9rY9tXnvMtSGlsPNpW24kpWlQ3CknoQR5giqwdUuyw1Pttxn3PSvLLBercuQ65Ft80rhSmmiolDYWQttZSNk8xKN9t9hXT9n66mZBJR1brNdx5ix8Ny0GM0dQ+WOpphdzf/AEKzm3z4d1gR7lb5TUmLLaQ+w80oKQ62oBSVpI6EEEEH31Xvx6aETMWzFesFggldjyJaU3Xu07iJP2CedXsQ8AOv+kBB+eK2/wADNx1twLH3NBNdMBvlqfsKFLx66uth+JIhg+tF9IaKm+ZsndAKgSg7AepUo73ZLRklol2G/W6PPt09lTEmNIQFtutqGxSoHxFcbj2Dtna6lLgbZtcMxyP3X0bsJ2vn7MYgzEo2ktI2Xs0u02uPEEAg8RwJVZGhXGRqRo1HYx24NpyfGWfVbgS3ih+Kj2MPbEhPsQoKSPLlqXmI8ePD7kcdCrxfLhjUkpHMzc4DhSD5gOMhaCPfuK0FrjwBZXYJki+6MrN9tKyXPkiQ8lE2KOp5W1qIS+keW5C/L1z1qLV9w7L8VmKgZLil5tMlB2U3NgOsn/mSAf2VwwrsVwX9FILtGlxcdD5X6L9ESdmexH+Ig9OpH7Mrs3bBDX3/APphBF+J2c9do6q0G5cZfDZbI6nzqhBlEJJDUONIfWr3AIbPX47VHTWbtA7tkUV3GNErFOtpl/ePleYhJmK5vVCY7CeYIWSdgpRJ3I2SDsainiuneoGczEwMQwy+Xh5ZA/BYTikD3qWQEJHvUoCp0cLXBWdO7lG1F1X9ElZBGPeW61tKDrFvX/pVr8HHh5beqjxBUdiLcOIYpjB7qIbDTq4A6eJ8s1osQ7KdiOwDDW1rzPMM2Rvc03O71WgZcS67eRNgdu8OunY0S0WhwsokpZuTiHr5f5L7u/LJdHeOlaz48iQElRPXkJ86gLorxVX7I+Pd7O4bMyVZs9n/AHOJhNpKlJt/zYi+UeaChLivYFO++tu9pFxVwrJYpPD3glzS5dbmgDJpDK+kOIdlCLuPBxzoVj81vofn9PQ7OnhLl4Hb0666jWpUe/3WOUWKC+jZyBDcHrPrSfmuujoB4pR49VkD6xhdDBhGFulnHtt2WjeRx+Od+V96/L2OYtVdoMYMu16xcXvI0uTp00A6blOgdRUTu0dwzVrPNHrTY9L8Tn3xqPeUXK6pt5CpDbbLau6KGwQtz74rm9QEjkB286llXG29aSkqTSTtnaAS03sVcqIRUROiJtfgqjtO+0c4itJoScQzOFbsmEABlIyFp6NcWQPBK3UkKXt7XEFXtJrAtfOLfWHipet2MXWJDj2yPID0SxWNlx3vpGxSHF9VOOrAJCRsANzsN+tXLX3DMRycpOS4taLtyfN9OgtSNvhzpNcWLCcOxda3MaxSz2lSxsowYDUcke8oSN66GPHaKJ/fspgH+OX08lpn4TVSM7l05LPDP6qEnZ9cGWS6eXX+W3Vq0Ltt4MdbFitD4+/xEuDZyS8PzHFJJQlHilKlFWxIA0Z2kGguTYRrFcdWodsffxbLy1IXMbQVNxJyUJQ406R8zm5AtJOwVzKA6pNW0V8ZcSLPjOQ5sZqQw8kocadQFoWk+IKT0I9xqnDj9QytNY8XuLW5cArEuDwvpBStytnfnxVIeiHFdrzo1Z38F0ryRpcS5yC6xAct6J6m5C9gVMJIKgpWw3SAQT15d99/K100e1t04m27MdarROYm5q2u6mZLc7xa31qJW2+rwQ+Bsotk7gKHsITdzZMBwbGpSpuO4bY7VIUCFPQrcywsj3qQkGvRu9ls+QQV2y+2qHcYbhBXHlsIebVt4bpWCD+6tj/meOObvYoAL+0d562+91SOAOfF3ckpNtOA6KofgK1f1ex3VGx6VYA8p7HcjyCJMv7TFvElbUdA5XXO82PcoKEpClHyA2IPj5vaFpU9xa5oppKlhLVtSSlJIBEJnp0q4Kw4rjOLMLjYzjtstDLquZbcCG3HSo+0hAANeguLGcUVrjtKUfElAJNQjtExlaatkOrba5nMZk25WUrsFc+kFK6TQ3vb5DNQV7Jn1dOM8aVuFi/x1FJGxAMVIB2/Yf3V53a2kKxrTZlO6nDcrisJAJPKGGgT8NyP31P1tllncNNIRv48qQN/3Vw4wy9t3rSF7eHMkHateMWtiX4hsdL8ra28lcOHXofQ9rda9ud9L+ap87N9C2+K2w94hSea13RI5kkbn0fw6/A1tDtZgXNRsBQ2CtSbHMJCQSQDITsenwP7qsyRFjNqC247aVDwIQAa5cjsOq5nWW1kDbdSQTtVp+PB+INru70FrX8d9ufBV24Ps0Ro9vU3vbw3XVXPZRHuda8sbd3QpzFjyBQI5tpbO+29dztY0qc1UwdLaSopx58kJBO34UfZVnTcaO0rmaYbQdtt0pANHI7DquZ1ltZA23UkE1j+OD8R9P7vda1+VtbeSy/Cf9D6Ht9bc76X81V12UaVN605aHElBVi52CgRv+FNeG9bq7V5aTo1iMcElxzJ0qSgAkkCI9uens3H76m23HYaVzNMtoO226UgGuXGWXtu9aQvbw5kg7fvqKXGO9xFtfsaWyvwFtbeSzZhmxQmj2td9ud9L+apf4BkLa4tMCU6hSE97OG6kkDcwX9h1qyHj4UkcJGoKSobriw0pHmo+msdB7TW/UxYyFBaI7SVDwIQARX7W2h1PI4hKk+xQ3FK7GBW1kdXsW2LZXvexvrbyXtHhvolK+m2r7V87cRbiv5/dPmnUahYwtTS0pF8t5JKSAB6U31qx3tOtA8mzzGrFq1h9rkXGRizb8S6xY7Zcd9BcUFh5KQN1BtYPMB1CV83gk1OD0KJ/qrP/DH/AGr71Zqu0T56mKpjZsll8r3vfoFXpsEbDTyU73XDuVrW6lUKaNa86jaCZG/kumuRMQJMxj0WWy+2h9iS2DzBLjavEg9QQQRudjsSDsHWDFuKXWXDXOKHVO0z5llbcbtzT643o/cRepDrUYAckYLOxdPitW+5+dVw/wDJvp78pm9/cLj3yiV94ZfyWx3xX9bn5Obf371kDjTTza2Xm0rbWkpUlQ3CgfEEHxFWpO08feiaKAB28nW3AG3z+SgZgDu7MMkxLdw3X4qhbRLVzUfR7Nxkukr7asgmQ3rY0yIYml9LvKeRLQ3Klc6EEbeaR4jcVYXx18Sl5wHQ+x6WQpchGc5rZmDeVIRyvwYamkiQVJSPUcdXztgdOnebbbCphWbAMGxyaq5Y/htitktQKVSIdtZYcIPiCpCQevxr2lxo7i+8cYbUr2lAJqrWY5BV1Mc7ofZ55nhfLQKxS4TLTQPhbL7XLTjbPUqNnAjw3J0H0maumQQUt5flqGp115k+vEa23YiA+XIlRKv6a1eQFQc7Q/QE6TazLzCwQCjHc6LtxZS2j1Y84EelNbDwBUpLo8vvigPm1b3X4cZaeADrSFgeHMkHaqtJjc1NWOq3ja2tRe3hx03clPVYVFUUopm5bOh/viqmOzj16XpZqwvTvI5S2MczhSI6VO7huNc09GF7nokOAlon2lrfwq1yJ+M5vwa/hNff0KH/AKqz/wAMf9q+EX8Zzfg1/Car4pXMxGfv2s2Sdc7356BT4fSPooe5c7aA0yt5ld6lKVrVeXGwHgK5pSiJX5UlKgQpO4PkRvRxtLraml78q0lJ2JB2PvHUVhF80awvIOf02Rk7HP8AOEHK7pESf7LMhI/urNgYT65I8BfzCxcXD2QvdyvNcNwO1LvWZ5Na7Fb2kkl+4SkR2+nkCsjc+4dahVrVx+33UCa/pTwd41dslvksFly/sQVrDAPQqjNEb7/+86EoT4gK6Eb+HBJwxO3H5YummLd6m779/errOuJ9vhIeWP7q23jOHYlhVvFpw/GbVY4Q2/B7dDbjt7jzKUAAn3mtjBNQ0p29kyO3XsG9QCSfiFTljqpxs7QYOWZ+JAt8FC/hX7PReM3tjVjiJktXzJi+ZzFnU96SyxIKubv5Tp39Ie5uu3VAPUlZ2InP4VzSq1ZXTV8neTG/DgOQClpaSKjZsRD7nxSlKVUVlKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREroxfxnN+DX8JrvV0Yv4zm/Br+E0Rd6lKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURK+aI7Tbzj6Qed3l5jv7PClKIv//Z" alt="Sanimax" style="max-width:100%; max-height:55px;">
                        </div>
                        <div style="flex:1; padding:8px; border-right:1px solid #000; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;">
                            <div style="font-weight:bold;">FORMATO</div>
                            <div>CONTROL DESPACHO PRODUCTO TERMINADO - INSPECCIÓN DE VEHÍCULOS</div>
                        </div>
                        <div style="flex:0 0 220px; display:flex; flex-direction:column;">
                            <div style="padding:4px 8px; border-bottom:1px solid #000; flex:1; display:flex; align-items:center;"><strong>Código:&nbsp;</strong> CORP-CAL-FOR-006</div>
                            <div style="padding:4px 8px; border-bottom:1px solid #000; flex:1; display:flex; align-items:center;"><strong>Versión:&nbsp;</strong> 1</div>
                            <div style="padding:4px 8px; flex:1; display:flex; align-items:center;"><strong>Fecha:&nbsp;</strong> 10/02/2021</div>
                        </div>
                    </div>

                    {{--
                        ======================================================
                        CHECK LIST - PÁGINA 1
                        (Formato Sanimax CORP-CAL-FOR-006)
                        ======================================================

                        Convención de nombres usada en todo este bloque:

                        - Campos con name="CHECKLIST[CHEK_...]" SÍ se guardan
                          en la tabla CC_CHECKLISTS (los procesa
                          CcCargueController@afterSave, bloque "CHECK LIST").
                        - Campos con name="CHECKLIST[LOTES][<LOTE_ID>][CKLO_...]"
                          SÍ se guardan en CC_CHECKLIST_LOTES, uno por lote.
                        - Campos con name="CHECKLIST[TEMPERATURAS][<LOTE_ID>][CKTE_...]"
                          SÍ se guardan en CC_CHECKLIST_TEMPERATURAS, uno por lote.
                        - Campos con name="CHEKUI_..." son SOLO VISUALES
                          (muestran datos que YA existen en el cargue: fecha,
                          placa, cliente, horas, totales). No los guarda el
                          backend, se recalculan con JS cada vez que se abre
                          el modal, a partir de los campos reales del
                          formulario grande (nunca por una llamada al
                          servidor, para que funcione sin internet).
                    --}}

                    {{--
                        Una sola fila, como en el formato impreso: Fecha,
                        Día y Placa van en casillas chicas, Nombre Conductor
                        en una más ancha, y Celular/Proceso chicas otra vez.
                    --}}
                    <div class="row">
                        <x-forms.input type="date" column="12 col-md-2" name="CHECKLIST[CHEK_FECHA]" id="CHECKLIST_CHEK_FECHA" label="Fecha" :value="old('CHECKLIST.CHEK_FECHA', optional($checklist ?? null)->CHEK_FECHA)" />
                        <x-forms.input type="text" column="12 col-md-1" name="CHECKLIST[CHEK_DIA]" id="CHECKLIST_CHEK_DIA" label="Día" :value="old('CHECKLIST.CHEK_DIA', optional($checklist ?? null)->CHEK_DIA)" />
                        <x-forms.input type="text" column="12 col-md-2" name="CHEKUI_PLACA" id="CHEKUI_PLACA" label="Placa" readonly />
                        <div class="input-text col-xs-12 col-md-3">
                            <div class="form-group">
                                <input type="text" class="form-control checklist-mayusculas" list="dl-checklist-conductores"
                                    name="CHECKLIST[CHEK_CONDUCTOR]" id="CHECKLIST_CHEK_CONDUCTOR"
                                    value="{{ old('CHECKLIST.CHEK_CONDUCTOR', optional($checklist ?? null)->CHEK_CONDUCTOR) }}"
                                    autocomplete="off">
                                <label for="CHECKLIST_CHEK_CONDUCTOR" class="control-label">Nombre Conductor</label>
                                <small id="aviso-conductor-existente" class="text-info" style="display:none;">
                                    <i class="fas fa-info-circle"></i> Este conductor ya se encuentra creado
                                </small>
                            </div>
                        </div>
                        <x-forms.input type="text" column="12 col-md-2" name="CHECKLIST[CHEK_CELULAR]" label="Celular" maxlength="30" :value="old('CHECKLIST.CHEK_CELULAR', optional($checklist ?? null)->CHEK_CELULAR)" />
                        <x-forms.input type="text" column="12 col-md-2" name="CHECKLIST[CHEK_PROCESO]" label="Proceso" maxlength="150" :value="old('CHECKLIST.CHEK_PROCESO', optional($checklist ?? null)->CHEK_PROCESO)" />
                    </div>

                    {{-- Cliente en su propia fila, a todo el ancho, igual que en el formato impreso. --}}
                    <div class="row">
                        <x-forms.input type="text" column="12 col-md-12" name="CHEKUI_CLIENTE" id="CHEKUI_CLIENTE" label="Cliente" readonly />
                    </div>

                    <div class="row">
                        <x-forms.input type="text" column="12 col-md-3" name="CHEKUI_TOTAL_BULTOS" id="CHEKUI_TOTAL_BULTOS" label="Total Bultos" readonly />
                        <x-forms.input type="text" column="12 col-md-3" name="CHEKUI_TOTAL_KG" id="CHEKUI_TOTAL_KG" label="Kg" readonly />
                        <x-forms.input type="number" column="12 col-md-3" name="CHECKLIST[CHEK_PESO_BASCULA_FINAL]" id="CHECKLIST_PESO_BASCULA_FINAL" label="Peso Final Báscula (Kg)" step="0.01" required :value="old('CHECKLIST.CHEK_PESO_BASCULA_FINAL', optional($checklist ?? null)->CHEK_PESO_BASCULA_FINAL)" />
                        <x-forms.input type="number" column="12 col-md-3" name="CHECKLIST[CHEK_PESO_BASCULA_INICIAL]" id="CHECKLIST_PESO_BASCULA_INICIAL" label="Peso Inicial Báscula (Kg)" step="0.01" required :value="old('CHECKLIST.CHEK_PESO_BASCULA_INICIAL', optional($checklist ?? null)->CHEK_PESO_BASCULA_INICIAL)" />
                    </div>

                    <div class="row">
                        <x-forms.input type="text" column="12 col-md-6" name="CHEKUI_PESO_NETO" id="CHEKUI_PESO_NETO" label="Peso Neto (Kg) = (Peso Final Báscula (Kg)) - (Peso Inicial Báscula (Kg))" readonly />
                        <x-forms.input type="text" column="12 col-md-3" name="CHEKUI_HORA_INICIO" id="CHEKUI_HORA_INICIO" label="Hora Inicio Cargue" readonly />
                        <x-forms.input type="text" column="12 col-md-3" name="CHEKUI_HORA_FIN" id="CHEKUI_HORA_FIN" label="Hora Finalización Cargue" readonly />
                        <x-forms.input type="text" column="12 col-md-3" name="CHEKUI_TIEMPO_TOTAL" id="CHEKUI_TIEMPO_TOTAL" label="Tiempo Total de Cargue" readonly />
                    </div>

                    <div class="col-xs-12" style="margin-top: 15px;">
                        <h5><strong>LOTES</strong></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered" style="font-size:13px;">
                                <thead>
                                    <tr>
                                        <th>Lote</th>
                                        <th>Bultos</th>
                                        <th>Kg</th>
                                        <th>Ubic.</th>
                                        <th>Saldo</th>
                                        <th>T Máx. Prom. °C</th>
                                        <th>Descosidos</th>
                                        <th>Rotos</th>
                                    </tr>
                                </thead>
                                <tbody id="checklist-lotes-body">
                                    <tr>
                                        <td colspan="8" class="text-muted">
                                            (Se completa automáticamente con los lotes del cargue al abrir este Check List)
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-xs-12" style="margin-top: 10px;">
                        <strong>INSPECCIÓN DEL VEHÍCULO:</strong>
                        Se encuentra el vehículo bajo todas las especificaciones de limpieza y desinfección contempladas en este formato
                        <select class="form-control" style="display:inline-block; width:120px; margin-left:10px;"
                            name="CHECKLIST[CHEK_INSPECCION_VEHICULO]">
                            <option value="">-</option>
                            @php
                                $valInspeccion = old('CHECKLIST.CHEK_INSPECCION_VEHICULO', optional($checklist ?? null)->CHEK_INSPECCION_VEHICULO);
                            @endphp
                            <option value="SI" {{ $valInspeccion == 'SI' ? 'selected' : '' }}>SI</option>
                            <option value="NO" {{ $valInspeccion == 'NO' ? 'selected' : '' }}>NO</option>
                        </select>
                    </div>

                    <div class="col-xs-12" style="margin-top: 10px; background:#f5f5f5; padding:10px; border:1px solid #ddd;">
                        <strong>La temperatura máxima para despacho de producto terminado será de acuerdo a los lineamientos establecidos para cada planta teniendo en cuenta su ubicación geográfica, estos lineamientos son los siguientes:</strong>
                        <ol style="margin-top:5px; margin-bottom:0;">
                            <li>Planta Sibaté máximo 35°C</li>
                            <li>Planta Amagá máximo 36°C</li>
                            <li>Planta Barranquilla máximo 38°C</li>
                        </ol>
                    </div>

                    <div class="col-xs-12" style="margin-top: 15px;">
                        <h5><strong>PERFIL TEMPERATURA (°C)</strong></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered" style="min-width:1500px; font-size:13px;">
                                <thead>
                                    <tr>
                                        <th>Lote</th>
                                        <th>Producto</th>
                                        <th>Tamaño del lote</th>
                                        <th>N° muestras parciales</th>
                                        <th>T° Ambiente</th>
                                        <th>T1</th><th>T2</th><th>T3</th><th>T4</th><th>T5</th>
                                        <th>T6</th><th>T7</th><th>T8</th><th>T9</th><th>T10</th>
                                        <th style="min-width:180px;">Responsable toma temperaturas</th>
                                    </tr>
                                </thead>
                                <tbody id="checklist-temperaturas-body">
                                    <tr>
                                        <td colspan="16" class="text-muted">
                                            (Se completa automáticamente con los lotes del cargue al abrir este Check List)
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <x-forms.input type="textarea" column="12 col-md-12" name="CHECKLIST[CHEK_COMENTARIOS]" label="Comentarios" maxlength="500" :value="old('CHECKLIST.CHEK_COMENTARIOS', optional($checklist ?? null)->CHEK_COMENTARIOS)" />

                    <div class="input-text col-xs-12 col-md-6">
                        <div class="form-group">
                            <input type="text" class="form-control" list="dl-checklist-auxiliares"
                                name="CHECKLIST[CHEK_RESP_CARGUE_NOMBRE]" id="CHECKLIST_CHEK_RESP_CARGUE_NOMBRE"
                                value="{{ old('CHECKLIST.CHEK_RESP_CARGUE_NOMBRE', optional($checklist ?? null)->CHEK_RESP_CARGUE_NOMBRE) }}"
                                autocomplete="off">
                            <label for="CHECKLIST_CHEK_RESP_CARGUE_NOMBRE" class="control-label">Responsable Cargue</label>
                        </div>
                    </div>

                    {{--
                        ======================================================
                        CHECK LIST - PÁGINA 2
                        (Especificaciones para el cargue)
                        ======================================================
                    --}}

                    <hr style="margin-top:25px; border-top: 2px solid #c0392b;">

                    {{--
                        ======================================================
                        ENCABEZADO OFICIAL DEL FORMATO (fijo, igual en las
                        dos páginas del formato impreso Sanimax). Son datos
                        fijos del formato en sí, no del cargue: no se leen de
                        ninguna variable ni se guardan en la base de datos.

                        NOTA: el logo de Sanimax queda pendiente (todavía no
                        se tiene el archivo); por ahora se muestra el nombre
                        en texto en su lugar. En cuanto se tenga el logo se
                        puede reemplazar aquí mismo, sin tocar nada más.
                        ======================================================
                    --}}
                    <div style="display:flex; align-items:stretch; border:1px solid #000; margin-bottom:15px; font-size:13px; clear:both; width:100%;">
                        <div style="flex:0 0 150px; padding:8px; border-right:1px solid #000; display:flex; align-items:center; justify-content:center; text-align:center;">
                            <img src="data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/2wBDAQMDAwQDBAgEBAgQCwkLEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBD/wAARCABnAUADASIAAhEBAxEB/8QAHgABAAICAwEBAQAAAAAAAAAAAAgJBgcBBAUDAgr/xABQEAABAwMCAwQFBQsHCgcAAAABAgMEAAUGBxEIEiEJEzFBFCJRYXEVMjdStBYjJDU4QnV2gZGyFzNic4KhxDREU1R0g5Ois9EYNkNjcpLB/8QAHAEBAAIDAQEBAAAAAAAAAAAAAAMEAgUGAQcI/8QAPxEAAQMCAwUECAIIBwEAAAAAAQACAwQRBSExEkFRYYEGE3HBFCIyNZGhsdEVciM0NoKywuHwBxYkRVLS8WL/2gAMAwEAAhEDEQA/ALU6UpREpSlESlK05r7xX6Q8ORt0bPbhNkXK5nmZtlrZS/KSzuQX1oUpIS2CNtyd1HokHY7SwwyVDxHE0kncFHJKyFu3IbBbjpWlNMeMrhy1ZkM27GNSYEe5vnlRbrqlUCQpXklKXgAs+5BVW6t6TQS07tmVpaeYskcscw2oyCOS5pSlRKRKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESvi3JS7IejhJBZ5dyfA8w3//ACvtXRi/jOb8Gv4TRF3qUrw8vy61YZaBdLmXHFvPNxIcVkBT8yU4dmmGk/nLUf2ABSlEJSoj1rS42Gq8JDRcr3KVr3UfWbENEcC+7fV69xLWn5qY8bd1x98gqEeOnop5e3TfYDoVHlHhX9qT2oeruW3c2bRfDYNgjPu9zEXKjm5XJ9R6J2bH3pKj9QJc+JrZUWEVVfcwj1RvOQ/r0VKqxGno7CU5ncNVaF0PTeo/Z9wKcOmpWQXDLcsxy8yr1dHC7KnfL8zvFq8B0LhSABsAkDlAAAAFRwwFfat5l3d6+WI1jiv7FKchh26NuPewllTqfHzSDUkcGe4r0tM2TXXT/Asnt7qghyfjV3djSmhv89TD6EoX/YcQfcakkpajDbupp2F3Br7fE2+/gom1EdaLSQutu2m5ea0ZqD2UGn9wjOvaaaj3qzydt0Rrw03OjqV5DmQG3Ej3+t8KwvEtS+K/gMukSwa22aZl+mKnRHbnx5BloiJJ2BjSFbKbPsYfCQdtkFPjU2r9pRf43NP051CvllkpPMmHLmLlxFn2EOFSk/8AMPdWFt6xXC2S5GnfEBiMVcaY2WX5Ho4cjvsq6EuNHdLjZ81J8PNIrRv7cyUjhTY7Ee7cbBxsW35PFi0/mAVaSihgftxXjdxGbT4j/wAW48GzjFtSMVt2a4XeGLpZ7qyHo0lo9FDzBB6pUDuFJIBBBBG4r3qiVj+FHg7zcZZgs9yZoXmkpv5Vhd6Xk4vMdISzOaUSSYiyUocPigFJJITuJaAgjcVeqYo2EPhdtMdmD5HmP66FbWnldI20gs4a/cciuaUpVZTpSvFyjNcPwiD8p5llVosUQ77P3Ka3GbOw3ICnCAf2VhEHij4cblLRBha5YO48s8qU/Lkccx9gJUAalZBLINpjSRyBUbpY2GznAHxW0aV1rfcbfdojVwtc6PMivJ5m32HUuNrHtCkkg/sNdmoiLZFSapSlKIlKUoiUpSiJSlYbqRrDphpBAj3LUvOLTjzMtRRH9Mf5Vvkbc3doG617bjfYHbcb+NZMY6RwawXJ4LFzmsG042CzKlYPpprbpPrEzKf0zzy05B6Fy+ktxHvvrIV80rbUAtIPXYkbHY1nFevjfE7ZeLHgUa9rxtNNwlKUrBZJSlKIlKUoiUpSiJSlKIlKUoiV0Yv4zm/Br+E13q6MX8Zzfg1/CaIu6elR50vy2JrVqrl2ss2YgYXp0/JxrGFLV95ckoRvc7mfInYhhtXk2l3bbvFVlfFlqTI0o4es1zKBIDNwatxh29e+ykypKgw0pPvSpzm/s1oTC4ruAdl3LkWdKm5UrCrhOccA2UVS1uFSifaEOePsFbWjpr05l3vcGDlfMn4WHgSqFRN+m7v/AIguPTT79FB7X7V7N+LjXNL1mjy5jEyaLRidoQejcdS+Vvp4Bx07OOKPt2J5UDazThU4PsF4c8djXCREjXfOJTI+Ur0tHMWlKHrMRt/5toeG42UvxUfBIhx2WOl8TI9V8h1JuMZLreHwERoPMN+SXK5k8496WW3B/vKtLrb9oa0wEYdT5MaBe2/l8M+Z1WrwWl74Gumzc45clxttXNKVya6NKxDU7Ty2ajY09aZSENzGgXIMoj1mHtunX6p8FDzHvArL6VBVU0VbC6nnbdrhYhYvaHtLXaFRf0Fyxce5XDRnNoqJFtuKZERMSUkLQh3ZSXo6gehQsc3q+G+/1q3zgNnm4taBh8l9+TGs+zNukvEqW5C/9FK1H5y20juyT1IQlR6qNRs1gYOMa7/KUDdtTkqFcU8v1yUhX7yk/vqXIrk+xlVNHFUYVMdruH7IPLO30PQgblRor3cw6tNui5rUfFLrtG4edH7pnwjtSropSIFoiuk8j013fk5tuvIkBS1beIQR03rblQb7WG23WRpHh9zjIWqBDyIplbDolbkZwNk/tCh8TX0LC4GVNZHFJoTn9uqkxCZ1PTPkZqAoHY3atWOLvWqBZLjkTt5ybIn1lU64uEtRWUJK3FhI6NtIQDshAHkANzUxb52Scb5BP3Oa0PuXhKAeW4WhAiOr9n3tfOge/wBfb2GoQaJauZBoZqZZtTcajsSZdpWsLjPkhuSw4godaUR1TuknZQ8CAdjttVs+h3HToPrWmLbEZAnF8jfASbPelpZUtz6rL382918ACFH6ors8cmxGjLXUQtGBuAOfMcLdFy+ER0VW1wqjeQnefpzWnez64ctXtDtSM9Y1JgzbdDiQYsSChmUpy3T1uuKWqQzsQhZSlpI3KQtPeEEAnrOWVKjQmFypj7bDLQ5luOLCUpHtJPQV9BtUZuOnh1zjiLw/FMfwOWwzLg3zmmelylNRURHGlBbriRv3nIpLeyQkq9Y7bbkjkJJ/xWsD6lwZe1zuFh5rpmQ/h9MWQAutoN5zWwMk4suGzE31xb3rZiTbzZ2W2xcUSFpPsIa5iK7OGcUHD5qDPatWI6v4xPnPkJai+nJaedJ8AhDnKpR9wBqLdq7JjAWrGGbvq3kbl3LfV+HDjNRUr28mlBSiAfasE+6oBa1aWXfRbVC/6YXycxPk2KQlAlNJ2Q+2tCXGnAkklJKFpJTudjuNztvW5o8HwzECY6eZxcOXztbzWrqsUrqIB80Q2TzV+NYteNV9LsduT9mv+pOLWy4RiA9EmXmMy80SkKHMhawpO4IPUeBBqPPZu6s5TqboRJt+X3GRcZmJ3VdoYmSFlbrsXuW3WkrUeqigOFG56lKU77kb1BbtEG2//FvmZLSCSzbCTyjr+BNVRosF9IrpKKV1tkE3HiPurdXiogpGVTG3DrZHr9lb1btQMDvFnl5FaM1sM61W8kS50a5Mux45ABIccSopR0IPUjoRWt3uMvhcYunyQ5rjivf83LzJmczW++386B3f/NVUmhOleuXENa5Wjemq0DHIU0Xy5pkvejwGpC0JabcfUAS4rlb2QgBRGyyAOprzdfOG7VDhwvUCz6hxYSmrq0t2BOt8gvRpHIQHEgqSlSVJ5k7pUkdFAjcVtY+zdGJjTyT+vuAte3P+9Frn47U90J44fV3k6K8i0Xi05BbY95sV0iXGBKR3jEqI+l5l1P1krSSlQ94NQp7Qjh2Z1dyjG8nturuFY3d7dbHISrVkt2RBEhgvFYeZUdzvzFSVbp2OyeoI2rSnZcasZDZtWJ2kbs952wX+3SJ7MRSiW481jlUXEDwTztlQVt4lKCeor1O1qQg6i4AVNoJ+RJnUpB/zhFVqPDpcPxdtOx+4kG26x3fJT1NdHWYaZ3Ny0IvvvxWx+z+4b4+k+fXjL7xrFg+QXeTaFwWLPjV5ROUhkuoUt55Q2OwKEAAJIHNuTvsKmjkeomAYfLagZbnOP2SS833zbNxubEZxaN9uZKXFAkbgjcdNxVavZOttDWrLlBpAUMW6EJAP+VtV2+1mQhWqmDFSEk/c8/1KQf8AOjWVbQOrsYNNM/Ua2HC+i8paxtJhoniZlfS/PirH7BqHgGWLkN4tnGP3lcNvvZCbfc2JBZR9ZYQo8o6Hqela+vPGDwyWC7qsdz1sxVEtCy2tLczvkIUPEKcbCkJ/aqqhdCMO1f1OvVy0k0fW4hzKIyflhKHhHZVDYVzbyHdtw0FKG6RvzEpGyugr1+IDhT1Y4bBa3s9atb9vvCltRZtrlKdZ71CQpTSgpCFIVyncbp2IB2PQ1O3s3SMn7iWfM6AWBUJx2odD30cOQ1O5XZY5k+OZfaGL/it+t94tkkbszIMlD7LnwWgkGteZnxU8O+n90csmWav41CuDCuR6KJffOsq+qtLQUUH3K2qnfRrOtcIL0zSXRvIrvGcz1xu3vW+C6EGQsnxSo/zKuUEKcSUnk5gTsOmc60cDuuWhOD/yhZW3YploacbRMVa5y3XIZcUEpLiVNo3SVEJ5kk9SN+nWsR2bpoZ+6qJ7bXsjIE/H4c/ksvx2aWHvIIr29o7grf8ABNTdPtT7Yq8ae5laMhhtkJcct8tD3dKPglYB3QengoA1k1UZcKuqd/0k12xPIbLOeZYm3KNbLowlWyJcN91La21jwVtzBSd/BSQRVw/ETg181L0PzPB8ZcdTd7ranWoHdyO4UqQnZbaefccoUpISdyBsTv03rU4phAw6pZFt+o7ed2ed/BbHDsS9OgdIG+s3dxX7zDiG0MwF5cXMNWsUtclvcKjPXRovjb2tpJX/AHVjdl4yuF6/zEwLfrfiweWrkSJEsxkk+zmdSlP99RX037J22rsjUzVbUqcxdX0BbkLH2Gksx1H80vPJUXSPMhCR7N/Goy8YHCxJ4YMrtNvi5Mq+WTIGHXoD77QbkNqaKQ426lJ5TtzoIUNgQT0BHW/S4VhdVL6PHO4v8LA24ZeaqVOI19NH3z4gG+OYV0cOZEuEVqdAlNSY76A408ysLQ4kjcKSodCD7RXi5HqFgOHyWoWW5xj9kkPt960zcbmxGW4jfbmSlxQJG/TcedV39lXqvk6c1yDRyZcX5FgctK7zBjOKKkw5DbzaHO73+alaXQSkdN0A7Ak7yT4/uH5GtWjEi9WW3IfyjDQ5dLdsgFb7AT+Exx7eZCeYD67aR51rZsMZSV4pJ3+qbet46f1V6GvdU0ZqYW58PDVbytGrOll/uLFnsWpWK3KfJJSxFiXmM886QCSEoSsqUdgT0HgDWV1/PZiGT3jB8otOZ4vJTEutlmNT4T4SPVdbUFJ39qT4EeYJHnVumoPGziNk4VYGu2PrYVeMkjehWi2LUFKbu2xS62seJSwpK1KPmlKfrpq3ifZ6SjfG2A7QebeB/v6FVaDGo6pj3SDZLc+i30NTdN1X77lU6gY0b16QYnyaLtH9K78eLfdc/Pz9Pm7b168T8Zzfg1/Cagd2a2gEuau5cUOoTC5l3vj0huxvSk8zqgtZ9KnEnrzOr5kJV9UOHwWKnjF/Gc34NfwmtViNNFRzmCJ21bU899vBbKjnfUxCV7bX0HJRI7Uu6LhcOttgNucouOVQWnE/WQhp9zb/AOyEn9lZTw1WaDrDwHWDDXHklN3xWZjzilH+acSXo+5+CkpP7qxntSbWudw3wpzbfN8m5RAfWrb5qFtvNfxOJFYh2UuprN0wLKdJpj6fSrFPF3hoJ9ZUWSAlwAexLrZJ/rR7a3DYy7BGyx6sffy8wtY6QNxUxv0cy39/NdPs2lztPNItYpdythTeMbuzvpkRz1Vd7FhkltXmPXSsVOPC8ts+eYnaMysD4et95htTI6gdyErSDyn2KB3BHkQRWEWvRO22HPNQ8itC2mbXqVAY+VYoGxbuDaHGVPoA6bOtOJ5h9ZvfrznaInCDxEq0Vv8AL0Q1RlKiWVFwdixpTx9W1zUuFDiHCfmsrUCd/BCjueiiRyuO4uwYk2R+TJBrwcAMvqF9E7K9kZMYwGpdRjanpi07I1dG7avYbyLA25ka2CsMpX5QtDiAttQUlQ3BB3BFfqpFzCUpXB2260RRyzDF5OoHEgi3x2SuHZ24bs90D1W0IHecpPtUSlIHvJ8jUjaxHFMjxu55flFixmNHUq0Psi7y2uvPPcTzFoq/OWhsNlXX1edKfIge7GyOxS79NxiNdGHLrbo7EqVECvvjTLxWGlkexRacA/8Aia02D4W2idPODtOle5xI0AvYDpx43XjqN9C8tmFnOsehFx8jdelWK6oaa4rq9gt209zSEZNqu7PdOcp5XGlg7odbV+atCgFJPtHmNxWVV1p1zt1sSyu5T48VMh5EZovupQHHVnZDaST1Uo9APEnoK3bHOY4OZqNF45rXNLXaFU3cQHAprXojMl3KDZn8uxVtSltXe1MFxbbXkZMdO62iB4qAUj+kPARw6KGx2UD+0V/RR0NQQ7Sjh30yjaYyNbLDYodlyaBcIzUx2I2GkXJp5zuyHUJ2SpxJUFBe3NsFA7jbbuMJ7SunkbT1LczkCOPMfb4LksSwFsTHT05yGdj5Fa57O/i4yyFmtu0F1BvUi6WS8hTFhky3S49AlJSVJj86uqmVpSQlJ35VBIHRWwn3q9rbproZjQynUnJGbZFdUW4rISXZEtwDfkZaTupZ9uw2G+5IHWqX+GKDcLhxFaaRrYFmR91NudHISCEIeStZ6eXIlW/urPuP3UG85zxOZTBuEpwwsXcRZLewVHkZbQhKnCB7VuKUonz9UeQrOvwSGsxINb6oLdp1vG3zXlHi0tNh5c7Mg2F/DyUhs87U/Ir9O+53QvSRx2VLWWIki7lUmQ6o9B3cOP4q89i4feKhBrE3qanUi9SdY485nMJrqJtzRNSlLwU82laOZKeiPvakbIG3KNhsNtqso7MnSTELFoo3qum3R38kyWXLbcnLSFOx4rLqmkMIP5gJQpattioqG+4SNoVcfzrTvFrnZZcSsIXBQrlO+yhCY3HxFT4TJSxV8lHSx2DQbu1JIIHwUOJsqJKNlTUPuXEWGgAIJ+Kl52Tf0R5t+tCfsTFRO7RD8rfMv6i2fYmqlj2Tf0R5t+tCfsTFRO7RD8rfMv6i2fYmqhoPf0/5f+qmr/c8PiPoVKbsl2Wk6d56+G0hxd+jIUrbqUiKkgfAFSv3muh2twH3Labq2G4udxG/+4ar0uyY+jXO/wBYGPsiK87tbv8Ayrpv+lLj/wBBuqLf2j6/yq273H081Hfs3PyrbF+irp/0K2j2tP0iYB+hJn2hFau7Nz8q2xfoq6f9Cto9rT9ImAfoSZ9oRWzm9/x/k/7LXxe5X/m8wvN7J76acv8A1W/xbVdrtZfpTwb9XpH2o11eye+mnL/1W/xbVdrtZfpTwb9XpH2o1Ef2i/d/lUn+ydfNdTsoPpoy79V/8W1W7O1fSk6LYmspBUnKEbHbqN4j+9aT7KD6aMu/Vf8AxbVbt7V76FMU/WlH2V+q1V+0LOn0U0HuR3X6qG/AH+VtgX9ZP+wv1ZJx7/kj6h/7JE+2sVW3wBflbYF/WT/sL9WSce/5I+of+yRPtrFeY574p/3f4issH92S/vfwhU9aefSJi/6dt/2pur8ckyfHsNsM7J8qvMS1Wm3NKflTJbobaaQPMqP7gPEkgDcmqDtPPpExf9O2/wC1N1OntYdQL43csK0vjSnGrS7GfvktpKiEyHg53TXMPMIAcI96t/IVcx2iOIVsEF7X2rnkLKrg9UKKjmmtexCyvVXtWMHsz0i3aR4NNyNaCUoud0dMGITv85LYBdWnw+cG6hjxLZxxAap3Kyala32SXaol2Zeax6OuGYkdMdBSpzuGlkucpK0EuL3KumxIAA3j2XukOI53qFkueZTb49xexBiKLZGkIC225L5c/CCk9CpCWtk7+BUT4gEZd2ty2/lfTRsLHOI11UU79duaP1pSCjw/Em0NPH61s3HM6Xy8/ovak1Nbh7qud+W5o01tmtddlr+UjcP1SnfaYtWykbjY1U12Wv5SNw/VOd9pi1bG442y2p11aUIQCpSlHYADxJPsrQ9qP1/oFt+z/wCpDxKpl46tAjobrZOXZ4JZxjKiu7WgpTs2yVK+/wAYHwHduHcD6i0VrzQXBF6z6qYdpFdsnVbrPc7mvm76QUobSpAW+GUn1Q86hlKE9OqgjfwFbz4h8uz/AI6eIGdieksZdysGIQZirS2FlLTjTI3flE7fOfcCG2/aC0Om6iIn2y5XSwXWJeLVLegXG3SG5MZ9G6XI77awpCh7FJUkH4iu1oTNJRtikdaUN6i97E8+PVcrViKOrMjB+jLuhtqByX9B9jstqxuzQcfsUFqFbrbGbiRIzQ2Qyy2kJQhI9gSAKRfxnN+DX8JrXvDXrTbtfNH7FqHFLbc19r0a7RkH/Jp7WyXm9vIE7LT/AEFoPnWwov4zm/Br+E18smjfFI5kntA5+K+hRPbIwPZoRktT8Y2DO6h8NGf49FZ72U3al3GMkDdRdiqTISB7z3RT+2qk+F/Wt/QXWiwagBxz5KC/Qrw0jr3tve2DvQeJRslxI9rY9tXnvMtSGlsPNpW24kpWlQ3CknoQR5giqwdUuyw1Pttxn3PSvLLBercuQ65Ft80rhSmmiolDYWQttZSNk8xKN9t9hXT9n66mZBJR1brNdx5ix8Ny0GM0dQ+WOpphdzf/AEKzm3z4d1gR7lb5TUmLLaQ+w80oKQ62oBSVpI6EEEEH31Xvx6aETMWzFesFggldjyJaU3Xu07iJP2CedXsQ8AOv+kBB+eK2/wADNx1twLH3NBNdMBvlqfsKFLx66uth+JIhg+tF9IaKm+ZsndAKgSg7AepUo73ZLRklol2G/W6PPt09lTEmNIQFtutqGxSoHxFcbj2Dtna6lLgbZtcMxyP3X0bsJ2vn7MYgzEo2ktI2Xs0u02uPEEAg8RwJVZGhXGRqRo1HYx24NpyfGWfVbgS3ih+Kj2MPbEhPsQoKSPLlqXmI8ePD7kcdCrxfLhjUkpHMzc4DhSD5gOMhaCPfuK0FrjwBZXYJki+6MrN9tKyXPkiQ8lE2KOp5W1qIS+keW5C/L1z1qLV9w7L8VmKgZLil5tMlB2U3NgOsn/mSAf2VwwrsVwX9FILtGlxcdD5X6L9ESdmexH+Ig9OpH7Mrs3bBDX3/APphBF+J2c9do6q0G5cZfDZbI6nzqhBlEJJDUONIfWr3AIbPX47VHTWbtA7tkUV3GNErFOtpl/ePleYhJmK5vVCY7CeYIWSdgpRJ3I2SDsainiuneoGczEwMQwy+Xh5ZA/BYTikD3qWQEJHvUoCp0cLXBWdO7lG1F1X9ElZBGPeW61tKDrFvX/pVr8HHh5beqjxBUdiLcOIYpjB7qIbDTq4A6eJ8s1osQ7KdiOwDDW1rzPMM2Rvc03O71WgZcS67eRNgdu8OunY0S0WhwsokpZuTiHr5f5L7u/LJdHeOlaz48iQElRPXkJ86gLorxVX7I+Pd7O4bMyVZs9n/AHOJhNpKlJt/zYi+UeaChLivYFO++tu9pFxVwrJYpPD3glzS5dbmgDJpDK+kOIdlCLuPBxzoVj81vofn9PQ7OnhLl4Hb0666jWpUe/3WOUWKC+jZyBDcHrPrSfmuujoB4pR49VkD6xhdDBhGFulnHtt2WjeRx+Od+V96/L2OYtVdoMYMu16xcXvI0uTp00A6blOgdRUTu0dwzVrPNHrTY9L8Tn3xqPeUXK6pt5CpDbbLau6KGwQtz74rm9QEjkB286llXG29aSkqTSTtnaAS03sVcqIRUROiJtfgqjtO+0c4itJoScQzOFbsmEABlIyFp6NcWQPBK3UkKXt7XEFXtJrAtfOLfWHipet2MXWJDj2yPID0SxWNlx3vpGxSHF9VOOrAJCRsANzsN+tXLX3DMRycpOS4taLtyfN9OgtSNvhzpNcWLCcOxda3MaxSz2lSxsowYDUcke8oSN66GPHaKJ/fspgH+OX08lpn4TVSM7l05LPDP6qEnZ9cGWS6eXX+W3Vq0Ltt4MdbFitD4+/xEuDZyS8PzHFJJQlHilKlFWxIA0Z2kGguTYRrFcdWodsffxbLy1IXMbQVNxJyUJQ406R8zm5AtJOwVzKA6pNW0V8ZcSLPjOQ5sZqQw8kocadQFoWk+IKT0I9xqnDj9QytNY8XuLW5cArEuDwvpBStytnfnxVIeiHFdrzo1Z38F0ryRpcS5yC6xAct6J6m5C9gVMJIKgpWw3SAQT15d99/K100e1t04m27MdarROYm5q2u6mZLc7xa31qJW2+rwQ+Bsotk7gKHsITdzZMBwbGpSpuO4bY7VIUCFPQrcywsj3qQkGvRu9ls+QQV2y+2qHcYbhBXHlsIebVt4bpWCD+6tj/meOObvYoAL+0d562+91SOAOfF3ckpNtOA6KofgK1f1ex3VGx6VYA8p7HcjyCJMv7TFvElbUdA5XXO82PcoKEpClHyA2IPj5vaFpU9xa5oppKlhLVtSSlJIBEJnp0q4Kw4rjOLMLjYzjtstDLquZbcCG3HSo+0hAANeguLGcUVrjtKUfElAJNQjtExlaatkOrba5nMZk25WUrsFc+kFK6TQ3vb5DNQV7Jn1dOM8aVuFi/x1FJGxAMVIB2/Yf3V53a2kKxrTZlO6nDcrisJAJPKGGgT8NyP31P1tllncNNIRv48qQN/3Vw4wy9t3rSF7eHMkHateMWtiX4hsdL8ra28lcOHXofQ9rda9ud9L+ap87N9C2+K2w94hSea13RI5kkbn0fw6/A1tDtZgXNRsBQ2CtSbHMJCQSQDITsenwP7qsyRFjNqC247aVDwIQAa5cjsOq5nWW1kDbdSQTtVp+PB+INru70FrX8d9ufBV24Ps0Ro9vU3vbw3XVXPZRHuda8sbd3QpzFjyBQI5tpbO+29dztY0qc1UwdLaSopx58kJBO34UfZVnTcaO0rmaYbQdtt0pANHI7DquZ1ltZA23UkE1j+OD8R9P7vda1+VtbeSy/Cf9D6Ht9bc76X81V12UaVN605aHElBVi52CgRv+FNeG9bq7V5aTo1iMcElxzJ0qSgAkkCI9uens3H76m23HYaVzNMtoO226UgGuXGWXtu9aQvbw5kg7fvqKXGO9xFtfsaWyvwFtbeSzZhmxQmj2td9ud9L+apf4BkLa4tMCU6hSE97OG6kkDcwX9h1qyHj4UkcJGoKSobriw0pHmo+msdB7TW/UxYyFBaI7SVDwIQARX7W2h1PI4hKk+xQ3FK7GBW1kdXsW2LZXvexvrbyXtHhvolK+m2r7V87cRbiv5/dPmnUahYwtTS0pF8t5JKSAB6U31qx3tOtA8mzzGrFq1h9rkXGRizb8S6xY7Zcd9BcUFh5KQN1BtYPMB1CV83gk1OD0KJ/qrP/DH/AGr71Zqu0T56mKpjZsll8r3vfoFXpsEbDTyU73XDuVrW6lUKaNa86jaCZG/kumuRMQJMxj0WWy+2h9iS2DzBLjavEg9QQQRudjsSDsHWDFuKXWXDXOKHVO0z5llbcbtzT643o/cRepDrUYAckYLOxdPitW+5+dVw/wDJvp78pm9/cLj3yiV94ZfyWx3xX9bn5Obf371kDjTTza2Xm0rbWkpUlQ3CgfEEHxFWpO08feiaKAB28nW3AG3z+SgZgDu7MMkxLdw3X4qhbRLVzUfR7Nxkukr7asgmQ3rY0yIYml9LvKeRLQ3Klc6EEbeaR4jcVYXx18Sl5wHQ+x6WQpchGc5rZmDeVIRyvwYamkiQVJSPUcdXztgdOnebbbCphWbAMGxyaq5Y/htitktQKVSIdtZYcIPiCpCQevxr2lxo7i+8cYbUr2lAJqrWY5BV1Mc7ofZ55nhfLQKxS4TLTQPhbL7XLTjbPUqNnAjw3J0H0maumQQUt5flqGp115k+vEa23YiA+XIlRKv6a1eQFQc7Q/QE6TazLzCwQCjHc6LtxZS2j1Y84EelNbDwBUpLo8vvigPm1b3X4cZaeADrSFgeHMkHaqtJjc1NWOq3ja2tRe3hx03clPVYVFUUopm5bOh/viqmOzj16XpZqwvTvI5S2MczhSI6VO7huNc09GF7nokOAlon2lrfwq1yJ+M5vwa/hNff0KH/AKqz/wAMf9q+EX8Zzfg1/Car4pXMxGfv2s2Sdc7356BT4fSPooe5c7aA0yt5ld6lKVrVeXGwHgK5pSiJX5UlKgQpO4PkRvRxtLraml78q0lJ2JB2PvHUVhF80awvIOf02Rk7HP8AOEHK7pESf7LMhI/urNgYT65I8BfzCxcXD2QvdyvNcNwO1LvWZ5Na7Fb2kkl+4SkR2+nkCsjc+4dahVrVx+33UCa/pTwd41dslvksFly/sQVrDAPQqjNEb7/+86EoT4gK6Eb+HBJwxO3H5YummLd6m779/errOuJ9vhIeWP7q23jOHYlhVvFpw/GbVY4Q2/B7dDbjt7jzKUAAn3mtjBNQ0p29kyO3XsG9QCSfiFTljqpxs7QYOWZ+JAt8FC/hX7PReM3tjVjiJktXzJi+ZzFnU96SyxIKubv5Tp39Ie5uu3VAPUlZ2InP4VzSq1ZXTV8neTG/DgOQClpaSKjZsRD7nxSlKVUVlKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREroxfxnN+DX8JrvV0Yv4zm/Br+E0Rd6lKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURKUpREpSlESlKURK+aI7Tbzj6Qed3l5jv7PClKIv//Z" alt="Sanimax" style="max-width:100%; max-height:55px;">
                        </div>
                        <div style="flex:1; padding:8px; border-right:1px solid #000; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;">
                            <div style="font-weight:bold;">FORMATO</div>
                            <div>CONTROL DESPACHO PRODUCTO TERMINADO - INSPECCIÓN DE VEHÍCULOS</div>
                        </div>
                        <div style="flex:0 0 220px; display:flex; flex-direction:column;">
                            <div style="padding:4px 8px; border-bottom:1px solid #000; flex:1; display:flex; align-items:center;"><strong>Código:&nbsp;</strong> CORP-CAL-FOR-006</div>
                            <div style="padding:4px 8px; border-bottom:1px solid #000; flex:1; display:flex; align-items:center;"><strong>Versión:&nbsp;</strong> 1</div>
                            <div style="padding:4px 8px; flex:1; display:flex; align-items:center;"><strong>Fecha:&nbsp;</strong> 10/02/2021</div>
                        </div>
                    </div>

                    <div class="col-xs-12" style="margin-bottom:10px;">
                        <h4><strong>Especificaciones para el cargue</strong> <small class="text-muted">(Página 2 del formato CORP-CAL-FOR-006)</small></h4>
                    </div>

                    @php
                        $especificaciones = [
                            '1' => [
                                'titulo' => '1. Estado general del vehículo',
                                'items' => [
                                    '11' => '1.1 Presenta buen estado de carrocería, llantas y repuesto',
                                    '12' => '1.2 Hay presencia de alguna fuga de combustible, agua o aceites',
                                    '13' => '1.3 Carga de acuerdo a la capacidad',
                                    '14' => '1.4 Piso en buen estado, sin poros o tablas rotas',
                                    '15' => '1.5 Paredes y barandas en buen estado',
                                    '16' => '1.6 Hermeticidad en techo o carpa y puertas',
                                ],
                            ],
                            '2' => [
                                'titulo' => '2. Controles Físicos y Sanitarios',
                                'items' => [
                                    '21' => '2.1 Libre de objetos extraños dentro de la carrocería',
                                    '22' => '2.2 Presencia de insectos vivos o muertos',
                                    '23' => '2.3 Hay olores fuertes, pestilentes o amoniacales',
                                    '24' => '2.4 Presenta humedad o grasa',
                                    '25' => '2.5 Presenta suciedad en el piso (uniones), carpa y paredes internas',
                                    '26' => '2.6 El vehículo se encuentra limpio externamente',
                                ],
                            ],
                            '3' => [
                                'titulo' => '3. Operaciones',
                                'items' => [
                                    '31' => '3.1 Desencarpe fácilmente',
                                    '32' => '3.2 Limpieza interna (Barrido del piso)',
                                    '33' => '3.3 Desinfección (en Observaciones especificar nombre del desinfectante utilizado)',
                                    '34' => '3.4 El desinfectante tuvo un tiempo de contacto mínimo de 5 minutos antes de iniciar el cargue',
                                ],
                            ],
                            '4' => [
                                'titulo' => '4. Calificación',
                                'items' => [
                                    '41' => '4.1 Se autoriza el cargue del vehículo',
                                ],
                            ],
                        ];
                    @endphp

                    @foreach ($especificaciones as $grupo)
                        <div class="col-xs-12" style="margin-top:10px;">
                            <table class="table table-bordered" style="font-size:13px;">
                                <thead>
                                    <tr>
                                        <th style="width:70%">{{ $grupo['titulo'] }}</th>
                                        <th style="width:15%">Sí</th>
                                        <th style="width:15%">No</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($grupo['items'] as $codigo => $texto)
                                        @php
                                            $fieldName = 'CHEK_ESP_' . $codigo;
                                            $valEsp = old('CHECKLIST.' . $fieldName, optional($checklist ?? null)->{$fieldName});
                                        @endphp
                                        <tr>
                                            <td>
                                                {{ $texto }}
                                            </td>
                                            <td class="text-center">
                                                <input type="radio" name="CHECKLIST[{{ $fieldName }}]" value="SI" {{ $valEsp == 'SI' ? 'checked' : '' }}>
                                            </td>
                                            <td class="text-center">
                                                <input type="radio" name="CHECKLIST[{{ $fieldName }}]" value="NO" {{ $valEsp == 'NO' ? 'checked' : '' }}>
                                            </td>
                                        </tr>
                                    @endforeach
                                    @if($grupo['titulo'] === '2. Controles Físicos y Sanitarios')
                                        @php
                                            $val27 = old('CHECKLIST.CHEK_ESP_27', optional($checklist ?? null)->CHEK_ESP_27);
                                        @endphp
                                        <tr>
                                            <td>2.7 Lleva carga compartida ¿Cuál?
                                                <input type="text" class="form-control" style="margin-top:5px;"
                                                    placeholder="¿Cuál?"
                                                    name="CHECKLIST[CHEK_ESP_27_CUAL]"
                                                    value="{{ old('CHECKLIST.CHEK_ESP_27_CUAL', optional($checklist ?? null)->CHEK_ESP_27_CUAL) }}">
                                            </td>
                                            <td class="text-center">
                                                <input type="radio" name="CHECKLIST[CHEK_ESP_27]" value="SI" {{ $val27 == 'SI' ? 'checked' : '' }}>
                                            </td>
                                            <td class="text-center">
                                                <input type="radio" name="CHECKLIST[CHEK_ESP_27]" value="NO" {{ $val27 == 'NO' ? 'checked' : '' }}>
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    @endforeach

                    <x-forms.input type="textarea" column="12 col-md-12" name="CHECKLIST[CHEK_OBSERVACIONES]" label="Observaciones" :value="old('CHECKLIST.CHEK_OBSERVACIONES', optional($checklist ?? null)->CHEK_OBSERVACIONES)" />

                    <datalist id="dl-checklist-conductores">
                        @foreach (($arrConductores ?? []) as $nombreConductorDatalist)
                            <option value="{{ $nombreConductorDatalist }}"></option>
                        @endforeach
                    </datalist>

                    <datalist id="dl-checklist-auxiliares">
                        {{-- Se repuebla también por JS (checklistPoblarDatalistAuxiliares) cada vez que cambia la Planta,
                             igual que el select de Auxiliares. Esto solo precarga la planta ya seleccionada al editar. --}}
                        @if(isset($plantaSeleccionada) && $plantaSeleccionada && isset($auxiliaresPorPlanta[$plantaSeleccionada]))
                            @foreach ($auxiliaresPorPlanta[$plantaSeleccionada] as $idAux => $nombreAux)
                                <option value="{{ $nombreAux }}"></option>
                            @endforeach
                        @endif
                    </datalist>

                </div>

                <div class="modal-footer">
                    <span id="checklist-guardar-msg" style="display:none; float:left; margin-top:8px; font-size:13px;"></span>
                    @if(isset($cargue))
                        <button type="button" id="btn-checklist-guardar" class="btn btn-success"
                            data-url="{{ route('gestion-operativa.control-cargues.cargues.checklist-guardar', $cargue->CARG_ID) }}">
                            <i class="fa fa-save"></i> Guardar
                        </button>
                        <a href="{{ route('gestion-operativa.control-cargues.cargues.checklist-pdf', $cargue->CARG_ID) }}" class="btn btn-primary" target="_blank">
                            <i class="fas fa-file-pdf"></i> Descargar PDF
                        </a>
                    @endif
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        Cerrar
                    </button>
                </div>

            </div>
        </div>
    </div>

    <x-forms.input
        type="date" column="12 col-md-4"
        name="CARG_FECHA" label="Fecha Cargue"
        required
    />

    <x-forms.input
        type="datetime" column="12 col-md-4"
        name="CARG_HORAINICIOCARGUE" label="Inicio Cargue"
        format="YYYY-MM-DD hh:mm A"
        required
    />

@if(isset($cargue))
    <x-forms.input
        type="datetime" column="12 col-md-4"
        name="CARG_HORAFINCARGUE"
        label="Fin Cargue"
        format="YYYY-MM-DD hh:mm A"
    />
@else
    {{-- Se renderiza SIEMPRE (para que exista en el DOM aunque el
         Service Worker sirva este HTML cacheado sin conexion), pero
         envuelto en <div class="hide">: el mismo patron real usado en
         Novedades/form-inputs.blade.php para "Hora Fin" (linea 68).
         El prop :hidden NO sirve aqui porque App\View\Components\Forms\Input
         no declara ningun parametro $hidden en su constructor.
         offline-sync.blade.php ya revela cualquier campo dentro de un
         .hide cuando detecta su valor guardado (aplicarValoresGuardados,
         usa campo.closest('.hide') - no hace falta tocar ese archivo). --}}
    <div class="hide">
        <x-forms.input
            type="datetime" column="12 col-md-4"
            name="CARG_HORAFINCARGUE"
            label="Fin Cargue"
            format="YYYY-MM-DD hh:mm A"
        />
    </div>
@endif

    <x-forms.input
        type="text" column="12 col-md-4"
        name="CARG_ESTADO" label="Estado"
        maxlength="50"
        value="ACTIVO"
        required
    />

        <x-forms.input
        type="textarea" column="12 col-md-12"
        name="CARG_OBSERVACIONES" label="Observaciones"
        maxlength="300"
    />

@if(isset($cargue))
    <div class="col-xs-12" style="margin-top: 10px; margin-bottom: 10px;">

        <button
            type="button"
            id="btn-abrir-checklist"
            class="btn btn-info"
            data-toggle="modal"
            data-target="#modalChecklist"
        >
            <i class="fa fa-clipboard-check"></i>
            Check List
        </button>

    </div>
@endif

    <!-- Botones -->
    @include('nucleo.ui.forms.buttons', [
        'url' => str_replace('.', '/', $route)
    ])

</div>

@push('scripts')
<script>
$(function () {

    /*
     * ==========================================================
     * PRODUCTOS Y LOTES
     * ==========================================================
     */

    const productosDisponibles = @json($arrProductos);

    let productoIndex = 0;


    /*
     * ==========================================================
     * AGREGAR PRODUCTO
     * ==========================================================
     */

    function agregarProducto() {

        const index = productoIndex++;

        let opcionesProductos = `
            <option value="">Seleccione un producto</option>
        `;

        Object.entries(productosDisponibles).forEach(function ([id, nombre]) {
            opcionesProductos += `
                <option value="${id}">
                    ${nombre}
                </option>
            `;
        });

        const productoHtml = `
            <div
                class="producto-card panel panel-default"
                data-producto-index="${index}"
                style="margin-top: 15px;"
            >

                <div class="panel-heading">
                    <strong>PRODUCTO ${index + 1}</strong>

                    <button
                        type="button"
                        class="btn btn-danger btn-xs pull-right btn-eliminar-producto"
                    >
                        <i class="fa fa-trash"></i>
                        Eliminar producto
                    </button>
                </div>

                <div class="panel-body">

                    <div class="row">

                        <div class="col-xs-12 col-md-6">

                            <label>Producto</label>

                            <select
                                name="PRODUCTOS[${index}][PROD_ID]"
                                class="form-control producto-select"
                                required
                            >
                                ${opcionesProductos}
                            </select>

                        </div>

                        <div class="col-xs-12 col-md-6">

                            <label>Cantidad de bultos</label>

                            <input
                                type="number"
                                name="PRODUCTOS[${index}][CPRO_CANTIDAD]"
                                class="form-control producto-cantidad-bultos"
                                min="1"
                                value="0"
                                readonly
                                required
                            >

                        </div>

                    </div>


                    <!-- ==================================================
                         LOTES
                         ================================================== -->

                    <div
                        class="lotes-producto"
                        data-producto-index="${index}"
                        style="margin-top: 20px;"
                    >

                        <h5>
                            <strong>LOTES</strong>
                        </h5>

                    </div>

                    <button
                        type="button"
                        class="btn btn-success btn-sm btn-agregar-lote"
                        data-producto-index="${index}"
                    >
                        <i class="fa fa-plus"></i>
                        Agregar lote
                    </button>

                </div>

            </div>
        `;

        $('#contenedor-productos').append(productoHtml);

        // Cada producto comienza con un lote
        agregarLote(index);

        calcularCantidadProducto(index);
    }
/*
 * ==========================================================
 * AGREGAR PRODUCTO EXISTENTE
 * ==========================================================
 */

function agregarProductoExistente(producto) {

    const index = productoIndex++;

    let opcionesProductos = `
        <option value="">Seleccione un producto</option>
    `;

    Object.entries(productosDisponibles).forEach(function ([id, nombre]) {

        const seleccionado =
            Number(id) === Number(producto.PROD_ID)
                ? 'selected'
                : '';

        opcionesProductos += `
            <option value="${id}" ${seleccionado}>
                ${nombre}
            </option>
        `;
    });

    const productoHtml = `
        <div
            class="producto-card panel panel-default"
            data-producto-index="${index}"
            style="margin-top: 15px;"
        >

            <div class="panel-heading">

                <strong>PRODUCTO ${index + 1}</strong>

                <button
                    type="button"
                    class="btn btn-danger btn-xs pull-right btn-eliminar-producto"
                >
                    <i class="fa fa-trash"></i>
                    Eliminar producto
                </button>

            </div>

            <div class="panel-body">

                <div class="row">

                    <div class="col-xs-12 col-md-6">

                        <label>Producto</label>

                        <select
                            name="PRODUCTOS[${index}][PROD_ID]"
                            class="form-control producto-select"
                            required
                        >
                            ${opcionesProductos}
                        </select>

                    </div>

                    <div class="col-xs-12 col-md-6">

                        <label>Cantidad de bultos</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${index}][CPRO_CANTIDAD]"
                            class="form-control producto-cantidad-bultos"
                            min="1"
                            value="${producto.CPRO_CANTIDAD ?? ''}"
                            readonly
                            required
                        >

                    </div>

                </div>

                <div
                    class="lotes-producto"
                    data-producto-index="${index}"
                    style="margin-top: 20px;"
                >

                    <h5>
                        <strong>LOTES</strong>
                    </h5>

                </div>

                <button
                    type="button"
                    class="btn btn-success btn-sm btn-agregar-lote"
                    data-producto-index="${index}"
                >
                    <i class="fa fa-plus"></i>
                    Agregar lote
                </button>

            </div>

        </div>
    `;

    $('#contenedor-productos').append(productoHtml);

    /*
     * Cargar lotes existentes
     */

    if (producto.lotes && producto.lotes.length > 0) {

        producto.lotes.forEach(function (lote) {

            agregarLoteExistente(index, lote);

        });

    } else {

        agregarLote(index);

    }

    // "Cantidad de bultos" del producto ya no se digita manualmente:
    // se recalcula a partir de los "Bultos reales" de sus lotes.
    calcularCantidadProducto(index);
}

   function agregarLote(productoIndex) {

    const contenedor = $(
        `.lotes-producto[data-producto-index="${productoIndex}"]`
    );

    const loteIndex = contenedor.find('.lote-item').length;

    const loteHtml = `
        <div
            class="lote-item panel panel-info"
            data-lote-index="${loteIndex}"
            style="margin-top: 10px;"
        >

            <div class="panel-heading">

                <strong>LOTE ${loteIndex + 1}</strong>

                <button
                    type="button"
                    class="btn btn-danger btn-xs pull-right btn-eliminar-lote"
                >
                    <i class="fa fa-trash"></i>
                    Eliminar
                </button>

            </div>

            <div class="panel-body">

                <div class="row">

                    <div class="col-xs-12 col-md-4">

                        <label>Número de lote</label>

                        <input
                            type="text"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_NUMERO]"
                            class="form-control lote-numero"
                            maxlength="100"
                            required
                        >

                    </div>

                    <div class="col-xs-12 col-md-4">

                        <label>Peso bulto</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_BULTOS_PACTADOS]"
                            class="form-control"
                            value="25"
                            readonly
                        >

                    </div>

                                       <div class="col-xs-12 col-md-4">

                        <label>Peso Real Final (KG)</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_PESO_REAL_KG]"
                            class="form-control lote-peso-real"
                            min="0.01"
                            step="0.01"
                            required
                        >

                    </div>

                </div>

                <div class="row" style="margin-top: 15px;">

                    <div class="col-xs-12 col-md-4">

                        <label>Bultos reales</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_BULTOS_REALES]"
                            class="form-control lote-bultos-reales"
                            value="0"
                            readonly
                        >

                        <input
                            type="hidden"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_CANTIDAD]"
                            class="lote-cantidad"
                            value=""
                        >

                    </div>

                                        <div class="col-xs-12 col-md-8">

                        <label>Descripción</label>

                        <input
                            type="text"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_DESCRIPCION]"
                            class="form-control"
                            maxlength="300"
                        >

                    </div>

                </div>

                <div class="row" style="margin-top: 15px;">

                    <div class="col-xs-12">

                        <button
                            type="button"
                            class="btn btn-warning btn-sm btn-toggle-averiados"
                        >
                            <i class="fa fa-exclamation-triangle"></i>
                            Productos averiados
                        </button>

                        <button
                            type="button"
                            class="btn btn-info btn-sm btn-toggle-subpartes hide"
                        >
                            <i class="fa fa-list-ol"></i>
                            Subpartes
                        </button>

                    </div>

                </div>

                <div class="row averiados-section hide" style="margin-top: 15px;">

                    <div class="col-xs-12 col-md-4">

                        <label>Descosidos</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_DESCOSIDOS]"
                            class="form-control"
                            min="0"
                            value="0"
                        >

                    </div>

                    <div class="col-xs-12 col-md-4">

                        <label>Rotos</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_ROTOS]"
                            class="form-control"
                            min="0"
                            value="0"
                        >

                    </div>

                </div>

                <div class="row subpartes-section hide" style="margin-top: 15px;">

                    ${(['A','B','C','D','E','F'].map(function (letra) {
                        return `
                            <div class="col-xs-6 col-md-2">

                                <label>Parte ${letra}</label>

                                <input
                                    type="number"
                                    name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_PARTE_${letra}]"
                                    class="form-control lote-parte"
                                    min="0"
                                    value=""
                                >

                            </div>
                        `;
                    }).join(''))}

                    <div class="col-xs-12 col-md-12" style="margin-top: 10px;">

                        <label>Total subpartes</label>

                        <input
                            type="number"
                            class="form-control lote-partes-total"
                            value="0"
                            readonly
                        >

                    </div>

                </div>

            </div>

        </div>
    `;

    contenedor.append(loteHtml);

    actualizarVisibilidadSubpartes(productoIndex, loteIndex);
}
/*
 * ==========================================================
 * AGREGAR LOTE EXISTENTE
 * ==========================================================
 */

function agregarLoteExistente(productoIndex, lote) {

    const contenedor = $(
        `.lotes-producto[data-producto-index="${productoIndex}"]`
    );

    const loteIndex = contenedor.find('.lote-item').length;

    // Compatibilidad con lotes antiguos
    const bultosReales =
        lote.LOTE_BULTOS_REALES ??
        lote.LOTE_CANTIDAD ??
        '';

    const bultosPactados =
        lote.LOTE_BULTOS_PACTADOS ??
        25;

        const pesoReal =
        lote.LOTE_PESO_REAL_KG ??
        (bultosReales ? Number(bultosPactados) * Number(bultosReales) : 0);

    const descosidos = lote.LOTE_DESCOSIDOS ?? 0;

    const rotos = lote.LOTE_ROTOS ?? 0;

    const averiadosClass =
        (Number(descosidos) > 0 || Number(rotos) > 0) ? '' : 'hide';

    const partesValores = {
        A: lote.LOTE_PARTE_A ?? '',
        B: lote.LOTE_PARTE_B ?? '',
        C: lote.LOTE_PARTE_C ?? '',
        D: lote.LOTE_PARTE_D ?? '',
        E: lote.LOTE_PARTE_E ?? '',
        F: lote.LOTE_PARTE_F ?? '',
    };

    const tieneAlgunaParte = Object.values(partesValores).some(function (valor) {
        return valor !== '' && Number(valor) > 0;
    });

    const subpartesClass = tieneAlgunaParte ? '' : 'hide';

    const totalPartesInicial = Object.values(partesValores).reduce(function (total, valor) {
        return total + (Number(valor) || 0);
    }, 0);

    const loteHtml = `
        <div
            class="lote-item panel panel-info"
            data-lote-index="${loteIndex}"
            data-lote-id="${lote.LOTE_ID}"
            style="margin-top: 10px;"
        >

            <div class="panel-heading">

                <strong>LOTE ${loteIndex + 1}</strong>

                <button
                    type="button"
                    class="btn btn-danger btn-xs pull-right btn-eliminar-lote"
                >
                    <i class="fa fa-trash"></i>
                    Eliminar
                </button>

            </div>

            <div class="panel-body">

                <input
                    type="hidden"
                    name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_ID]"
                    value="${lote.LOTE_ID}"
                >

                <div class="row">

                    <div class="col-xs-12 col-md-4">

                        <label>Número de lote</label>

                        <input
                            type="text"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_NUMERO]"
                            class="form-control lote-numero"
                            maxlength="100"
                            value="${lote.LOTE_NUMERO ?? ''}"
                            required
                        >

                    </div>

                    <div class="col-xs-12 col-md-4">

                        <label>Peso bulto</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_BULTOS_PACTADOS]"
                            class="form-control lote-bultos-pactados"
                            value="${bultosPactados}"
                            readonly
                        >

                    </div>

                                                <div class="col-xs-12 col-md-4">

                        <label>Peso Real Final (KG)</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_PESO_REAL_KG]"
                            class="form-control lote-peso-real"
                            min="0.01"
                            step="0.01"
                            value="${pesoReal}"
                            required
                        >

                    </div>

                </div>

                <div class="row" style="margin-top: 15px;">

                        <div class="col-xs-12 col-md-4">

                        <label>Bultos reales</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_BULTOS_REALES]"
                            class="form-control lote-bultos-reales"
                            value="${bultosReales}"
                            readonly
                        >

                        <input
                            type="hidden"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_CANTIDAD]"
                            class="lote-cantidad"
                            value="${bultosReales}"
                        >

                    </div>

                                        <div class="col-xs-12 col-md-8">

                        <label>Descripción</label>

                        <input
                            type="text"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_DESCRIPCION]"
                            class="form-control"
                            maxlength="300"
                            value="${lote.LOTE_DESCRIPCION ?? ''}"
                        >

                    </div>

                </div>

                <div class="row" style="margin-top: 15px;">

                    <div class="col-xs-12">

                        <button
                            type="button"
                            class="btn btn-warning btn-sm btn-toggle-averiados"
                        >
                            <i class="fa fa-exclamation-triangle"></i>
                            Productos averiados
                        </button>

                        <button
                            type="button"
                            class="btn btn-info btn-sm btn-toggle-subpartes hide"
                        >
                            <i class="fa fa-list-ol"></i>
                            Subpartes
                        </button>

                    </div>

                </div>

                <div class="row averiados-section ${averiadosClass}" style="margin-top: 15px;">

                    <div class="col-xs-12 col-md-4">

                        <label>Descosidos</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_DESCOSIDOS]"
                            class="form-control"
                            min="0"
                            value="${descosidos}"
                        >

                    </div>

                    <div class="col-xs-12 col-md-4">

                        <label>Rotos</label>

                        <input
                            type="number"
                            name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_ROTOS]"
                            class="form-control"
                            min="0"
                            value="${rotos}"
                        >

                    </div>

                </div>

                <div class="row subpartes-section ${subpartesClass}" style="margin-top: 15px;">

                    ${(['A','B','C','D','E','F'].map(function (letra) {
                        return `
                            <div class="col-xs-6 col-md-2">

                                <label>Parte ${letra}</label>

                                <input
                                    type="number"
                                    name="PRODUCTOS[${productoIndex}][LOTES][${loteIndex}][LOTE_PARTE_${letra}]"
                                    class="form-control lote-parte"
                                    min="0"
                                    value="${partesValores[letra]}"
                                >

                            </div>
                        `;
                    }).join(''))}

                    <div class="col-xs-12 col-md-12" style="margin-top: 10px;">

                        <label>Total subpartes</label>

                        <input
                            type="number"
                            class="form-control lote-partes-total"
                            value="${totalPartesInicial}"
                            readonly
                        >

                    </div>

                </div>

            </div>

        </div>
    `;

    contenedor.append(loteHtml);

    actualizarVisibilidadSubpartes(productoIndex, loteIndex);
}
/*
 * ==========================================================
 * CALCULAR PESO REAL DEL LOTE
 * ==========================================================
 */

function calcularBultosLote(lote) {

    const bultosPactados = Number(
        lote.find('.lote-bultos-pactados').val()
    ) || 25;

    const pesoReal = Number(
        lote.find('.lote-peso-real').val()
    ) || 0;

    const bultosReales = bultosPactados > 0
        ? Math.round(pesoReal / bultosPactados)
        : 0;

    lote.find('.lote-bultos-reales').val(bultosReales);

    // Mantener compatibilidad con LOTE_CANTIDAD
    lote.find('.lote-cantidad').val(bultosReales);

    // "Cantidad de bultos" del producto ya no se digita manualmente:
    // siempre refleja la suma de "Bultos reales" de todos sus lotes.
    const productoIndex = lote.closest('.lotes-producto').data('producto-index');
    calcularCantidadProducto(productoIndex);
}

function calcularCantidadProducto(productoIndex) {

    const totalBultos = $(
        `.lotes-producto[data-producto-index="${productoIndex}"] .lote-bultos-reales`
    ).toArray().reduce(function (total, input) {
        return total + (Number($(input).val()) || 0);
    }, 0);

    $(
        `.producto-card[data-producto-index="${productoIndex}"] .producto-cantidad-bultos`
    ).val(totalBultos);
}
/*
 * ==========================================================
 * SUBPARTES (Parte A - Parte F)
 * ==========================================================
 * Solo aplica para Harina de Pluma Hidrolizada y Harina de Sangre.
 * Es un dato manual e independiente de "Bultos reales": no tiene
 * ninguna validación cruzada contra ese valor.
 */

const PRODUCTOS_CON_SUBPARTES = ['HARINA DE PLUMA HIDROLIZADA', 'HARINA DE SANGRE'];

function productoTieneSubpartes(productoIndex) {

    const nombreProducto = $(
        `.producto-card[data-producto-index="${productoIndex}"] .producto-select option:selected`
    ).text().trim().toUpperCase();

    return PRODUCTOS_CON_SUBPARTES.indexOf(nombreProducto) !== -1;
}

function actualizarVisibilidadSubpartes(productoIndex, loteIndex) {

    const loteItem = $(
        `.lotes-producto[data-producto-index="${productoIndex}"] .lote-item[data-lote-index="${loteIndex}"]`
    );

    const boton = loteItem.find('.btn-toggle-subpartes');
    const seccion = loteItem.find('.subpartes-section');

    if (productoTieneSubpartes(productoIndex)) {
        boton.removeClass('hide');
    } else {
        boton.addClass('hide');
        seccion.addClass('hide');
    }
}

function actualizarVisibilidadSubpartesProducto(productoIndex) {

    $(
        `.lotes-producto[data-producto-index="${productoIndex}"] .lote-item`
    ).each(function () {

        const loteIndex = $(this).data('lote-index');
        actualizarVisibilidadSubpartes(productoIndex, loteIndex);
    });
}

function calcularTotalPartesLote(loteItem) {

    const total = loteItem.find('.lote-parte').toArray().reduce(function (total, input) {
        return total + (Number($(input).val()) || 0);
    }, 0);

    loteItem.find('.lote-partes-total').val(total);
}

$(document).on('input', '.lote-parte', function () {

    calcularTotalPartesLote($(this).closest('.lote-item'));
});

$(document).on('click', '.btn-toggle-subpartes', function () {

    $(this)
        .closest('.panel-body')
        .find('.subpartes-section')
        .toggleClass('hide');
});

$(document).on('change', '.producto-select', function () {

    const productoIndex = $(this)
        .closest('.producto-card')
        .data('producto-index');

    actualizarVisibilidadSubpartesProducto(productoIndex);
});
/*
 * ==========================================================
 * ACTUALIZAR PESO AL CAMBIAR BULTOS REALES
 * ==========================================================
 */

$(document).on('input', '.lote-peso-real', function () {

    const lote = $(this).closest('.lote-item');

    calcularBultosLote(lote);
});
/*
 * ==========================================================
 * NÚMERO DE LOTE SIEMPRE EN MAYÚSCULAS
 * ==========================================================
 * Convierte el texto a mayúsculas mientras se escribe (sin esperar a
 * guardar el cargue), sin importar si el usuario tiene activado el
 * Bloq Mayús o no. Conserva la posición del cursor para que se pueda
 * seguir escribiendo con normalidad.
 */

$(document).on('input', '.lote-numero', function () {

    const input = this;
    const inicioSeleccion = input.selectionStart;
    const finSeleccion = input.selectionEnd;

    input.value = input.value.toUpperCase();

    input.setSelectionRange(inicioSeleccion, finSeleccion);
});
/*
 * ==========================================================
 * MOSTRAR / OCULTAR PRODUCTOS AVERIADOS
 * ==========================================================
 */

$(document).on('click', '.btn-toggle-averiados', function () {

    $(this)
        .closest('.panel-body')
        .find('.averiados-section')
        .toggleClass('hide');
});

    /*
     * ==========================================================
     * BOTÓN AGREGAR PRODUCTO
     * ==========================================================
     */

    $('#btn-agregar-producto').on('click', function () {
        agregarProducto();
    });

/*
 * ==========================================================
 * CARGAR PRODUCTOS EXISTENTES EN EDICIÓN
 * ==========================================================
 */

const productosSeleccionados = @json($productosSeleccionados ?? []);

if (productosSeleccionados.length > 0) {

    productosSeleccionados.forEach(function (producto) {

        agregarProductoExistente(producto);

    });
}

/*
 * ==========================================================
 * CARGAR PRODUCTOS Y LOTES DESDE PENDIENTE OFFLINE
 * ==========================================================
 */

if (window.location.search.includes('sanimax_editar_pendiente')) {

    const params = new URLSearchParams(window.location.search);
    const operacionId = params.get('sanimax_editar_pendiente');

    const operaciones =
        JSON.parse(localStorage.getItem('sanimax_operaciones_pendientes') || '[]');

    const operacion = operaciones.find(function (op) {
        return op.id === operacionId;
    });

    if (operacion && operacion.datos) {

        const productosPorIndice = {};

        Object.keys(operacion.datos).forEach(function (clave) {

            let m = clave.match(/^PRODUCTOS\[(\d+)\]\[(PROD_ID|CPRO_CANTIDAD)\]$/);

            if (m) {
                const i = m[1];

                productosPorIndice[i] =
                    productosPorIndice[i] || { lotes: {} };

                productosPorIndice[i][m[2]] =
                    operacion.datos[clave];

                return;
            }

            m = clave.match(
                /^PRODUCTOS\[(\d+)\]\[LOTES\]\[(\d+)\]\[(\w+)\]$/
            );

            if (m) {

                const i = m[1];
                const j = m[2];

                productosPorIndice[i] =
                    productosPorIndice[i] || { lotes: {} };

                productosPorIndice[i].lotes[j] =
                    productosPorIndice[i].lotes[j] || {};

                productosPorIndice[i].lotes[j][m[3]] =
                    operacion.datos[clave];
            }
        });

        const productosPendientes =
            Object.keys(productosPorIndice)
                .sort(function (a, b) {
                    return Number(a) - Number(b);
                })
                .map(function (i) {

                    const producto =
                        productosPorIndice[i];

                    const lotes =
                        Object.keys(producto.lotes)
                            .sort(function (a, b) {
                                return Number(a) - Number(b);
                            })
                            .map(function (j) {
                                return producto.lotes[j];
                            });

                    return {
                        PROD_ID: producto.PROD_ID,
                        CPRO_CANTIDAD: producto.CPRO_CANTIDAD,
                        lotes: lotes
                    };
                });

        if (productosPendientes.length > 0) {

            $('#contenedor-productos').empty();

            productoIndex = 0;

            productosPendientes.forEach(function (producto) {

                agregarProductoExistente({
                    PROD_ID: producto.PROD_ID,
                    CPRO_CANTIDAD: producto.CPRO_CANTIDAD,
                    lotes: producto.lotes || []
                });

            });
        }
    }
}
    /*
     * ==========================================================
     * BOTÓN AGREGAR LOTE
     * ==========================================================
     */

    $(document).on('click', '.btn-agregar-lote', function () {

        const productoIndex = $(this).data('producto-index');

        agregarLote(productoIndex);
    });


    /*
     * ==========================================================
     * ELIMINAR PRODUCTO
     * ==========================================================
     */

    $(document).on('click', '.btn-eliminar-producto', function () {

        $(this)
            .closest('.producto-card')
            .remove();
    });


    /*
     * ==========================================================
     * ELIMINAR LOTE
     * ==========================================================
     */
$(document).on('click', '.btn-eliminar-lote', function () {

    const lote = $(this).closest('.lote-item');

    const contenedor = lote.closest('.lotes-producto');

    // No permitir eliminar el último lote
    if (contenedor.find('.lote-item').length <= 1) {

        alert('Cada producto debe tener al menos un lote.');

        return;
    }

    /*
     * Si el lote ya existe en BD, guardar su ID
     * para que el backend lo elimine al guardar.
     */

    const loteId = lote.data('lote-id');

    if (loteId) {

        const productoIndex = contenedor.data('producto-index');

        const loteEliminadoHtml = `
            <input
                type="hidden"
                name="PRODUCTOS[${productoIndex}][LOTES_ELIMINADOS][]"
                value="${loteId}"
            >
        `;

        contenedor.append(loteEliminadoHtml);
    }

    const productoIndexEliminado = contenedor.data('producto-index');

    lote.remove();

    calcularCantidadProducto(productoIndexEliminado);
});


    /*
     * ==========================================================
     * FILTRO DE AUXILIARES POR PLANTA
     * ==========================================================
     */

    const auxiliaresPorPlanta = @json($auxiliaresPorPlanta);

    const selectPlanta = $('select[name="PLNT_ID"]');
   const selectAuxiliares = $('#AUXILIARES');

    // Estilo de casillas (checkbox) en el dropdown de Auxiliares, igual
    // que en Personal Asignado de Asistencias Jornada Cargue. Solo CSS
    // inyectado y la API publica de Select2 (abrir/cerrar), sin tocar
    // destroy/reinit para no afectar la inicializacion global de los
    // demas select2 de la pagina.
    $('<style>')
        .text(
            '#select2-AUXILIARES-results .select2-results__option{' +
            'position:relative;padding-left:34px;}' +
            '#select2-AUXILIARES-results .select2-results__option::before{' +
            'content:"";position:absolute;left:10px;top:50%;' +
            'transform:translateY(-50%);width:16px;height:16px;' +
            'border:1px solid #999;border-radius:3px;background:#fff;}' +
            '#select2-AUXILIARES-results .select2-results__option[aria-selected="true"]::before{' +
            'background:#337ab7;border-color:#337ab7;}' +
            '#select2-AUXILIARES-results .select2-results__option[aria-selected="true"]::after{' +
            'content:"\\2713";position:absolute;left:12px;top:50%;' +
            'transform:translateY(-50%);color:#fff;font-size:12px;' +
            'line-height:1;font-weight:bold;}'
        )
        .appendTo('head');

    selectAuxiliares.on('select2:select', function () {
        selectAuxiliares.select2('open');
    });

    selectAuxiliares.prop('disabled', true);

   let auxiliaresSeleccionados = @json(
    old('AUXILIARES', $auxiliaresSeleccionados ?? [])
) || [];

let auxiliaresSeleccionadosNumeros =
    auxiliaresSeleccionados.map(Number);

/*
 * Recuperar auxiliares de una operación pendiente offline
 * cuando se está editando desde localStorage.
 */
if (window.location.search.includes('sanimax_editar_pendiente')) {

    const params = new URLSearchParams(window.location.search);
    const operacionId =
    params.get('sanimax_editar_pendiente');


    const operaciones =
        JSON.parse(
            localStorage.getItem('sanimax_operaciones_pendientes') || '[]'
        );

    const operacion = operaciones.find(function (op) {
    return op.id === operacionId;
});

    if (operacion && operacion.datos) {

        let auxiliaresPendientes =
            operacion.datos.AUXILIARES ??
            operacion.datos['AUXILIARES[]'] ??
            [];

        if (!Array.isArray(auxiliaresPendientes)) {
            auxiliaresPendientes = [auxiliaresPendientes];
        }

        auxiliaresSeleccionados = auxiliaresPendientes;

        auxiliaresSeleccionadosNumeros =
            auxiliaresSeleccionados.map(Number);
    }
}


    function cargarAuxiliares(plantaId) {

        selectAuxiliares.empty();
        selectAuxiliares.prop('disabled', true);

        if (!plantaId || !auxiliaresPorPlanta[plantaId]) {

            selectAuxiliares.trigger('change');

            return;
        }

        const auxiliares = auxiliaresPorPlanta[plantaId];

        Object.entries(auxiliares).forEach(function ([terceroId, nombre]) {

            const seleccionado =
                auxiliaresSeleccionadosNumeros.includes(
                    Number(terceroId)
                );

            const option = new Option(
                nombre,
                terceroId,
                false,
                seleccionado
            );

            selectAuxiliares.append(option);
        });

        selectAuxiliares.prop('disabled', false);
        selectAuxiliares.trigger('change');
    }


    selectPlanta.on('change', function () {

        const plantaId = $(this).val();

        selectAuxiliares.val([]);

        cargarAuxiliares(plantaId);
    });


    if (selectPlanta.val()) {

        cargarAuxiliares(selectPlanta.val());
    }


});

const tiposVehiculos = @json($tiposVehiculos);
const plantasPorVehiculo = @json($plantasPorVehiculo);

// Muestra/oculta el texto de solo lectura "Tipo de vehículo" vs. el
// selector de TRACTOMULA/SENCILLO, según si la placa actual en
// "Placa del vehículo" ya existe en Vehículos o no. Se usa tanto al
// cambiar la placa (ver actualizarDatosVehiculo) como al cargar la
// página (placa ya precargada al editar un cargue, o campo vacío al
// crear uno nuevo) — sin tocar Planta/Responsable, para no interferir
// con lo que ya esté seleccionado en esos campos.
function sincronizarVisibilidadTipoVehiculo() {

    const vehiculoId = $('[name="VEHI_ID"]').val();

    const esVehiculoConocido =
        !!vehiculoId &&
        Object.prototype.hasOwnProperty.call(tiposVehiculos, vehiculoId);

    const selectTipoNuevo = $('#VEHI_TIPO_NUEVO');
    const inputTipoDisplay = $('[name="VEHI_TIPO_DISPLAY"]');

    if (!esVehiculoConocido) {

        // Placa nueva (o el campo todavía está vacío): "Tipo de
        // vehículo" deja de mostrar el texto de solo lectura y en su
        // lugar aparece el selector de TRACTOMULA/SENCILLO.
        inputTipoDisplay.closest('.input-text').addClass('hide');
        inputTipoDisplay.val('');

        selectTipoNuevo.closest('.input-select').removeClass('hide');
        selectTipoNuevo.prop('required', !!vehiculoId);

        if (selectTipoNuevo.data('select2')) {
            selectTipoNuevo.select2('destroy');
        }

        selectTipoNuevo.select2({
            theme: 'bootstrap',
            width: '100%',
            placeholder: 'Seleccione una opción',
            allowClear: true
        });

        return;
    }

    // Placa existente: "Tipo de vehículo" vuelve a mostrar el texto de
    // solo lectura con el tipo ya guardado, y se oculta el selector.
    inputTipoDisplay.closest('.input-text').removeClass('hide');

    selectTipoNuevo.closest('.input-select').addClass('hide');
    selectTipoNuevo.prop('required', false);

    if (selectTipoNuevo.data('select2')) {
        selectTipoNuevo.val('').trigger('change');
    }
}

function actualizarDatosVehiculo() {

    const vehiculoId = $('[name="VEHI_ID"]').val();

    // Si el id seleccionado NO es uno de los vehiculos que ya existen
    // (tiposVehiculos viene indexado por VEHI_ID), es porque se acaba
    // de escribir/crear una placa NUEVA en el campo (ver el Select2 de
    // VEHI_ID más abajo). Para una placa nueva no hay Tipo ni Planta
    // que autocompletar todavía.
    const esVehiculoConocido =
        !!vehiculoId &&
        Object.prototype.hasOwnProperty.call(tiposVehiculos, vehiculoId);

    const inputEstadoPlaca = $('[name="VEHI_ESTADO_PLACA"]');

    sincronizarVisibilidadTipoVehiculo();

    if (!esVehiculoConocido) {

        inputEstadoPlaca
            .val(vehiculoId ? 'VEHÍCULO NUEVO' : '')
            .trigger('input')
            .trigger('change');

        // Placa nueva: se deja la planta en blanco para que el
        // usuario la elija (no hay nada que autocompletar).
        const selectPlantaNueva = $('[name="PLNT_ID"]');
        selectPlantaNueva.val('');
        selectPlantaNueva.trigger('change');

        return;
    }

    const tipo = tiposVehiculos[vehiculoId] ?? '';
    const plantaId = plantasPorVehiculo[vehiculoId] ?? '';

    // Mostrar tipo de vehículo
    $('[name="VEHI_TIPO_DISPLAY"]')
        .val(tipo)
        .trigger('input')
        .trigger('change');

    inputEstadoPlaca
        .val('VEHÍCULO YA EXISTE EN LA BD')
        .trigger('input')
        .trigger('change');

    // Asignar planta automáticamente
    const selectPlanta = $('[name="PLNT_ID"]');

    selectPlanta.val(plantaId);

    // Disparar la misma lógica que cuando el usuario selecciona la planta
    selectPlanta.trigger('change');
}

$(document).on('change', '[name="VEHI_ID"]', function () {
    actualizarDatosVehiculo();
});

// Corrige la visibilidad inicial al cargar la página (placa ya
// precargada al editar, o campo vacío al crear): antes de este ajuste,
// esta sincronización solo ocurría al cambiar la placa, así que al
// abrir "Actualizar Cargue" el selector de Tipo (placa nueva) se
// quedaba visible aunque la placa ya existiera en la base de datos.
$(document).ready(function () {
    sincronizarVisibilidadTipoVehiculo();
});

/* ===========================================================================
 * CREAR PLACA NUEVA DESDE "Placa del vehículo"
 * ===========================================================================
 *
 * No toca el <select> de VEHI_ID en el HTML (sigue siendo exactamente
 * el mismo, con la misma lista de placas que ya existen, generada por
 * el servidor): solo se le agregan, por JavaScript, las opciones de
 * Select2 que permiten escribir una placa que no está en la lista y
 * crearla, SIN afectar en nada el resto de selects de la página (el
 * de Auxiliares, Responsable, etc. no se tocan).
 *
 * Reglas pedidas:
 * - Lo que se escriba queda SIEMPRE en mayúscula.
 * - Si la placa ya existe, NO se crea de nuevo: se avisa y se deja
 *   elegirla de la lista normal.
 * - Si es una placa nueva, el resto sigue igual: al elegir el Tipo
 *   (campo que aparece solo en ese caso) y la Planta, Responsable y
 *   Auxiliares se completan exactamente con la misma lógica de
 *   siempre (ver actualizarDatosVehiculo() arriba).
 * =========================================================================== */
$(document).ready(function () {

    const $selectPlaca = $('[name="VEHI_ID"]');

    if (!$selectPlaca.length) {
        return;
    }

    // Placas que YA existen (en mayúscula) -> VEHI_ID, leídas de las
    // opciones que el servidor ya dejó en el select (las mismas de
    // arrVehiculos). Permite detectar duplicados sin depender de
    // internet.
    const placasExistentes = {};

    $selectPlaca.find('option').each(function () {

        const opt = $(this);
        const id = opt.val();

        if (id === '') {
            return;
        }

        placasExistentes[opt.text().trim().toUpperCase()] = id;
    });

    const $avisoPlaca = $('<div>')
        .attr('id', 'aviso-placa-duplicada')
        .css({
            color: '#a94442',
            fontSize: '12px',
            marginTop: '4px'
        })
        .hide();

    $selectPlaca.closest('.input-select').append($avisoPlaca);

    if ($selectPlaca.data('select2')) {
        $selectPlaca.select2('destroy');
    }

    $selectPlaca.select2({
        theme: 'bootstrap',
        width: '100%',
        placeholder: 'Seleccione o escriba una placa nueva',
        allowClear: true,
        tags: true,
        selectOnClose: true,
        language: {
            noResults: function () {
                return 'Escriba la placa para buscarla o crearla';
            }
        },
        matcher: function (params, data) {

            if (!params.term) {
                return data;
            }

            if (!data.text) {
                return null;
            }

            const term = params.term.trim().toUpperCase();
            const texto = data.text.trim().toUpperCase();

            return texto.indexOf(term) > -1 ? data : null;
        },
        createTag: function (params) {

            const term = params.term.trim().toUpperCase();

            if (!term) {
                return null;
            }

            if (Object.prototype.hasOwnProperty.call(placasExistentes, term)) {

                // Ya existe: NO se crea una placa repetida. Se avisa y
                // sigue apareciendo en la lista (por el matcher de
                // arriba) para que la elijan de ahí.
                $avisoPlaca
                    .text('La placa ' + term + ' ya está registrada. Selecciónala de la lista.')
                    .show();

                return null;
            }

            $avisoPlaca.hide();

            return {
                id: term,
                text: term,
                newTag: true
            };
        }
    });

    $selectPlaca.on('select2:select select2:unselect select2:clear', function () {
        $avisoPlaca.hide();
    });

});

$(document).ready(function () {
    const vehiculoId = $('[name="VEHI_ID"]').val();

    if (!vehiculoId) {
        return;
    }

    const tipo = tiposVehiculos[vehiculoId] ?? '';
    const plantaId = plantasPorVehiculo[vehiculoId] ?? '';

    $('[name="VEHI_TIPO_DISPLAY"]')
        .val(tipo)
        .trigger('input')
        .trigger('change');

    $('[name="VEHI_ESTADO_PLACA"]')
        .val('VEHÍCULO YA EXISTE EN LA BD')
        .trigger('input')
        .trigger('change');

    $('[name="PLNT_ID"]').val(plantaId);

    // Cargar únicamente los auxiliares.
    // NO disparar change de Planta aquí,
    // porque eso borra el Responsable seleccionado en edición.
    if (plantaId && typeof cargarAuxiliares === 'function') {
        cargarAuxiliares(plantaId);
    }
});


/* ===========================================================================
 * CHECK LIST (Control Despacho Producto Terminado / Inspección de Vehículos)
 * ===========================================================================
 *
 * Todo este bloque trabaja SOLO con lo que ya hay en el DOM del formulario
 * grande (nunca con una llamada al servidor), para que funcione igual con
 * o sin internet: los datos de LOTES y de PRODUCTOS que se leen aquí son
 * los mismos inputs que ya rellena agregarProductoExistente/agregarLote
 * (ver más arriba en este archivo), y lo que el supervisor escriba dentro
 * del modal son inputs normales dentro del MISMO <form> grande, así que
 * offline-sync.blade.php los captura solos con su FormData(formulario)
 * de siempre, sin tocar ese archivo.
 * =========================================================================== */

// Copia propia (fuera del $(function(){...}) de arriba, que tiene su
// propio alcance) de los auxiliares por planta, para poder repoblar el
// datalist de "Responsable" cuando cambia la Planta.
const checklistAuxiliaresPorPlanta = @json($auxiliaresPorPlanta ?? []);

// Catalogo de nombres de conductores ya guardados (CC_CHECKLIST_CONDUCTORES),
// para avisar cuando el nombre que se esta escribiendo ya existe.
const checklistConductoresExistentes = @json($arrConductores ?? []);

// Datos YA guardados del checklist (si se está editando un cargue que ya
// tenía un checklist), para prellenar las tablas por lote la primera vez
// que se abre el modal. Vienen indexados por LOTE_ID.
const checklistLotesExistentes = @json(
    isset($checklist) && $checklist && $checklist->lotes
        ? $checklist->lotes->keyBy('LOTE_ID')
        : []
);
const checklistTemperaturasExistentes = @json(
    isset($checklist) && $checklist && $checklist->temperaturas
        ? $checklist->temperaturas->keyBy('LOTE_ID')
        : []
);

// Nombres en español, igual que los usa cualquier colombiano para
// referirse al día de la semana de una fecha.
const CHECKLIST_DIAS_SEMANA = [
    'Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'
];

function checklistDiaSemana(fechaStr) {
    if (!fechaStr) return '';
    const partes = String(fechaStr).split('-');
    if (partes.length !== 3) return '';
    const fecha = new Date(
        Number(partes[0]), Number(partes[1]) - 1, Number(partes[2])
    );
    if (isNaN(fecha.getTime())) return '';
    return CHECKLIST_DIAS_SEMANA[fecha.getDay()];
}

// "2026-10-07 10:00 AM" y "2026-10-07 10:15 AM" -> "0h 15min". Admite el
// formato de 12 horas con AM/PM que usa el datetimepicker de Inicio/Fin
// Cargue, y también el formato de 24 horas por compatibilidad.
function checklistTiempoTotal(inicioStr, finStr) {
    if (!inicioStr || !finStr) return '';
    const inicio = checklistParsearFechaHora(inicioStr);
    const fin = checklistParsearFechaHora(finStr);
    if (!inicio || !fin) return '';
    let minutosTotales = Math.round((fin - inicio) / 60000);
    if (minutosTotales < 0) return '';
    const horas = Math.floor(minutosTotales / 60);
    const minutos = minutosTotales % 60;
    return horas + 'h ' + minutos + 'min';
}

// Interpreta "YYYY-MM-DD hh:mm[:ss] AM/PM" (formato actual de Inicio/Fin
// Cargue) o "YYYY-MM-DD HH:mm[:ss]" (24 horas). new Date() nativo no
// entiende "AM"/"PM" pegado a un string tipo ISO, por eso se arma la
// fecha a mano.
function checklistParsearFechaHora(valor) {
    if (!valor) return null;

    const texto = String(valor).trim();

    const match = texto.match(
        /^(\d{4})-(\d{2})-(\d{2})[ T](\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AaPp][Mm])?$/
    );

    if (!match) {
        const fallback = new Date(texto.replace(' ', 'T'));
        return isNaN(fallback.getTime()) ? null : fallback;
    }

    const anio = parseInt(match[1], 10);
    const mes = parseInt(match[2], 10);
    const dia = parseInt(match[3], 10);
    let hora = parseInt(match[4], 10);
    const minuto = parseInt(match[5], 10);
    const segundo = match[6] ? parseInt(match[6], 10) : 0;
    const meridiano = match[7] ? match[7].toUpperCase() : null;

    if (meridiano === 'AM' && hora === 12) {
        hora = 0;
    } else if (meridiano === 'PM' && hora !== 12) {
        hora += 12;
    }

    const fecha = new Date(anio, mes - 1, dia, hora, minuto, segundo);

    return isNaN(fecha.getTime()) ? null : fecha;
}

// Repuebla el <datalist> de "Responsable" (toma de temperatura / cargue)
// con los auxiliares Y el responsable ya asignados a la planta elegida.
// Se llama al cambiar de Planta (igual que cargarAuxiliares) y una vez al
// construir las tablas, para que ya esté listo si el usuario abre el
// Check List sin tocar la Planta.
function checklistPoblarDatalistAuxiliares(plantaId) {
    const datalist = document.getElementById('dl-checklist-auxiliares');
    if (!datalist) return;

    datalist.innerHTML = '';

    const auxiliares = checklistAuxiliaresPorPlanta[plantaId] || {};
    Object.values(auxiliares).forEach(function (nombre) {
        const opcion = document.createElement('option');
        opcion.value = nombre;
        datalist.appendChild(opcion);
    });

    // El Responsable (TERC_ID) del cargue puede no estar entre los
    // "auxiliares" de la planta (es otro listado) — se agrega también su
    // nombre visible, tomándolo del texto ya seleccionado en el select2
    // de Responsable, para que también aparezca como sugerencia.
    const nombreResponsable = $('#TERC_ID option:selected').text().trim();
    if (nombreResponsable) {
        const opcion = document.createElement('option');
        opcion.value = nombreResponsable;
        datalist.appendChild(opcion);
    }
}

// Antes de reconstruir las tablas (por ejemplo porque se agregó un lote
// nuevo mientras el modal ya se había abierto antes), guarda lo que el
// supervisor ya haya escrito en esta misma visita a la página, para no
// perderlo. Se indexa por LOTE_ID + nombre de campo.
function checklistCapturarValoresActuales() {
    const valores = {};

    $('#checklist-lotes-body [data-checklist-lote-id], #checklist-temperaturas-body [data-checklist-lote-id]')
        .each(function () {
            const loteId = $(this).attr('data-checklist-lote-id');
            const campo = $(this).attr('data-checklist-campo');
            if (!loteId || !campo) return;
            valores[loteId + '|' + campo] = $(this).val();
        });

    return valores;
}

// Devuelve el valor a mostrar para un campo de un lote, en este orden de
// prioridad: 1) lo que el supervisor ya había escrito en esta visita,
// 2) lo que ya estaba guardado en un checklist previo, 3) vacío.
function checklistValorPrevio(valoresPreservados, loteId, campo, fuenteExistente, campoExistente) {
    const clave = loteId + '|' + campo;
    if (Object.prototype.hasOwnProperty.call(valoresPreservados, clave)) {
        return valoresPreservados[clave] ?? '';
    }
    if (fuenteExistente && fuenteExistente[loteId] && fuenteExistente[loteId][campoExistente] != null) {
        return fuenteExistente[loteId][campoExistente];
    }
    return '';
}

function checklistEscaparHtml(texto) {
    return $('<div>').text(texto == null ? '' : texto).html();
}

// "Ubic." del lote (LOTES): antes era texto libre, ahora es una lista
// desplegable con las dos únicas opciones válidas (Carpas / Bodega). Si
// el checklist ya tenía guardado un valor viejo que no coincide con
// ninguna de las dos (texto libre de antes de este cambio), no queda
// ninguna opción seleccionada (queda en "-").
function checklistSelectUbicacion(loteId, valorActual) {
    const normalizado = String(valorActual || '').trim().toUpperCase();
    const opciones = [
        ['', '-'],
        ['CARPAS', 'Carpas'],
        ['BODEGA', 'Bodega'],
    ];

    const optionsHtml = opciones.map(function (opcion) {
        const seleccionado = opcion[0] === normalizado ? ' selected' : '';
        return '<option value="' + opcion[0] + '"' + seleccionado + '>' + opcion[1] + '</option>';
    }).join('');

    return '<select class="form-control input-sm" ' +
        'name="CHECKLIST[LOTES][' + loteId + '][CKLO_UBICACION]" ' +
        'data-checklist-lote-id="' + loteId + '" data-checklist-campo="CKLO_UBICACION">' +
        optionsHtml +
        '</select>';
}

// Construye (o reconstruye) las dos tablas del Check List —LOTES y
// PERFIL TEMPERATURA— a partir de los lotes que YA están en el DOM
// (solo los que tienen data-lote-id, es decir, lotes que ya existen en
// la base de datos — un lote recién agregado en esta misma visita, que
// todavía no tiene LOTE_ID porque no se ha guardado el cargue, se omite:
// hay que guardar el cargue primero y luego volver a abrir el Check
// List). También recalcula los campos de solo lectura de la parte de
// arriba (fecha, día, placa, cliente, totales, horas, tiempo total).
function checklistConstruirTablas() {

    const valoresPreservados = checklistCapturarValoresActuales();

    /* ----- Campos de solo lectura (arriba del todo) ----- */

    const fechaCargue = $('[name="CARG_FECHA"]').val();

    // Fecha y Día del Check List ya NO son de solo lectura: se sugieren
    // con la fecha del cargue SOLO la primera vez (si el campo todavía
    // está vacío). Una vez que el supervisor los edita, o si ya venían
    // guardados al editar un Check List existente, no se vuelven a
    // pisar cada vez que se reabre este modal.
    if (!$('#CHECKLIST_CHEK_FECHA').val()) {
        $('#CHECKLIST_CHEK_FECHA').val(fechaCargue || '');
    }
    if (!$('#CHECKLIST_CHEK_DIA').val()) {
        $('#CHECKLIST_CHEK_DIA').val(checklistDiaSemana(fechaCargue));
    }
    $('#CHEKUI_PLACA').val($('#VEHI_ID option:selected').text().trim());
    $('#CHEKUI_CLIENTE').val($('#CLIENTE_ID option:selected').text().trim());

    const horaInicio = $('[name="CARG_HORAINICIOCARGUE"]').val();
    const horaFin = $('[name="CARG_HORAFINCARGUE"]').val();
    $('#CHEKUI_HORA_INICIO').val(horaInicio || '');
    $('#CHEKUI_HORA_FIN').val(horaFin || '');
    $('#CHEKUI_TIEMPO_TOTAL').val(checklistTiempoTotal(horaInicio, horaFin));

    /* ----- Recorrer los lotes ya guardados del cargue ----- */

    let totalBultos = 0;
    let totalKg = 0;

    const filasLotes = [];
    const filasTemperaturas = [];

    $('.lote-item[data-lote-id]').each(function () {

        const loteItem = $(this);
        const loteId = loteItem.attr('data-lote-id');

        const numero = loteItem.find('input[name*="[LOTE_NUMERO]"]').val() || '';
        const bultos = Number(loteItem.find('.lote-bultos-reales').val()) || 0;
        const kg = loteItem.find('.lote-peso-real').val() || '0';
        const descosidos = loteItem.find('input[name*="[LOTE_DESCOSIDOS]"]').val() || '0';
        const rotos = loteItem.find('input[name*="[LOTE_ROTOS]"]').val() || '0';

        const producto = loteItem
            .closest('.producto-card')
            .find('.producto-select option:selected')
            .text()
            .trim();

        totalBultos += bultos;
        totalKg += Number(kg) || 0;

        const ubicacion = checklistValorPrevio(valoresPreservados, loteId, 'CKLO_UBICACION', checklistLotesExistentes, 'CKLO_UBICACION');
        const saldo = checklistValorPrevio(valoresPreservados, loteId, 'CKLO_SALDO', checklistLotesExistentes, 'CKLO_SALDO');
        const tmaxProm = checklistValorPrevio(valoresPreservados, loteId, 'CKLO_TMAX_PROM', checklistLotesExistentes, 'CKLO_TMAX_PROM');

        filasLotes.push(
            '<tr>' +
                '<td>' + checklistEscaparHtml(numero) + '</td>' +
                '<td>' + bultos + '</td>' +
                '<td>' + checklistEscaparHtml(kg) + '</td>' +
                '<td>' + checklistSelectUbicacion(loteId, ubicacion) + '</td>' +
                '<td><input type="text" class="form-control input-sm" ' +
                    'name="CHECKLIST[LOTES][' + loteId + '][CKLO_SALDO]" ' +
                    'data-checklist-lote-id="' + loteId + '" data-checklist-campo="CKLO_SALDO" ' +
                    'value="' + checklistEscaparHtml(saldo) + '"></td>' +
                '<td><input type="text" class="form-control input-sm" ' +
                    'name="CHECKLIST[LOTES][' + loteId + '][CKLO_TMAX_PROM]" ' +
                    'data-checklist-lote-id="' + loteId + '" data-checklist-campo="CKLO_TMAX_PROM" ' +
                    'value="' + checklistEscaparHtml(tmaxProm) + '"></td>' +
                '<td>' + checklistEscaparHtml(descosidos) + '</td>' +
                '<td>' + checklistEscaparHtml(rotos) + '</td>' +
            '</tr>'
        );

        const campoTemp = function (campo) {
            return checklistValorPrevio(valoresPreservados, loteId, campo, checklistTemperaturasExistentes, campo);
        };

        const celdaTemp = function (campo, ancho, valorPorDefecto) {
            // Si el campo nunca se ha guardado (checklist nuevo, o
            // este lote nunca tuvo este dato), se usa valorPorDefecto
            // (por ejemplo, Bultos reales para "Tamaño del lote").
            // Si ya había un valor guardado, se respeta ese, aunque
            // no coincida con el valor por defecto.
            const valorGuardado = campoTemp(campo);
            const valor = (valorGuardado === '' || valorGuardado == null)
                ? (valorPorDefecto ?? '')
                : valorGuardado;
            return '<td><input type="' + (campo === 'CKTE_N_MUESTRAS' ? 'number' : 'text') + '" ' +
                'class="form-control input-sm" style="min-width:' + (ancho || '60') + 'px;" ' +
                'name="CHECKLIST[TEMPERATURAS][' + loteId + '][' + campo + ']" ' +
                'data-checklist-lote-id="' + loteId + '" data-checklist-campo="' + campo + '" ' +
                'value="' + checklistEscaparHtml(valor) + '"></td>';
        };

        filasTemperaturas.push(
            '<tr>' +
                '<td>' + checklistEscaparHtml(numero) + '</td>' +
                '<td>' + checklistEscaparHtml(producto) + '</td>' +
                celdaTemp('CKTE_TAMANO_LOTE', 90, bultos) +
                celdaTemp('CKTE_N_MUESTRAS', 90) +
                celdaTemp('CKTE_T_AMBIENTE', 70) +
                celdaTemp('CKTE_T1', 55) + celdaTemp('CKTE_T2', 55) + celdaTemp('CKTE_T3', 55) +
                celdaTemp('CKTE_T4', 55) + celdaTemp('CKTE_T5', 55) + celdaTemp('CKTE_T6', 55) +
                celdaTemp('CKTE_T7', 55) + celdaTemp('CKTE_T8', 55) + celdaTemp('CKTE_T9', 55) +
                celdaTemp('CKTE_T10', 55) +
                '<td><input type="text" class="form-control input-sm" list="dl-checklist-auxiliares" ' +
                    'style="min-width:170px;" autocomplete="off" ' +
                    'name="CHECKLIST[TEMPERATURAS][' + loteId + '][CKTE_RESPONSABLE_NOMBRE]" ' +
                    'data-checklist-lote-id="' + loteId + '" data-checklist-campo="CKTE_RESPONSABLE_NOMBRE" ' +
                    'value="' + checklistEscaparHtml(campoTemp('CKTE_RESPONSABLE_NOMBRE')) + '"></td>' +
            '</tr>'
        );
    });

    $('#checklist-lotes-body').html(
        filasLotes.length
            ? filasLotes.join('')
            : '<tr><td colspan="8" class="text-muted">Este cargue todavía no tiene lotes guardados.</td></tr>'
    );

    $('#checklist-temperaturas-body').html(
        filasTemperaturas.length
            ? filasTemperaturas.join('')
            : '<tr><td colspan="16" class="text-muted">Este cargue todavía no tiene lotes guardados.</td></tr>'
    );

    $('#CHEKUI_TOTAL_BULTOS').val(totalBultos);
    $('#CHEKUI_TOTAL_KG').val(totalKg.toFixed(2));

    checklistPoblarDatalistAuxiliares($('[name="PLNT_ID"]').val());
}

// Peso Neto = Peso Final Báscula - Peso Inicial Báscula, recalculado al
// vuelo (el valor real que se guarda lo vuelve a calcular el servidor
// igual, en CcCargueController@afterSave — esto es solo para que el
// supervisor lo vea antes de guardar).
function checklistRecalcularPesoNeto() {
    const final = parseFloat($('#CHECKLIST_PESO_BASCULA_FINAL').val());
    const inicial = parseFloat($('#CHECKLIST_PESO_BASCULA_INICIAL').val());
    const campoNeto = $('#CHEKUI_PESO_NETO');
    if (isNaN(final) || isNaN(inicial)) {
        campoNeto.val('');
        campoNeto.removeClass('with-data');
        return;
    }
    // Se muestra la resta completa (p.ej. "4000.00 - 5000.00 = -1000.00"),
    // como lo pidió Villanira, en vez de solo el resultado.
    campoNeto.val(final.toFixed(2) + ' - ' + inicial.toFixed(2) + ' = ' + (final - inicial).toFixed(2));
    // Este campo se recalcula en vivo (evento 'input' de Peso Final/Inicial),
    // fuera del ciclo normal de 'show.bs.modal', asi que hay que levantar el
    // label flotante manualmente aqui mismo (ver nota junto a
    // window.checkInputWithData() mas abajo).
    campoNeto.addClass('with-data');
}

// Avisa cuando el "Nombre Conductor" que se esta escribiendo ya existe en
// el catalogo (CC_CHECKLIST_CONDUCTORES). Si es un nombre nuevo no hace
// falta hacer nada aqui: se guarda solo al guardar el Check List (ver
// CcCargueController@afterSave, CcChecklistConductor::buscarOCrearPorNombre).
function checklistVerificarConductorExistente() {
    const valor = $('#CHECKLIST_CHEK_CONDUCTOR').val().trim().toUpperCase();
    const yaExiste = valor !== '' && checklistConductoresExistentes.some(function (nombre) {
        return String(nombre).trim().toUpperCase() === valor;
    });
    $('#aviso-conductor-existente').toggle(yaExiste);
}

/*
 * Campos del Check List que SIEMPRE deben quedar en mayúsculas,
 * convertidos mientras se escribe (no solo al guardar), igual que
 * "Número de lote" en el formulario grande. Conserva la posición del
 * cursor para que se pueda seguir escribiendo con normalidad.
 */
$(document).on('input', '.checklist-mayusculas', function () {

    const input = this;
    const inicioSeleccion = input.selectionStart;
    const finSeleccion = input.selectionEnd;

    input.value = input.value.toUpperCase();

    input.setSelectionRange(inicioSeleccion, finSeleccion);
});

$(document).on('input blur', '#CHECKLIST_CHEK_CONDUCTOR', checklistVerificarConductorExistente);

$(document).on('input', '#CHECKLIST_PESO_BASCULA_FINAL, #CHECKLIST_PESO_BASCULA_INICIAL', checklistRecalcularPesoNeto);

$(document).on('change', '[name="PLNT_ID"]', function () {
    checklistPoblarDatalistAuxiliares($(this).val());
});

$('#modalChecklist').on('show.bs.modal', function () {
    checklistConstruirTablas();
    checklistRecalcularPesoNeto();
    checklistVerificarConductorExistente();

    // Los campos CHEKUI_* (y CHECKLIST_CHEK_DIA / CHEKUI_PESO_NETO) se
    // llenan por JS arriba, DESPUES de que la pagina ya cargo. El label
    // flotante de x-forms.input solo se levanta cuando el input tiene la
    // clase 'with-data' (ver sb-admin-2.css: ".form-control.with-data ~
    // label.control-label"), clase que normalmente agrega
    // window.checkInputWithData() al cargar la pagina o el listener de
    // 'input change' (sb-admin-2.js). Como aqui el valor se asigna con
    // .val() despues de esos eventos, hay que volver a llamar esa misma
    // funcion global para que el label se levante y no quede superpuesto
    // (texto "fantasma") encima del valor, como pasaba antes de este fix.
    if (typeof window.checkInputWithData === 'function') {
        window.checkInputWithData();
    }
});

/*
 * Botón "Guardar" dentro del propio modal del Check List: guarda SOLO
 * los campos CHECKLIST[...] (generales + LOTES + TEMPERATURAS) por AJAX,
 * sin cerrar el modal ni recargar la página ni tocar el resto del
 * formulario del cargue. Así se puede guardar y, de una vez, usar
 * "Descargar PDF" con los datos recién guardados (antes había que
 * guardar todo el formulario del cargue primero, o el PDF salía vacío).
 */
$(document).on('click', '#btn-checklist-guardar', function () {
    var $btn = $(this);
    var url = $btn.data('url');
    var $msg = $('#checklist-guardar-msg');
    var datos = $('#modalChecklist').find('[name^="CHECKLIST"]').serialize();

    $msg.hide();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando...');

    $.ajax({
        url: url,
        method: 'POST',
        data: datos,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    }).done(function (resp) {
        $msg
            .removeClass('text-danger')
            .addClass('text-success')
            .text((resp && resp.message) || 'Check List guardado correctamente.')
            .show();
    }).fail(function (xhr) {
        var mensaje = (xhr.responseJSON && xhr.responseJSON.message)
            || 'No se pudo guardar el Check List. Verifica tu conexión e inténtalo de nuevo.';
        $msg
            .removeClass('text-success')
            .addClass('text-danger')
            .text(mensaje)
            .show();
    }).always(function () {
        $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar');
    });
});

</script>
@endpush
