@extends('nucleo.layouts.menu')
@section('title', '/ Monitor de Rutas')

@push('head')
    <style>
        .monitor-wrapper {
            padding: 10px 0;
        }

        .monitor-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            background: #fff;
            border-radius: 12px;
            padding: 14px 18px;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }

        .monitor-topbar-title {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
        }

        .monitor-refresh-text {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
        }

        .monitor-clock-box {
            text-align: right;
        }

        .monitor-clock-date {
            font-size: 13px;
            color: #6b7280;
        }

        .monitor-clock-time {
            font-size: 30px;
            font-weight: 800;
            color: #111827;
            line-height: 1;
            letter-spacing: 1px;
            font-family: Consolas, Monaco, monospace;
        }

        .monitor-kpi-row {
            margin-bottom: 10px;
        }

        .kpi-card {
            border-radius: 12px;
            padding: 18px;
            color: #fff;
            margin-bottom: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,.12);
            min-height: 118px;
            position: relative;
            overflow: hidden;
        }

        .kpi-card:after {
            content: "";
            position: absolute;
            right: -35px;
            top: -35px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255,255,255,.13);
        }

        .kpi-title {
            font-size: 13px;
            opacity: .95;
            text-transform: uppercase;
            letter-spacing: .5px;
            position: relative;
            z-index: 1;
        }

        .kpi-value {
            font-size: 32px;
            font-weight: 800;
            line-height: 1.2;
            margin-top: 12px;
            position: relative;
            z-index: 1;
        }

        .bg-kpi-1 {
            background: #18509E;
        }

        .bg-kpi-2 {
            background: #2F6F5E;
        }

        .bg-kpi-3 {
            background: #5B8A9A;
        }

        .bg-kpi-4 {
            background: #4F5E64;
        }

        .bg-kpi-5 {
            background: #7D6B9E;
        }

        .bg-kpi-6 {
            background: #B98900;
        }

        .monitor-panel {
            background: #fff;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }

        .monitor-panel h3 {
            margin-top: 0;
            margin-bottom: 18px;
            font-size: 22px;
            font-weight: 800;
            color: #111827;
        }

        .route-card {
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 18px;
            background: #f8fafc;
            border-left: 7px solid #cbd5e1;
            box-shadow: 0 4px 12px rgba(0,0,0,.07);
            min-height: 305px;
            transition: all .25s ease-in-out;
        }

        .route-card.open {
            border-left-color: #22c55e;
            background: #f8fafc;
        }

        .route-card.scheduled {
            border-left-color: #38bdf8;
            background: #f0f9ff;
        }

        .route-card.closed {
            border-left-color: #9ca3af;
            background: #f8fafc;
        }

        .route-card.warning {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }

        .route-card.danger {
            border-left-color: #ef4444;
            background: #fff1f2;
        }

        .route-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .route-name {
            font-size: 17px;
            font-weight: 800;
            color: #1f2937;
            text-transform: uppercase;
            line-height: 1.25;
        }

        .route-placa {
            display: inline-block;
            background: #e9f2ff;
            color: #184eaa;
            border-radius: 8px;
            padding: 4px 10px;
            font-weight: 800;
            margin-top: 6px;
            letter-spacing: .4px;
        }

        .badge-estado {
            display: inline-flex;
            align-items: center;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        .badge-abierta {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-programada {
            background: #e0f2fe;
            color: #075985;
        }

        .badge-cerrada {
            background: #e5e7eb;
            color: #374151;
        }

        .status-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 7px;
        }

        .status-dot.open {
            background: #22c55e;
            animation: pulse-green 1.5s infinite;
        }

        .status-dot.scheduled {
            background: #38bdf8;
            animation: pulse-blue 1.5s infinite;
        }

        .status-dot.warning {
            background: #f59e0b;
            animation: pulse-orange 1.5s infinite;
        }

        .status-dot.danger {
            background: #ef4444;
            animation: pulse-red 1.2s infinite;
        }

        .status-dot.closed {
            background: #9ca3af;
        }

        @keyframes pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(34,197,94,.65); }
            70% { box-shadow: 0 0 0 10px rgba(34,197,94,0); }
            100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); }
        }

        @keyframes pulse-blue {
            0% { box-shadow: 0 0 0 0 rgba(56,189,248,.65); }
            70% { box-shadow: 0 0 0 10px rgba(56,189,248,0); }
            100% { box-shadow: 0 0 0 0 rgba(56,189,248,0); }
        }

        @keyframes pulse-orange {
            0% { box-shadow: 0 0 0 0 rgba(245,158,11,.65); }
            70% { box-shadow: 0 0 0 10px rgba(245,158,11,0); }
            100% { box-shadow: 0 0 0 0 rgba(245,158,11,0); }
        }

        @keyframes pulse-red {
            0% { box-shadow: 0 0 0 0 rgba(239,68,68,.65); }
            70% { box-shadow: 0 0 0 10px rgba(239,68,68,0); }
            100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); }
        }

        .route-metric {
            font-size: 13px;
            color: #4b5563;
            margin-bottom: 5px;
        }

        .route-time-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 700;
            margin-top: 12px;
        }

        .route-time {
            font-size: 35px;
            font-weight: 900;
            margin: 4px 0 12px 0;
            color: #111827;
            font-family: Consolas, Monaco, monospace;
            letter-spacing: 1px;
        }

        .route-card.scheduled .route-time {
            color: #075985;
            font-size: 27px;
        }

        .route-card.warning .route-time {
            color: #b45309;
        }

        .route-card.danger .route-time {
            color: #b91c1c;
            animation: blink-danger 1s infinite;
        }

        @keyframes blink-danger {
            0%, 100% { opacity: 1; }
            50% { opacity: .65; }
        }

        .progress {
            height: 12px;
            margin-bottom: 10px;
            border-radius: 20px;
            overflow: hidden;
            background: #e5e7eb;
        }

        .progress-bar {
            transition: width .5s ease-in-out;
        }

        .monitor-table th {
            background: #eef4ff;
            font-size: 12px;
            white-space: nowrap;
        }

        .monitor-table td {
            font-size: 12px;
            vertical-align: middle !important;
        }

        .table-time {
            font-weight: 800;
            font-family: Consolas, Monaco, monospace;
            font-size: 13px;
        }

        .last-update {
            font-size: 12px;
            color: #6b7280;
            text-align: right;
            margin-top: 10px;
        }

        .empty-box {
            text-align: center;
            padding: 25px;
            color: #6b7280;
            background: #f8fafc;
            border-radius: 10px;
        }

        .monitor-error {
            display: none;
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
    </style>
@endpush

@section('page_heading')
    <div class="row">
        <span id="titulo">Monitor Operativo de Rutas</span>

        <span id="btns-top" class="pull-right">
            <a class="btn btn-default" href="{{ route($route . '.index') }}">
                <i class="fas fa-table"></i> Volver al listado
            </a>

            <button type="button"
                class="btn btn-default"
                onclick="toggleFullscreen(this, '#page-wrapper')"
                data-tooltip="tooltip"
                data-title="fullscreen">
                <i class="fas fa-expand-arrows-alt fa-fw" aria-hidden="true"></i>
            </button>
        </span>
    </div>
@endsection

@section('section')

    <div class="monitor-wrapper">

        <div class="monitor-topbar">
            <div>
                <div class="monitor-topbar-title">
                    Estado operativo en tiempo real
                </div>
                <div class="monitor-refresh-text">
                    Actualización automática cada 30 segundos
                </div>
            </div>

            <div class="monitor-clock-box">
                <div class="monitor-clock-date" id="monitor-fecha">--</div>
                <div class="monitor-clock-time" id="monitor-hora">--:--:--</div>
            </div>
        </div>

        <div id="monitor-error" class="monitor-error">
            No fue posible cargar la información del monitor. Revisa la consola o la ruta de datos.
        </div>

        <div class="row monitor-kpi-row">
            <div class="col-xs-12 col-sm-6 col-md-2">
                <div class="kpi-card bg-kpi-1">
                    <div class="kpi-title">Rutas de hoy</div>
                    <div class="kpi-value" id="kpi-total">0</div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6 col-md-2">
                <div class="kpi-card bg-kpi-2">
                    <div class="kpi-title">En operación</div>
                    <div class="kpi-value" id="kpi-en-operacion">0</div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6 col-md-2">
                <div class="kpi-card bg-kpi-3">
                    <div class="kpi-title">Programadas</div>
                    <div class="kpi-value" id="kpi-programadas">0</div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6 col-md-2">
                <div class="kpi-card bg-kpi-4">
                    <div class="kpi-title">Cerradas</div>
                    <div class="kpi-value" id="kpi-cerradas">0</div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6 col-md-2">
                <div class="kpi-card bg-kpi-5">
                    <div class="kpi-title">Prom. operación</div>
                    <div class="kpi-value">
                        <span id="kpi-tiempo-promedio">0</span> min
                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6 col-md-2">
                <div class="kpi-card bg-kpi-6">
                    <div class="kpi-title">Ocupación promedio</div>
                    <div class="kpi-value">
                        <span id="kpi-ocupacion-promedio">0</span>%
                    </div>
                </div>
            </div>
        </div>

        <div class="monitor-panel">
            <h3>Rutas activas / programadas</h3>

            <div class="row" id="contenedor-rutas-activas">
                <div class="col-md-12">
                    <div class="empty-box">Cargando rutas activas...</div>
                </div>
            </div>
        </div>

        <div class="monitor-panel">
            <h3>Resumen de rutas del día</h3>

            <div class="table-responsive">
                <table class="table table-bordered table-hover monitor-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ruta</th>
                            <th>Conductor</th>
                            <th>Placa</th>
                            <th>Inicio</th>
                            <th>Fin</th>
                            <th>Estado</th>
                            <th>Tiempo</th>
                            <th>Km Inicial</th>
                            <th>Km Final</th>
                            <th>Km Recorrido</th>
                            <th>Ocupación</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody id="tabla-rutas-body">
                        <tr>
                            <td colspan="13" class="text-center">Cargando información...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="last-update" id="last-update">
                Última actualización: --
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script type="text/javascript">
        var monitorUrl = @json(route($route . '.monitor.data'));
        var metaMinutos = 90;

        function valorSeguro(valor, defecto) {
            if (valor === null || valor === undefined || valor === '') {
                return defecto;
            }

            return valor;
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) {
                return '';
            }

            return $('<div>').text(text).html();
        }

        function pad2(numero) {
            numero = parseInt(numero || 0);

            if (numero < 10) {
                return '0' + numero;
            }

            return '' + numero;
        }

        function formatearDuracionSegundos(totalSegundos) {
            totalSegundos = parseInt(totalSegundos || 0);

            if (isNaN(totalSegundos) || totalSegundos < 0) {
                totalSegundos = 0;
            }

            var horas = Math.floor(totalSegundos / 3600);
            var minutos = Math.floor((totalSegundos % 3600) / 60);
            var segundos = totalSegundos % 60;

            return pad2(horas) + ':' + pad2(minutos) + ':' + pad2(segundos);
        }

        function esProgramadaPorFecha(inicioIso, abierta, programadaBackend) {
            if (!abierta || !inicioIso) {
                return false;
            }

            if (programadaBackend === true || programadaBackend === 1 || programadaBackend === '1') {
                var inicio = new Date(inicioIso);
                var ahora = new Date();

                return inicio > ahora;
            }

            var inicioCalculo = new Date(inicioIso);
            var ahoraCalculo = new Date();

            return inicioCalculo > ahoraCalculo;
        }

        function obtenerSegundosDesdeFechas(inicioIso, finIso, abierta, programada) {
            if (!inicioIso) {
                return 0;
            }

            var inicio = new Date(inicioIso);
            var ahora = new Date();

            if (programada) {
                var diffParaInicio = Math.floor((inicio - ahora) / 1000);

                if (isNaN(diffParaInicio) || diffParaInicio < 0) {
                    return 0;
                }

                return diffParaInicio;
            }

            var fin = abierta ? ahora : new Date(finIso);
            var diffMs = fin - inicio;
            var diffSegundos = Math.floor(diffMs / 1000);

            if (isNaN(diffSegundos) || diffSegundos < 0) {
                diffSegundos = 0;
            }

            return diffSegundos;
        }

        function obtenerNivelPorSegundos(segundos, programada) {
            if (programada) {
                return 'scheduled';
            }

            var minutos = Math.floor(segundos / 60);

            if (minutos > metaMinutos) {
                return 'danger';
            }

            if (minutos > (metaMinutos * 0.8)) {
                return 'warning';
            }

            return 'open';
        }

        function claseBarra(nivel) {
            if (nivel === 'danger') {
                return 'progress-bar-danger';
            }

            if (nivel === 'warning') {
                return 'progress-bar-warning';
            }

            if (nivel === 'scheduled') {
                return 'progress-bar-info';
            }

            return 'progress-bar-success';
        }

        function obtenerPorcentajePorSegundos(segundos) {
            var minutos = Math.floor(segundos / 60);
            var porcentaje = 0;

            if (metaMinutos > 0) {
                porcentaje = Math.round((minutos / metaMinutos) * 100);
            }

            if (porcentaje < 0) {
                porcentaje = 0;
            }

            if (porcentaje > 100) {
                porcentaje = 100;
            }

            return porcentaje;
        }

        function textoTiempo(inicioIso, finIso, abierta, programada) {
            var segundos = obtenerSegundosDesdeFechas(inicioIso, finIso, abierta, programada);

            if (programada) {
                return 'Inicia en ' + formatearDuracionSegundos(segundos);
            }

            return formatearDuracionSegundos(segundos);
        }

        function obtenerEstadoVisual(r) {
            var abierta = !!r.abierta;
            var programada = esProgramadaPorFecha(r.inicio_iso, abierta, r.programada);

            if (!abierta) {
                return {
                    texto: 'CERRADA',
                    nivel: 'closed',
                    badge: 'badge-cerrada',
                    programada: false
                };
            }

            if (programada) {
                return {
                    texto: 'PROGRAMADA',
                    nivel: 'scheduled',
                    badge: 'badge-programada',
                    programada: true
                };
            }

            var segundos = obtenerSegundosDesdeFechas(r.inicio_iso, r.fin_iso, abierta, false);
            var nivel = obtenerNivelPorSegundos(segundos, false);

            return {
                texto: 'EN OPERACIÓN',
                nivel: nivel,
                badge: 'badge-abierta',
                programada: false
            };
        }

        function actualizarRelojGeneral() {
            var ahora = new Date();

            var dia = pad2(ahora.getDate());
            var mes = pad2(ahora.getMonth() + 1);
            var anio = ahora.getFullYear();

            var horas = pad2(ahora.getHours());
            var minutos = pad2(ahora.getMinutes());
            var segundos = pad2(ahora.getSeconds());

            $('#monitor-fecha').text(dia + '/' + mes + '/' + anio);
            $('#monitor-hora').text(horas + ':' + minutos + ':' + segundos);
        }

        function renderKPIs(resumen) {
            var enOperacion = valorSeguro(resumen.en_operacion, null);

            if (enOperacion === null) {
                enOperacion = valorSeguro(resumen.abiertas, 0);
            }

            $('#kpi-total').text(valorSeguro(resumen.total, 0));
            $('#kpi-en-operacion').text(enOperacion);
            $('#kpi-programadas').text(valorSeguro(resumen.programadas, 0));
            $('#kpi-cerradas').text(valorSeguro(resumen.cerradas, 0));
            $('#kpi-tiempo-promedio').text(valorSeguro(resumen.tiempo_promedio_abiertas, 0));
            $('#kpi-ocupacion-promedio').text(valorSeguro(resumen.ocupacion_promedio, 0));
        }

        function renderRutasActivas(rutas) {
            var activas = [];

            $.each(rutas, function(index, ruta) {
                if (ruta.abierta) {
                    activas.push(ruta);
                }
            });

            if (activas.length === 0) {
                $('#contenedor-rutas-activas').html(
                    '<div class="col-md-12">' +
                        '<div class="empty-box">No hay rutas activas o programadas en este momento.</div>' +
                    '</div>'
                );
                return;
            }

            var html = '';

            $.each(activas, function(index, r) {
                var estadoVisual = obtenerEstadoVisual(r);
                var programada = estadoVisual.programada;
                var segundos = obtenerSegundosDesdeFechas(r.inicio_iso, r.fin_iso, r.abierta, programada);
                var nivel = estadoVisual.nivel;
                var barra = claseBarra(nivel);
                var porcentaje = programada ? 0 : obtenerPorcentajePorSegundos(segundos);
                var labelTiempo = programada ? 'Tiempo para iniciar' : 'Tiempo transcurrido';

                html += ''
                    + '<div class="col-xs-12 col-sm-6 col-md-4">'
                    + ' <div class="route-card ' + nivel + '">'
                    + '     <div class="route-header">'
                    + '         <div>'
                    + '             <div class="route-name">' + escapeHtml(r.conductor) + '</div>'
                    + '             <div class="route-placa">' + escapeHtml(r.placa) + '</div>'
                    + '         </div>'
                    + '         <span class="badge-estado ' + estadoVisual.badge + ' js-route-badge">'
                    + '             <span class="status-dot ' + nivel + '"></span>'
                    + '             <span class="js-badge-text">' + escapeHtml(estadoVisual.texto) + '</span>'
                    + '         </span>'
                    + '     </div>'

                    + '     <div class="route-time-label js-time-label">' + labelTiempo + '</div>'

                    + '     <div class="route-time js-live-time"'
                    + '         data-inicio="' + escapeHtml(r.inicio_iso) + '"'
                    + '         data-fin="' + escapeHtml(valorSeguro(r.fin_iso, '')) + '"'
                    + '         data-abierta="' + (r.abierta ? 1 : 0) + '"'
                    + '         data-programada="' + (programada ? 1 : 0) + '">'
                    +           textoTiempo(r.inicio_iso, r.fin_iso, r.abierta, programada)
                    + '     </div>'

                    + '     <div class="progress">'
                    + '         <div class="progress-bar js-progress-bar ' + barra + '" role="progressbar" style="width: ' + porcentaje + '%"></div>'
                    + '     </div>'

                    + '     <div class="route-metric"><strong>ID:</strong> ' + escapeHtml(r.id) + '</div>'
                    + '     <div class="route-metric"><strong>Ruta:</strong> Ruta ' + escapeHtml(r.ruta) + '</div>'
                    + '     <div class="route-metric"><strong>Inicio:</strong> ' + escapeHtml(r.hora_inicio) + '</div>'
                    + '     <div class="route-metric"><strong>Km inicial:</strong> ' + escapeHtml(valorSeguro(r.km_inicial, '')) + '</div>'
                    + '     <div class="route-metric"><strong>Ocupación:</strong> ' + escapeHtml(valorSeguro(r.ocupacion, 0)) + '%</div>'
                    + '     <div class="route-metric"><strong>Obs:</strong> ' + escapeHtml(valorSeguro(r.observaciones, 'Sin observaciones')) + '</div>'
                    + ' </div>'
                    + '</div>';
            });

            $('#contenedor-rutas-activas').html(html);
        }

        function renderTabla(rutas) {
            var html = '';

            if (!rutas || rutas.length === 0) {
                html = '<tr><td colspan="13" class="text-center">No hay registros para hoy.</td></tr>';
                $('#tabla-rutas-body').html(html);
                return;
            }

            $.each(rutas, function(index, r) {
                var estadoVisual = obtenerEstadoVisual(r);
                var programada = estadoVisual.programada;

                var badge = ''
                    + '<span class="badge-estado ' + estadoVisual.badge + ' js-route-badge">'
                    + ' <span class="status-dot ' + estadoVisual.nivel + '"></span>'
                    + ' <span class="js-badge-text">' + escapeHtml(estadoVisual.texto) + '</span>'
                    + '</span>';

                html += ''
                    + '<tr>'
                    + ' <td>' + escapeHtml(r.id) + '</td>'
                    + ' <td>Ruta ' + escapeHtml(r.ruta) + '</td>'
                    + ' <td>' + escapeHtml(r.conductor) + '</td>'
                    + ' <td>' + escapeHtml(r.placa) + '</td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.hora_inicio, '')) + '</td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.hora_fin, '')) + '</td>'
                    + ' <td>' + badge + '</td>'
                    + ' <td class="table-time js-live-time"'
                    + '     data-inicio="' + escapeHtml(r.inicio_iso) + '"'
                    + '     data-fin="' + escapeHtml(valorSeguro(r.fin_iso, '')) + '"'
                    + '     data-abierta="' + (r.abierta ? 1 : 0) + '"'
                    + '     data-programada="' + (programada ? 1 : 0) + '">'
                    +       textoTiempo(r.inicio_iso, r.fin_iso, r.abierta, programada)
                    + ' </td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.km_inicial, '')) + '</td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.km_final, '')) + '</td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.km_recorrido, '')) + '</td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.ocupacion, 0)) + '%</td>'
                    + ' <td>' + escapeHtml(valorSeguro(r.observaciones, '')) + '</td>'
                    + '</tr>';
            });

            $('#tabla-rutas-body').html(html);
        }

        function actualizarRelojesEnPantalla() {
            $('.js-live-time').each(function() {
                var inicio = $(this).data('inicio');
                var fin = $(this).data('fin');
                var abierta = parseInt($(this).data('abierta')) === 1;
                var programadaOriginal = parseInt($(this).data('programada')) === 1;
                var programada = esProgramadaPorFecha(inicio, abierta, programadaOriginal);

                var segundos = obtenerSegundosDesdeFechas(inicio, fin, abierta, programada);

                if (programada) {
                    $(this).text('Inicia en ' + formatearDuracionSegundos(segundos));
                } else {
                    $(this).text(formatearDuracionSegundos(segundos));
                }

                var nivel = 'closed';
                var porcentaje = 0;
                var barra = 'progress-bar-success';

                if (abierta) {
                    nivel = obtenerNivelPorSegundos(segundos, programada);
                    porcentaje = programada ? 0 : obtenerPorcentajePorSegundos(segundos);
                    barra = claseBarra(nivel);
                }

                var card = $(this).closest('.route-card');

                if (card.length > 0 && abierta) {
                    card.removeClass('open warning danger closed scheduled');
                    card.addClass(nivel);

                    card.find('.status-dot')
                        .removeClass('open warning danger closed scheduled')
                        .addClass(nivel);

                    card.find('.js-progress-bar')
                        .removeClass('progress-bar-success progress-bar-warning progress-bar-danger progress-bar-info')
                        .addClass(barra)
                        .css('width', porcentaje + '%');

                    if (programada) {
                        card.find('.js-route-badge')
                            .removeClass('badge-abierta badge-cerrada badge-programada')
                            .addClass('badge-programada');

                        card.find('.js-badge-text').text('PROGRAMADA');
                        card.find('.js-time-label').text('Tiempo para iniciar');
                    } else {
                        card.find('.js-route-badge')
                            .removeClass('badge-abierta badge-cerrada badge-programada')
                            .addClass('badge-abierta');

                        card.find('.js-badge-text').text('EN OPERACIÓN');
                        card.find('.js-time-label').text('Tiempo transcurrido');
                    }
                }
            });
        }

        function cargarMonitor() {
            $.ajax({
                url: monitorUrl,
                type: 'GET',
                dataType: 'json',
                cache: false,
                success: function(response) {
                    $('#monitor-error').hide();

                    metaMinutos = response.meta_minutos || 90;

                    renderKPIs(response.resumen || {});
                    renderRutasActivas(response.rutas || []);
                    renderTabla(response.rutas || []);

                    $('#last-update').text('Última actualización: ' + valorSeguro(response.generado_en, '--'));

                    actualizarRelojesEnPantalla();
                },
                error: function(xhr) {
                    $('#monitor-error').show();
                    console.error('No fue posible cargar el monitor.', xhr.responseText);
                }
            });
        }

        $(function() {
            actualizarRelojGeneral();
            cargarMonitor();

            setInterval(actualizarRelojGeneral, 1000);
            setInterval(actualizarRelojesEnPantalla, 1000);
            setInterval(cargarMonitor, 30000);
        });
    </script>
@endpush