@extends('nucleo.layouts.menu')

@section('title', '/ Monitor Standby')

@section('page_heading')
    <div class="row">

        <span id="titulo">
            Monitor de Standby / Tiempos Muertos
        </span>

        <span id="btns-top" class="pull-right">

            <a class="btn btn-warning"
               role="button"
               href="{{ route($route . '.index') }}"
               data-tooltip="tooltip"
               title="Regresar">

                <i class="fas fa-arrow-left" aria-hidden="true"></i>

            </a>

        </span>

    </div>
@endsection


@section('section')

@php

    $totalStandby = $novedades->count();

    $enCurso = $novedades->where('standby_en_curso', true)->count();

    $finalizados = $novedades->where('standby_en_curso', false)->count();

    $minutosTotales = $novedades->sum('tiempo_standby');

    $promedioMinutos = $totalStandby > 0
        ? round($minutosTotales / $totalStandby)
        : 0;

@endphp


<div class="container-fluid standby-dashboard">


    {{-- ============================================================
         ENCABEZADO
    ============================================================= --}}

    <div class="standby-header">

        <div class="standby-header-left">

            <div class="standby-title">

                <i class="fas fa-stopwatch"></i>

                Monitor de Standby / Tiempos Muertos

            </div>

            <div class="standby-subtitle">

                Seguimiento operativo de tiempos de espera
                sin cargue activo

            </div>

        </div>


        <div class="standby-header-right">

            <div class="standby-date">

                <i class="fas fa-calendar-alt"></i>

                <span id="fecha-standby">
                    --
                </span>

            </div>


            <div class="standby-clock">

                <i class="fas fa-clock"></i>

                <span id="hora-standby">
                    --:--:--
                </span>

            </div>


            <div class="standby-refresh">

                <i class="fas fa-sync-alt"></i>

                Conectado — información sincronizada

            </div>


            <div class="standby-fullscreen-button">

                <button type="button"
                        id="btn-pantalla-completa-standby"
                        class="btn btn-default"
                        data-tooltip="tooltip"
                        title="Pantalla completa">

                    <i class="fas fa-expand"></i>

                </button>

            </div>

        </div>

    </div>



    {{-- ============================================================
         INDICADORES
    ============================================================= --}}

    <div class="row standby-kpi-row">


        {{-- TOTAL STANDBY --}}

        <div class="col-md-2 col-sm-4 col-xs-6">

            <div class="standby-kpi-card standby-kpi-total">

                <div class="standby-kpi-icon">

                    <i class="fas fa-list"></i>

                </div>

                <div class="standby-kpi-content">

                    <div class="standby-kpi-title">

                        Total Standby

                    </div>

                    <div class="standby-kpi-value"
                         id="total-standby">

                        {{ $totalStandby }}

                    </div>

                </div>

            </div>

        </div>



        {{-- EN CURSO --}}

        <div class="col-md-2 col-sm-4 col-xs-6">

            <div class="standby-kpi-card standby-kpi-curso">

                <div class="standby-kpi-icon">

                    <i class="fas fa-hourglass-half"></i>

                </div>

                <div class="standby-kpi-content">

                    <div class="standby-kpi-title">

                        En curso

                    </div>

                    <div class="standby-kpi-value"
                         id="standby-en-curso">

                        {{ $enCurso }}

                    </div>

                </div>

            </div>

        </div>



        {{-- FINALIZADOS --}}

        <div class="col-md-2 col-sm-4 col-xs-6">

            <div class="standby-kpi-card standby-kpi-finalizado">

                <div class="standby-kpi-icon">

                    <i class="fas fa-check-circle"></i>

                </div>

                <div class="standby-kpi-content">

                    <div class="standby-kpi-title">

                        Finalizados

                    </div>

                    <div class="standby-kpi-value"
                         id="standby-finalizados">

                        {{ $finalizados }}

                    </div>

                </div>

            </div>

        </div>



        {{-- MINUTOS TOTALES --}}

        <div class="col-md-2 col-sm-4 col-xs-6">

            <div class="standby-kpi-card standby-kpi-minutos">

                <div class="standby-kpi-icon">

                    <i class="fas fa-stopwatch"></i>

                </div>

                <div class="standby-kpi-content">

                    <div class="standby-kpi-title">

                        Minutos Standby

                    </div>

                    <div class="standby-kpi-value"
                         id="standby-minutos-totales">

                        {{ $minutosTotales }}

                    </div>

                </div>

            </div>

        </div>



        {{-- PROMEDIO --}}

        <div class="col-md-2 col-sm-4 col-xs-6">

            <div class="standby-kpi-card standby-kpi-promedio">

                <div class="standby-kpi-icon">

                    <i class="fas fa-chart-line"></i>

                </div>

                <div class="standby-kpi-content">

                    <div class="standby-kpi-title">

                        Promedio

                    </div>

                    <div class="standby-kpi-value">

                        {{ $promedioMinutos }} min

                    </div>

                </div>

            </div>

        </div>

    </div>



    {{-- ============================================================
         ESTADO OPERATIVO
    ============================================================= --}}

    <div class="standby-panel">

        <div class="standby-panel-header">

            <div>

                <i class="fas fa-hourglass-half"></i>

                Estado operativo de Standby

            </div>

            <div class="standby-panel-date">

                Información del día

            </div>

        </div>


        <div class="standby-panel-body">

            @php

                $standbysEnCurso = $novedades->filter(
                    function ($novedad) {
                        return $novedad->standby_en_curso;
                    }
                );

            @endphp


            @forelse ($standbysEnCurso as $novedad)

                <div class="standby-card">

                    <div class="standby-card-header">

                        <div class="standby-card-title">

                            <i class="fas fa-stopwatch"></i>

                            Standby #{{ $novedad->NOVE_ID }}

                        </div>


                        <span class="badge-standby badge-standby-en-curso">

                            EN CURSO

                        </span>

                    </div>


                    <div class="standby-card-body">

                        <div class="row">
                            <div class="col-md-2">

    <div class="standby-info">

        <span class="standby-info-label">
            Planta
        </span>

        <span class="standby-info-value">
            {{ $novedad->planta_nombre }}
        </span>

    </div>

</div>
<div class="col-md-2">

    <div class="standby-info">

        <span class="standby-info-label">
            Placa
        </span>

        <span class="standby-info-value">
            {{ $novedad->vehiculo_placa }}
        </span>

    </div>

</div>


<div class="col-md-2">

    <div class="standby-info">

        <span class="standby-info-label">
            Auxiliar
        </span>

        <span class="standby-info-value">
            {{ $novedad->auxiliar_nombre }}
        </span>

    </div>

</div>

                            <div class="col-md-2">

                                <div class="standby-info">

                                    <span class="standby-info-label">

                                        Descripción

                                    </span>

                                    <span class="standby-info-value">

                                        {{ $novedad->NOVE_DESCRIPCION }}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-1">

                                <div class="standby-info">

                                    <span class="standby-info-label">

                                        Fecha

                                    </span>

                                    <span class="standby-info-value">

                                        {{ $novedad->NOVE_FECHA }}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-1">

                                <div class="standby-info">

                                    <span class="standby-info-label">

                                        Hora inicio

                                    </span>

                                    <span class="standby-info-value">

                                        {{ substr($novedad->NOVE_HORAINICIO, 0, 5) }}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-2">

                                <div class="standby-info">

                                    <span class="standby-info-label">

                                        Tiempo transcurrido

                                    </span>

                                    <span class="standby-info-value standby-tiempo-activo">

                                        {{ $novedad->tiempo_standby }} min

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-2 standby-card-action">

                                <button
                                    type="button"
                                    class="btn btn-success btn-finalizar-standby"
                                    data-id="{{ $novedad->NOVE_ID }}"
                                >

                                    <i class="fas fa-check"></i>

                                    Finalizar Standby

                                </button>

                            </div>

                        </div>

                    </div>

                </div>

            @empty

                <div class="standby-empty">

                    <i class="fas fa-hourglass-end"></i>

                    <strong>

                        No hay Standby en curso

                    </strong>

                    <div>

                        No existen tiempos de espera activos
                        en este momento.

                    </div>

                </div>

            @endforelse

        </div>

    </div>



    {{-- ============================================================
         TABLA RESUMEN
    ============================================================= --}}

    <div class="standby-panel">

        <div class="standby-panel-header">

            <div>

                <i class="fas fa-table"></i>

                Resumen de Standby

            </div>

        </div>


        <div class="standby-panel-body table-responsive">

            <table class="table table-hover standby-table">

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Planta</th>
                        <th>Placa Vehiculo</th>
                        <th>Auxiliar</th>
                        <th>Tipo</th>
                        <th>Descripción</th>
                        <th>Fecha</th>
                        <th>Hora Inicio</th>
                        <th>Hora Fin</th>
                        <th>Duración</th>
                        <th>Estado</th>
                        <th>Acción</th>

                    </tr>

                </thead>


                <tbody>

                    @forelse ($novedades as $novedad)

                        <tr>

                            <td>

                                {{ $novedad->NOVE_ID }}

                            </td>
                            <td>

                                {{ $novedad->planta_nombre }}

                            </td>
                            <td>
                                {{ $novedad->vehiculo_placa }}
                            </td>


                            <td>

                                {{ $novedad->auxiliar_nombre }}

                            </td>


                            <td>

                                {{ $novedad->NOVE_TIPO }}

                            </td>


                            <td>

                                {{ $novedad->NOVE_DESCRIPCION }}

                            </td>


                            <td>

                                {{ $novedad->NOVE_FECHA }}

                            </td>


                            <td>

                                {{ substr($novedad->NOVE_HORAINICIO, 0, 5) }}

                            </td>


                            <td>

                                @if ($novedad->NOVE_HORAFIN)

                                    {{ substr($novedad->NOVE_HORAFIN, 0, 5) }}

                                @else

                                    -

                                @endif

                            </td>


                            <td>

                                <strong>

                                    {{ $novedad->tiempo_standby }} min

                                </strong>

                            </td>


                            <td class="table-estado">

                                @if ($novedad->standby_en_curso)

                                    <span class="badge-standby badge-standby-en-curso">

                                        EN CURSO

                                    </span>

                                @else

                                    <span class="badge-standby badge-standby-finalizado">

                                        FINALIZADO

                                    </span>

                                @endif

                            </td>


                            <td>

                                @if ($novedad->standby_en_curso)

                                    <button
                                        type="button"
                                        class="btn btn-success btn-xs btn-finalizar-standby"
                                        data-id="{{ $novedad->NOVE_ID }}"
                                    >

                                        <i class="fas fa-check"></i>

                                        Finalizar

                                    </button>

                                @else

                                    <span class="text-muted">

                                        -

                                    </span>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="12"
                                class="text-center text-muted">

                                No existen registros de Standby.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>



    {{-- ============================================================
         PIE
    ============================================================= --}}

    <div class="standby-footer">

        <div>

            <i class="fas fa-info-circle"></i>

            Monitor operativo de Standby

        </div>


        <div>

            Última actualización:

            <strong id="ultima-actualizacion-standby">

                --:--:--

            </strong>

        </div>

    </div>


</div>

@endsection



{{-- ================================================================
     ESTILOS
================================================================ --}}

@push('head')

<style>

    .standby-dashboard {

        padding-bottom: 40px;

    }


    /* ============================================================
       ENCABEZADO
    ============================================================ */

    .standby-header {

        display: flex;

        justify-content: space-between;

        align-items: center;

        background: #ffffff;

        border: 1px solid #e5e5e5;

        border-left: 4px solid #ed4b3b;

        border-radius: 4px;

        padding: 18px 22px;

        margin-bottom: 20px;

        box-shadow: 0 2px 5px rgba(0,0,0,.08);

    }


    .standby-header-left {

        min-width: 0;

    }


    .standby-title {

        font-size: 24px;

        font-weight: 600;

        color: #333333;

    }


    .standby-title i {

        color: #ed4b3b;

        margin-right: 8px;

    }


    .standby-subtitle {

        margin-top: 5px;

        font-size: 13px;

        color: #777777;

    }


    .standby-header-right {

        text-align: right;

    }


    .standby-date {

        font-size: 15px;

        font-weight: 600;

        color: #444444;

        margin-bottom: 4px;

    }


    .standby-date i {

        margin-right: 5px;

        color: #ed4b3b;

    }


    .standby-clock {

        font-size: 22px;

        font-weight: 700;

        color: #333333;

    }


    .standby-clock i {

        color: #ed4b3b;

        margin-right: 5px;

    }


    .standby-refresh {

        font-size: 11px;

        color: #888888;

        margin-top: 3px;

    }


    .standby-refresh i {

        margin-right: 3px;

    }


    .standby-fullscreen-button {

        margin-top: 8px;

        text-align: right;

    }


    #btn-pantalla-completa-standby {

        margin-right: 0;

    }


    /* ============================================================
       KPI
    ============================================================ */

    .standby-kpi-row {

        margin-bottom: 20px;

        display: flex;

        flex-wrap: wrap;

    }


    .standby-kpi-row > div {

        flex: 0 0 20%;

        max-width: 20%;

        margin-bottom: 15px;

    }


    .standby-kpi-card {

        position: relative;

        min-height: 120px;

        border-radius: 5px;

        overflow: hidden;

        box-shadow: 0 2px 6px rgba(0,0,0,.12);

        transition: all .2s ease;

    }


    .standby-kpi-card:hover {

        transform: translateY(-2px);

        box-shadow: 0 4px 10px rgba(0,0,0,.18);

    }


    .standby-kpi-icon {

        position: absolute;

        right: 15px;

        top: 15px;

        font-size: 34px;

        opacity: .22;

    }


    .standby-kpi-content {

        padding: 16px;

    }


    .standby-kpi-title {

        font-size: 12px;

        font-weight: 600;

        text-transform: uppercase;

        letter-spacing: .2px;

    }


    .standby-kpi-value {

        margin-top: 10px;

        font-size: 32px;

        line-height: 1;

        font-weight: 700;

    }


    .standby-kpi-total {

        background: #337ab7;

        color: #ffffff;

    }


    .standby-kpi-curso {

        background: #f0ad4e;

        color: #ffffff;

    }


    .standby-kpi-finalizado {

        background: #5cb85c;

        color: #ffffff;

    }


    .standby-kpi-minutos {

        background: #d9534f;

        color: #ffffff;

    }


    .standby-kpi-promedio {

        background: #5bc0de;

        color: #ffffff;

    }


    /* ============================================================
       PANEL
    ============================================================ */

    .standby-panel {

        background: #ffffff;

        border: 1px solid #dddddd;

        border-radius: 4px;

        margin-bottom: 20px;

        box-shadow: 0 2px 5px rgba(0,0,0,.08);

    }


    .standby-panel-header {

        display: flex;

        justify-content: space-between;

        align-items: center;

        padding: 13px 18px;

        background: linear-gradient(
            to bottom,
            #f8f8f8 0%,
            #eeeeee 100%
        );

        border-bottom: 1px solid #dddddd;

        color: #333333;

        font-size: 15px;

        font-weight: 600;

    }


    .standby-panel-header i {

        color: #ed4b3b;

        margin-right: 6px;

    }


    .standby-panel-date {

        font-size: 12px;

        font-weight: normal;

        color: #777777;

    }


    .standby-panel-body {

        padding: 15px;

    }


    /* ============================================================
       TARJETA STANDBY
    ============================================================ */

    .standby-card {

        background: #ffffff;

        border: 1px solid #dddddd;

        border-radius: 4px;

        margin-bottom: 15px;

        box-shadow: 0 2px 5px rgba(0,0,0,.08);

        overflow: hidden;

        border-left: 5px solid #f0ad4e;

    }


    .standby-card:last-child {

        margin-bottom: 0;

    }


    .standby-card-header {

        display: flex;

        justify-content: space-between;

        align-items: center;

        padding: 12px 15px;

        background: linear-gradient(
            to bottom,
            #f8f8f8 0%,
            #eeeeee 100%
        );

        border-bottom: 1px solid #dddddd;

    }


    .standby-card-title {

        font-size: 16px;

        font-weight: 700;

        color: #333333;

    }


    .standby-card-title i {

        color: #ed4b3b;

        margin-right: 5px;

    }


    .standby-card-body {

        padding: 18px;

    }


    .standby-info {

        min-height: 60px;

        border-right: 1px solid #eeeeee;

    }


    .standby-info-label {

        display: block;

        font-size: 11px;

        color: #888888;

        text-transform: uppercase;

        font-weight: 600;

        margin-bottom: 5px;

    }


    .standby-info-value {

        display: block;

        font-size: 15px;

        font-weight: 600;

        color: #333333;

    }


    .standby-tiempo-activo {

        color: #d9534f;

    }


    .standby-card-action {

        text-align: right;

        padding-top: 15px;

    }


    /* ============================================================
       ESTADOS
    ============================================================ */

    .badge-standby {

        display: inline-block;

        padding: 5px 9px;

        border-radius: 3px;

        font-size: 11px;

        font-weight: 700;

        color: #ffffff;

        text-transform: uppercase;

    }


    .badge-standby-en-curso {

        background: #f0ad4e;

    }


    .badge-standby-finalizado {

        background: #5cb85c;

    }


    /* ============================================================
       TABLA
    ============================================================ */

    .standby-table {

        margin-bottom: 0;

        font-size: 12px;

    }


    .standby-table thead th {

        background: #f5f5f5;

        color: #444444;

        border-bottom: 2px solid #dddddd;

        font-size: 11px;

        text-transform: uppercase;

        white-space: nowrap;

        vertical-align: middle;

    }


    .standby-table tbody td {

        vertical-align: middle;

        border-top: 1px solid #eeeeee;

    }


    .standby-table tbody tr:hover {

        background: #fafafa;

    }


    .table-estado {

        white-space: nowrap;

    }


    /* ============================================================
       VACÍO
    ============================================================ */

    .standby-empty {

        padding: 35px;

        text-align: center;

        color: #777777;

    }


    .standby-empty i {

        display: block;

        font-size: 32px;

        margin-bottom: 10px;

        color: #cccccc;

    }


    /* ============================================================
       FOOTER
    ============================================================ */

    .standby-footer {

        display: flex;

        justify-content: space-between;

        align-items: center;

        padding: 10px 5px;

        font-size: 11px;

        color: #888888;

    }


    .standby-footer i {

        color: #ed4b3b;

        margin-right: 4px;

    }


    /* ============================================================
       PANTALLA COMPLETA
    ============================================================ */

    .standby-dashboard:fullscreen {

        width: 100%;

        height: 100vh;

        overflow-y: auto;

        background: #f5f5f5;

        padding: 20px;

    }


    .standby-dashboard:-webkit-full-screen {

        width: 100%;

        height: 100vh;

        overflow-y: auto;

        background: #f5f5f5;

        padding: 20px;

    }


    /* ============================================================
       RESPONSIVE
    ============================================================ */

    @media (max-width: 1200px) {

        .standby-kpi-row > div {

            flex: 0 0 20%;

            max-width: 20%;

        }

    }


    @media (max-width: 991px) {

        .standby-header {

            display: block;

        }


        .standby-header-right {

            text-align: left;

            margin-top: 12px;

            padding-top: 10px;

            border-top: 1px solid #eeeeee;

        }


        .standby-kpi-row > div {

            flex: 0 0 25%;

            max-width: 25%;

        }


        .standby-info {

            border-right: none;

            border-bottom: 1px solid #eeeeee;

            margin-bottom: 12px;

            padding-bottom: 12px;

        }


        .standby-card-action {

            text-align: left;

        }

    }


    @media (max-width: 767px) {

        .standby-kpi-row > div {

            flex: 0 0 50%;

            max-width: 50%;

        }


        .standby-title {

            font-size: 20px;

        }


        .standby-clock {

            font-size: 18px;

        }


        .standby-kpi-value {

            font-size: 28px;

        }


        .standby-kpi-title {

            font-size: 11px;

        }


        .standby-footer {

            display: block;

        }


        .standby-footer > div {

            margin-bottom: 5px;

        }

    }

</style>

@endpush



{{-- ================================================================
     JAVASCRIPT
================================================================ --}}

@push('scripts')

<script>

$(document).ready(function () {


    /* ============================================================
       RELOJ
    ============================================================ */

    function actualizarRelojStandby() {

        let ahora = new Date();

        let horas = String(
            ahora.getHours()
        ).padStart(2, '0');

        let minutos = String(
            ahora.getMinutes()
        ).padStart(2, '0');

        let segundos = String(
            ahora.getSeconds()
        ).padStart(2, '0');

        $('#hora-standby').text(
            horas + ':' + minutos + ':' + segundos
        );


        let fecha =
            ahora.getFullYear() +
            '-' +
            String(
                ahora.getMonth() + 1
            ).padStart(2, '0') +
            '-' +
            String(
                ahora.getDate()
            ).padStart(2, '0');

        $('#fecha-standby').text(fecha);


        $('#ultima-actualizacion-standby').text(
            horas + ':' + minutos + ':' + segundos
        );

    }


    actualizarRelojStandby();


    setInterval(
        actualizarRelojStandby,
        1000
    );


    /* ============================================================
       ACTUALIZACIÓN AUTOMÁTICA
    ============================================================ */

    setInterval(function () {

        location.reload();

    }, 30000);



    /* ============================================================
       PANTALLA COMPLETA
    ============================================================ */

    $(document).on(
        'click',
        '#btn-pantalla-completa-standby',
        function () {

            let monitor =
                document.querySelector(
                    '.standby-dashboard'
                );


            if (!monitor) {

                return;

            }


            if (!document.fullscreenElement) {

                if (monitor.requestFullscreen) {

                    monitor.requestFullscreen();

                }
                else if (
                    monitor.webkitRequestFullscreen
                ) {

                    monitor.webkitRequestFullscreen();

                }

            }
            else {

                if (document.exitFullscreen) {

                    document.exitFullscreen();

                }
                else if (
                    document.webkitExitFullscreen
                ) {

                    document.webkitExitFullscreen();

                }

            }

        }
    );



    /* ============================================================
       CAMBIAR ICONO PANTALLA COMPLETA
    ============================================================ */

    $(document).on(
        'fullscreenchange webkitfullscreenchange',
        function () {

            let boton =
                $('#btn-pantalla-completa-standby');


            if (!boton.length) {

                return;

            }


            if (document.fullscreenElement) {

                boton.attr(
                    'title',
                    'Salir de pantalla completa'
                );


                boton.find('i')
                    .removeClass('fa-expand')
                    .addClass('fa-compress');

            }
            else {

                boton.attr(
                    'title',
                    'Pantalla completa'
                );


                boton.find('i')
                    .removeClass('fa-compress')
                    .addClass('fa-expand');

            }

        }
    );



    /* ============================================================
       FINALIZAR STANDBY
    ============================================================ */

    $(document).on(
        'click',
        '.btn-finalizar-standby',
        function () {

            const boton =
                $(this);

            const id =
                boton.data('id');


            if (
                !confirm(
                    '¿Desea finalizar este tiempo de Standby?'
                )
            ) {

                return;

            }


            boton.prop(
                'disabled',
                true
            );


            boton.html(`
                <i class="fas fa-spinner fa-spin"></i>
                Finalizando...
            `);


            $.ajax({

                type:
                    'POST',

                url:
                    '{{ route($route . ".monitor.finalizar", ":id") }}'
                    .replace(':id', id),

                data: {

                    _token:
                        '{{ csrf_token() }}'

                },


                success: function (respuesta) {

                    if (respuesta.ok) {

                        alert(
                            respuesta.message
                        );


                        location.reload();

                    }
                    else {

                        alert(
                            respuesta.message ||
                            'No fue posible finalizar el Standby.'
                        );


                        boton.prop(
                            'disabled',
                            false
                        );


                        boton.html(`
                            <i class="fas fa-check"></i>
                            Finalizar
                        `);

                    }

                },


                error: function (xhr) {

                    let mensaje =
                        'No fue posible finalizar el Standby.';


                    if (
                        xhr.responseJSON &&
                        xhr.responseJSON.message
                    ) {

                        mensaje =
                            xhr.responseJSON.message;

                    }


                    alert(mensaje);


                    boton.prop(
                        'disabled',
                        false
                    );


                    boton.html(`
                        <i class="fas fa-check"></i>
                        Finalizar
                    `);

                }

            });

        }
    );

});

</script>

@endpush