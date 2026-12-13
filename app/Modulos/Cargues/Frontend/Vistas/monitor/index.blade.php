@extends('nucleo.layouts.menu')

@section('title', '/ Monitor de Cargues')

@section('page_heading')
    <div class="row">
        <span id="titulo">Monitor Operativo de Cargues</span>

        <span id="btns-top" class="pull-right">
            

            <a class="btn btn-default"
               href="{{ url()->previous() }}"
               data-tooltip="tooltip"
               title="Regresar">
                <i class="fas fa-arrow-left"></i>
            </a>

        </span>
    </div>
@endsection

@section('section')

<div class="container-fluid monitor-dashboard">


    {{-- ============================================================
         ENCABEZADO
    ============================================================= --}}
    <div class="monitor-header">

        <div class="monitor-header-left">

            <div class="monitor-title">
                <i class="fas fa-truck-loading"></i>
                Monitor Operativo de Cargues
            </div>

            <div class="monitor-subtitle">
                Seguimiento operativo de los cargues del día
            </div>

        </div>

        <div class="monitor-header-right">

    <div class="monitor-date">
        <i class="fas fa-calendar-alt"></i>
        <span id="fecha-monitor">--</span>
    </div>

    <div class="monitor-clock">
        <i class="fas fa-clock"></i>
        <span id="hora-monitor">--:--:--</span>
    </div>

    <div class="monitor-refresh">
        <i class="fas fa-sync-alt"></i>
        Actualización automática cada 30 segundos
    </div>

    <div class="monitor-fullscreen-button">

        <button type="button"
                id="btn-pantalla-completa"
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
    <div class="row kpi-row">

        {{-- Total --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-total">

                <div class="kpi-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Total cargues
                    </div>

                    <div class="kpi-value" id="total-cargues">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- Pendientes --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-pendiente">

                <div class="kpi-icon">
                    <i class="fas fa-hourglass-start"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Pendientes
                    </div>

                    <div class="kpi-value" id="cargues-pendientes">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- En cargue --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-cargue">

                <div class="kpi-icon">
                    <i class="fas fa-truck"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        En cargue
                    </div>

                    <div class="kpi-value" id="cargues-en-cargue">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- Finalizados --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-finalizado">

                <div class="kpi-icon">
                    <i class="fas fa-check-circle"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Finalizados
                    </div>

                    <div class="kpi-value" id="cargues-finalizados">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- Faltantes --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-faltantes">

                <div class="kpi-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Bultos faltantes
                    </div>

                    <div class="kpi-value" id="bultos-faltantes">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- Sobrantes --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-sobrantes">

                <div class="kpi-icon">
                    <i class="fas fa-boxes"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Bultos sobrantes
                    </div>

                    <div class="kpi-value" id="bultos-sobrantes">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- Auxiliares --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-auxiliares">

                <div class="kpi-icon">
                    <i class="fas fa-users"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Auxiliares
                    </div>

                    <div class="kpi-value" id="total-auxiliares">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- PAUSAS --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-pausas">

                <div class="kpi-icon">
                    <i class="fas fa-pause-circle"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Pausas
                    </div>

                    <div class="kpi-value" id="total-pausas">
                        0
                    </div>

                </div>

            </div>
        </div>


        {{-- MINUTOS PAUSADOS --}}
        <div class="col-md-2 col-sm-4 col-xs-6">
            <div class="kpi-card bg-kpi-minutos-pausados">

                <div class="kpi-icon">
                    <i class="fas fa-stopwatch"></i>
                </div>

                <div class="kpi-content">

                    <div class="kpi-title">
                        Minutos pausados
                    </div>

                    <div class="kpi-value" id="total-minutos-pausados">
                        0
                    </div>

                </div>

            </div>
        </div>

    </div>
<div id="panel-alertas-asistencia" style="display:none; margin-bottom:20px;">

    <div class="alert alert-danger"
         style="margin-bottom:0; border-left:5px solid #a94442;">

        <h4 style="margin-top:0;">
            <i class="fas fa-exclamation-triangle"></i>
            ALERTA DE EXCESO DE JORNADA
        </h4>

        <div id="lista-alertas-asistencia"></div>

    </div>

</div>

    {{-- ============================================================
         ESTADO OPERATIVO
    ============================================================= --}}
    <div class="monitor-panel">

        <div class="monitor-panel-header">

            <div>
                <i class="fas fa-tasks"></i>
                Estado operativo de cargues
            </div>

            <div class="monitor-panel-date">
                <span id="estado-resumen">
                    Información del día
                </span>
            </div>

        </div>

        <div class="monitor-panel-body">

            <div id="monitor-cargues">

                <div class="monitor-loading">

                    <i class="fas fa-spinner fa-spin"></i>

                    <span>
                        Cargando información...
                    </span>

                </div>

            </div>

        </div>

    </div>


    {{-- ============================================================
         TABLA RESUMEN
    ============================================================= --}}
    <div class="monitor-panel">

        <div class="monitor-panel-header">

            <div>
                <i class="fas fa-table"></i>
                Resumen de cargues del día
            </div>

        </div>

        <div class="monitor-panel-body table-responsive">

            <table class="table table-hover monitor-table">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Vehículo</th>
                        <th>Responsable</th>
                        <th>Muelle</th>
                        <th>Pactados</th>
                        <th>Reales</th>
                        <th>Faltantes</th>
                        <th>Sobrantes</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Duración</th>
                        <th>Pausas</th>
                        <th>Tiempo pausado</th>
                        <th>Tiempo efectivo</th>
                        <th>Estado</th>
                    </tr>

                </thead>

                <tbody id="tabla-cargues-body">

                    <tr>

                        <td colspan="15"
                            class="text-center text-muted">

                            Cargando información...

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>


    {{-- ============================================================
         PIE
    ============================================================= --}}
    <div class="monitor-footer">

        <div>

            <i class="fas fa-info-circle"></i>

            Monitor operativo de cargues

        </div>

        <div>

            Última actualización:

            <strong id="ultima-actualizacion">
                --:--:--
            </strong>

        </div>

    </div>


 {{-- ============================================================
         MODAL TRANSFERENCIA AUXILIAR
    ============================================================= --}}

    <div class="modal fade modal-transferencia"
         id="modalTransferenciaAuxiliar"
         tabindex="-1"
         role="dialog"
         aria-hidden="true">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header">

                    <button type="button"
                            class="close"
                            data-dismiss="modal"
                            aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>

                    <h4 class="modal-title">
                        <i class="fas fa-exchange-alt"></i>
                        Transferir auxiliar
                    </h4>

                </div>


                <div class="modal-body">

                    <div class="transferencia-info">

                        <div>
                            <strong>Auxiliar:</strong>

                            <span id="transferencia-auxiliar-nombre">
                                --
                            </span>
                        </div>

                        <div style="margin-top: 5px;">

                            <strong>Cargue actual:</strong>

                            <span id="transferencia-cargue-origen">
                                --
                            </span>

                        </div>

                    </div>


                    <div class="form-group">

                        <label for="transferencia-cargue-destino">

                            Cargue destino

                            <span class="transferencia-required">
                                *
                            </span>

                        </label>

                        <select class="form-control"
                                id="transferencia-cargue-destino">

                            <option value="">
                                Seleccione el cargue destino
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="transferencia-justificacion">

                            Justificación

                            <span class="transferencia-required">
                                *
                            </span>

                        </label>

                        <textarea class="form-control"
                                  id="transferencia-justificacion"
                                  rows="4"
                                  maxlength="300"
                                  placeholder="Ingrese la razón de la transferencia"></textarea>

                        <small class="text-muted">
                            Máximo 300 caracteres.
                        </small>

                    </div>


                    <div id="transferencia-mensaje"
                         style="display:none;">
                    </div>

                </div>


                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-default"
                            data-dismiss="modal">

                        Cancelar

                    </button>

                    <button type="button"
                            class="btn btn-primary"
                            id="btn-confirmar-transferencia">

                        <i class="fas fa-exchange-alt"></i>

                        Confirmar transferencia

                    </button>

                </div>

            </div>

        </div>

    </div>


</div>
{{-- =============================================================
     MODAL PAUSAR CARGUE
============================================================= --}}

<div class="modal fade modal-pausa"
     id="modalPausarCargue"
     tabindex="-1"
     role="dialog"
     aria-hidden="true">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header">

                <button type="button"
                        class="close"
                        data-dismiss="modal"
                        aria-label="Cerrar">

                    <span aria-hidden="true">
                        &times;
                    </span>

                </button>

                <h4 class="modal-title">

                    <i class="fas fa-pause-circle"></i>

                    Pausar cargue

                </h4>

            </div>


            <div class="modal-body">

                <div class="pausa-info">

                    <strong>
                        Cargue:
                    </strong>

                    <span id="pausa-cargue-id">
                        --
                    </span>

                </div>


                <div class="form-group">

                    <label for="pausa-causa">

                        Causa del tiempo muerto o tiempo Stand By

                        <span class="pausa-required">
                            *
                        </span>

                    </label>

                    <select class="form-control"
                            id="pausa-causa">

                        <option value="">
                            Seleccione una causa
                        </option>

                        <optgroup label="Causa del tiempo muerto">

                            <option value="Reproceso en cargue">
                                Reproceso en cargue
                            </option>

                            <option value="Falla mecánica equipos">
                                Falla mecánica equipos
                            </option>

                            <option value="Problema en báscula">
                                Problema en báscula
                            </option>

                            <option value="Problema logístico">
                                Problema logístico
                            </option>

                            <option value="Espera de vehículo">
                                Espera de vehículo
                            </option>

                            <option value="Descanso programado Sanimax">
                                Descanso programado Sanimax
                            </option>

                            <option value="Otro">
                                Otro
                            </option>

                        </optgroup>

                        <optgroup label="Tiempo Stand By">

                            <option value="Clima (lluvia)">
                                Clima (lluvia)
                            </option>

                            <option value="Disponibilidad de equipos">
                                Disponibilidad de equipos
                            </option>

                            <option value="Falla de Programación">
                                Falla de Programación
                            </option>

                            <option value="Daño Locativo">
                                Daño Locativo
                            </option>

                            <option value="Otro">
                                Otro
                            </option>

                        </optgroup>

                    </select>

                </div>


                <div class="form-group">

                    <label for="pausa-observaciones">

                        Observaciones

                    </label>

                    <textarea class="form-control"
                              id="pausa-observaciones"
                              rows="4"
                              maxlength="300"
                              placeholder="Observaciones de la pausa"></textarea>

                    <small class="text-muted">
                        Máximo 300 caracteres.
                    </small>

                </div>


                <div id="pausa-mensaje"
                     style="display:none;">
                </div>

            </div>


            <div class="modal-footer">

                <button type="button"
                        class="btn btn-default"
                        data-dismiss="modal">

                    Cancelar

                </button>

                <button type="button"
                        class="btn btn-warning"
                        id="btn-confirmar-pausa">

                    <i class="fas fa-pause"></i>

                    Confirmar pausa

                </button>

            </div>

        </div>

    </div>

</div>
@endsection



{{-- ================================================================
     ESTILOS
================================================================ --}}
@push('head')

<style>

    .monitor-dashboard {
        padding-bottom: 40px;
    }


    /* ============================================================
       ENCABEZADO
    ============================================================ */

    .monitor-header {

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

    .monitor-header-left {
        min-width: 0;
    }

    .monitor-title {

        font-size: 24px;
        font-weight: 600;
        color: #333333;

    }

    .monitor-title i {

        color: #ed4b3b;
        margin-right: 8px;

    }

    .monitor-subtitle {

        margin-top: 5px;
        font-size: 13px;
        color: #777777;

    }

    .monitor-header-right {

        text-align: right;

    }

    .monitor-date {

        font-size: 15px;
        font-weight: 600;
        color: #444444;
        margin-bottom: 4px;

    }

    .monitor-date i {

        margin-right: 5px;
        color: #ed4b3b;

    }

    .monitor-clock {

        font-size: 22px;
        font-weight: 700;
        color: #333333;

    }

    .monitor-clock i {

        color: #ed4b3b;
        margin-right: 5px;

    }

    .monitor-refresh {

        font-size: 11px;
        color: #888888;
        margin-top: 3px;

    }

    .monitor-refresh i {

        margin-right: 3px;

    }

/* ============================================================
   PAUSAS DE CARGUE
============================================================ */

.btn-pausar-cargue,
.btn-reanudar-cargue {
    margin-right: 5px;
    margin-bottom: 5px;
}

.btn-pausar-cargue {
    background: #f0ad4e;
    border-color: #eea236;
    color: #ffffff;
}

.btn-pausar-cargue:hover {
    background: #ec971f;
    border-color: #d58512;
    color: #ffffff;
}

.btn-reanudar-cargue {
    background: #5cb85c;
    border-color: #4cae4c;
    color: #ffffff;
}

.btn-reanudar-cargue:hover {
    background: #449d44;
    border-color: #398439;
    color: #ffffff;
}

.cargue-card-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-finalizar-cargue {
    background: #337ab7;
    border-color: #2e6da4;
    color: #ffffff;
}

.btn-finalizar-cargue:hover {
    background: #286090;
    border-color: #204d74;
    color: #ffffff;
}

.badge-pausado {
    background: #d9534f;
}

.cargue-card-pausado {
    border-left: 5px solid #d9534f;
}

.pausa-activa-box {
    margin-top: 10px;
    padding: 10px 12px;
    background: #f2dede;
    border: 1px solid #ebccd1;
    border-radius: 4px;
    color: #a94442;
}

.pausa-activa-box strong {
    color: #843534;
}

.pausa-required {
    color: #d9534f;
}

.pausa-info {
    background: #f8f8f8;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 12px;
    margin-bottom: 15px;
}

.modal-pausa .modal-header {
    background: #f5f5f5;
    border-bottom: 1px solid #ddd;
}

.modal-pausa .modal-title {
    font-weight: 600;
}
    /* ============================================================
       KPI
    ============================================================ */

    .kpi-row {

        margin-bottom: 20px;

        display: flex;
        flex-wrap: wrap;

    }

    .kpi-row > div {

        flex: 0 0 11.111111%;
        max-width: 11.111111%;

        margin-bottom: 15px;

    }

    .kpi-card {

        position: relative;

        min-height: 120px;

        border-radius: 5px;

        overflow: hidden;

        box-shadow: 0 2px 6px rgba(0,0,0,.12);

        transition: all .2s ease;

    }

    .kpi-card:hover {

        transform: translateY(-2px);

        box-shadow: 0 4px 10px rgba(0,0,0,.18);

    }

    .kpi-icon {

        position: absolute;

        right: 15px;
        top: 15px;

        font-size: 34px;

        opacity: .22;

    }

    .kpi-content {

        padding: 16px;

    }

    .kpi-title {

        font-size: 12px;

        font-weight: 600;

        text-transform: uppercase;

        letter-spacing: .2px;

    }

    .kpi-value {

        margin-top: 10px;

        font-size: 32px;

        line-height: 1;

        font-weight: 700;

    }


    /* ============================================================
       COLORES KPI
    ============================================================ */

    .bg-kpi-total {

        background: #337ab7;
        color: #ffffff;

    }

    .bg-kpi-pendiente {

        background: #f0ad4e;
        color: #ffffff;

    }

    .bg-kpi-cargue {

        background: #5cb85c;
        color: #ffffff;

    }

    .bg-kpi-finalizado {

        background: #337ab7;
        color: #ffffff;

    }

    .bg-kpi-faltantes {

        background: #f5e6b3;
        color: #6b5b24;

    }

    .bg-kpi-sobrantes {

        background: #f0ad4e;
        color: #ffffff;

    }

    .bg-kpi-auxiliares {

        background: #5bc0de;
        color: #ffffff;

    }

    .bg-kpi-pausas {

        background: #777777;
        color: #ffffff;

    }

    .bg-kpi-minutos-pausados {

        background: #d9534f;
        color: #ffffff;

    }


    /* ============================================================
       PANEL
    ============================================================ */

    .monitor-panel {

        background: #ffffff;

        border: 1px solid #dddddd;

        border-radius: 4px;

        margin-bottom: 20px;

        box-shadow: 0 2px 5px rgba(0,0,0,.08);

    }

    .monitor-panel-header {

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

    .monitor-panel-header i {

        color: #ed4b3b;

        margin-right: 6px;

    }

    .monitor-panel-date {

        font-size: 12px;

        font-weight: normal;

        color: #777777;

    }

    .monitor-panel-body {

        padding: 15px;

    }


    /* ============================================================
       LOADING
    ============================================================ */

    .monitor-loading {

        padding: 35px;

        text-align: center;

        color: #777777;

        font-size: 14px;

    }

    .monitor-loading i {

        margin-right: 7px;

        color: #ed4b3b;

    }


    /* ============================================================
       TARJETAS CARGUE
    ============================================================ */

    .cargue-card {

        background: #ffffff;

        border: 1px solid #dddddd;

        border-radius: 4px;

        margin-bottom: 15px;

        box-shadow: 0 2px 5px rgba(0,0,0,.08);

        overflow: hidden;

    }

    .cargue-card:last-child {

        margin-bottom: 0;

    }

    .cargue-card-header {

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

    .cargue-card-title {

        font-size: 16px;

        font-weight: 700;

        color: #333333;

    }

    .cargue-card-title i {

        color: #ed4b3b;

        margin-right: 5px;

    }

    .cargue-card-body {

        padding: 18px;

    }

    .cargue-info {

        min-height: 65px;

        border-right: 1px solid #eeeeee;

    }

    .cargue-info:last-child {

        border-right: none;

    }

    .cargue-info-label {

        display: block;

        font-size: 11px;

        color: #888888;

        text-transform: uppercase;

        font-weight: 600;

        margin-bottom: 5px;

    }

    .cargue-info-value {

        display: block;

        font-size: 15px;

        font-weight: 600;

        color: #333333;

    }

    .cargue-divider {

        border: 0;

        border-top: 1px solid #eeeeee;

        margin: 16px 0;

    }


    /* ============================================================
       PAUSAS
    ============================================================ */

    .pausas-section {

        margin-top: 5px;

    }

    .pausas-title {

        font-size: 13px;

        font-weight: 700;

        color: #444444;

        margin-bottom: 8px;

    }

    .pausas-title i {

        color: #d9534f;

        margin-right: 5px;

    }

    .pausa-activa {

        color: #d9534f;

        font-weight: 700;

    }

    .pausa-normal {

        color: #333333;

    }


    /* ============================================================
       ESTADOS
    ============================================================ */

    .badge-estado {

        display: inline-block;

        padding: 5px 9px;

        border-radius: 3px;

        font-size: 11px;

        font-weight: 700;

        color: #ffffff;

        text-transform: uppercase;

    }

    .badge-pendiente {

        background: #f0ad4e;

    }

    .badge-en-cargue {

        background: #5cb85c;

    }

    .badge-finalizado {

        background: #337ab7;

    }


    /* ============================================================
       DURACIÓN
    ============================================================ */

    .duracion-normal {

        color: #333333;

    }

    .duracion-alerta {

        color: #d9534f;

        font-weight: 700;

    }


    /* ============================================================
       AUXILIARES
    ============================================================ */

    .auxiliares-section {

        margin-top: 5px;

    }

    .auxiliares-title {

        font-size: 13px;

        font-weight: 700;

        color: #444444;

        margin-bottom: 8px;

    }

    .auxiliares-title i {

        color: #5bc0de;

        margin-right: 5px;

    }

    .auxiliares-list {

        margin: 0;
        padding-left: 20px;

    }

    .auxiliares-list li {

        margin-bottom: 5px;
        font-size: 13px;

    }

    .auxiliar-estado {

        margin-left: 5px;

    }

/* ============================================================
   TRANSFERENCIA DE AUXILIARES
============================================================ */

.auxiliar-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}

.auxiliar-info {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px;
}

.btn-transferir-auxiliar {
    padding: 3px 8px;
    font-size: 11px;
}

.modal-transferencia .modal-header {
    background: #f5f5f5;
    border-bottom: 1px solid #ddd;
}

.modal-transferencia .modal-title {
    font-weight: 600;
}

.transferencia-info {
    background: #f8f8f8;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 12px;
    margin-bottom: 15px;
}

.transferencia-info strong {
    color: #333;
}

.transferencia-required {
    color: #d9534f;
}

    /* ============================================================
       TABLA
    ============================================================ */

    .monitor-table {

        margin-bottom: 0;

        font-size: 12px;

    }

    .monitor-table thead th {

        background: #f5f5f5;

        color: #444444;

        border-bottom: 2px solid #dddddd;

        font-size: 11px;

        text-transform: uppercase;

        white-space: nowrap;

        vertical-align: middle;

    }

    .monitor-table tbody td {

        vertical-align: middle;

        border-top: 1px solid #eeeeee;

    }

    .monitor-table tbody tr:hover {

        background: #fafafa;

    }

    .table-estado {

        white-space: nowrap;

    }


    /* ============================================================
       MENSAJES
    ============================================================ */

    .monitor-empty {

        padding: 35px;

        text-align: center;

        color: #777777;

    }

    .monitor-empty i {

        display: block;

        font-size: 32px;

        margin-bottom: 10px;

        color: #cccccc;

    }


    /* ============================================================
       FOOTER
    ============================================================ */

    .monitor-footer {

        display: flex;

        justify-content: space-between;

        align-items: center;

        padding: 10px 5px;

        font-size: 11px;

        color: #888888;

    }

    .monitor-footer i {

        color: #ed4b3b;

        margin-right: 4px;

    }


    /* ============================================================
       RESPONSIVE
    ============================================================ */

    @media (max-width: 1200px) {

        .kpi-row > div {

            flex: 0 0 20%;
            max-width: 20%;

        }

    }


    @media (max-width: 991px) {

        .kpi-row > div {

            flex: 0 0 25%;
            max-width: 25%;

        }

        .monitor-header {

            display: block;

        }

        .monitor-header-right {

            text-align: left;

            margin-top: 12px;

            padding-top: 10px;

            border-top: 1px solid #eeeeee;

        }

        .cargue-info {

            border-right: none;

            border-bottom: 1px solid #eeeeee;

            margin-bottom: 12px;

            padding-bottom: 12px;

        }

        .cargue-info:last-child {

            border-bottom: none;

            margin-bottom: 0;

            padding-bottom: 0;

        }

    }


    @media (max-width: 767px) {

        .kpi-row > div {

            flex: 0 0 50%;
            max-width: 50%;

        }

        .monitor-title {

            font-size: 20px;

        }

        .monitor-clock {

            font-size: 18px;

        }

        .kpi-value {

            font-size: 28px;

        }

        .kpi-title {

            font-size: 11px;

        }

        .monitor-footer {

            display: block;

        }

        .monitor-footer > div {

            margin-bottom: 5px;

        }

    }

  /* ============================================================
   BOTÓN PANTALLA COMPLETA
============================================================ */

.monitor-fullscreen-button {
    margin-top: 8px;
    text-align: right;
}

#btn-pantalla-completa {
    margin-right: 0;
}


/* ============================================================
   PANTALLA COMPLETA
============================================================ */

.monitor-dashboard:fullscreen {
    width: 100%;
    height: 100vh;
    overflow-y: auto;
    background: #f5f5f5;
    padding: 20px;
}

.monitor-dashboard:-webkit-full-screen {
    width: 100%;
    height: 100vh;
    overflow-y: auto;
    background: #f5f5f5;
    padding: 20px;
}

</style>

{{-- ================================================================
     JAVASCRIPT
================================================================ --}}


@push('scripts')


<script>

/* ================================================================
   VARIABLES DEL MONITOR
================================================================ */

let monitorCarguesLocal = [];
let monitorUltimaConexion = null;
let monitorOffline = false;
 /* ================================================================
   PAUSAS DE CARGUE
================================================================ */

let pausaCargueSeleccionado = null;


/* ================================================================
   ABRIR MODAL PAUSA
================================================================ */

$(document).on(
    'click',
    '.btn-pausar-cargue',
    function () {

        let cargueId =
            $(this).data('cargue-id');

        /*
         * Por ahora las operaciones de pausa se hacen
         * con conexión al servidor.
         *
         * La sincronización offline la retomamos
         * después, como acordamos.
         */
        if (
            !navigator.onLine ||
            monitorOffline
        ) {

            alert(
                'No hay conexión. La pausa se habilitará para operación offline en la siguiente fase de sincronización.'
            );

            return;
        }

        pausaCargueSeleccionado =
            Number(cargueId);

        $('#pausa-cargue-id').text(
            '#' + cargueId
        );

        $('#pausa-causa').val('');

        $('#pausa-observaciones').val('');

        $('#pausa-mensaje')
            .hide()
            .html('');

        $('#modalPausarCargue')
            .modal('show');
    }
);
/* ================================================================
   CONFIRMAR PAUSA
================================================================ */

$(document).on(
    'click',
    '#btn-confirmar-pausa',
    function () {

        let causa =
            $('#pausa-causa').val();

        let observaciones =
            $.trim(
                $('#pausa-observaciones').val()
            );

        if (!pausaCargueSeleccionado) {

            mostrarMensajePausa(
                'No se identificó el cargue.',
                'danger'
            );

            return;
        }

        if (!causa) {

            mostrarMensajePausa(
                'Debe seleccionar la causa del tiempo muerto.',
                'warning'
            );

            return;
        }

        let boton =
            $('#btn-confirmar-pausa');

        boton.prop(
            'disabled',
            true
        );

        boton.html(`
            <i class="fas fa-spinner fa-spin"></i>
            Pausando...
        `);

        $.ajax({

            url:
                "{{ route('gestion-operativa.control-cargues.pausas-cargues.pausar') }}",

            type:
                "POST",

            data: {

                _token:
                    "{{ csrf_token() }}",

                CARG_ID:
                    pausaCargueSeleccionado,

                CPAU_CAUSA:
                    causa,

                CPAU_OBSERVACIONES:
                    observaciones
            },

            success: function (response) {

                if (!response.ok) {

                    mostrarMensajePausa(
                        response.message ||
                        'No fue posible pausar el cargue.',
                        'danger'
                    );

                    return;
                }

                $('#modalPausarCargue')
                    .modal('hide');

                alert(
                    response.message ||
                    'Cargue pausado correctamente.'
                );

                cargarMonitor();
            },

            error: function (xhr) {

                let mensaje =
                    'No fue posible pausar el cargue.';

                if (
                    xhr.responseJSON &&
                    xhr.responseJSON.message
                ) {

                    mensaje =
                        xhr.responseJSON.message;
                }

                mostrarMensajePausa(
                    mensaje,
                    'danger'
                );
            },

            complete: function () {

                boton.prop(
                    'disabled',
                    false
                );

                boton.html(`
                    <i class="fas fa-pause"></i>
                    Confirmar pausa
                `);
            }

        });
    }
);
/* ================================================================
   REANUDAR CARGUE
================================================================ */

$(document).on(
    'click',
    '.btn-reanudar-cargue',
    function () {

        let cargueId =
            Number(
                $(this).data('cargue-id')
            );

        if (!navigator.onLine || monitorOffline) {

            alert(
                'No hay conexión. La reanudación se habilitará para operación offline en la siguiente fase de sincronización.'
            );

            return;
        }

        if (!cargueId) {

            alert(
                'No se identificó el cargue.'
            );

            return;
        }

        if (
            !confirm(
                '¿Desea reanudar el cargue #' +
                cargueId +
                '?'
            )
        ) {

            return;
        }

        $.ajax({

            url:
                "{{ route('gestion-operativa.control-cargues.pausas-cargues.reanudar') }}",

            type:
                "POST",

            data: {

                _token:
                    "{{ csrf_token() }}",

                CARG_ID:
                    cargueId
            },

            success: function (response) {

                if (!response.ok) {

                    alert(
                        response.message ||
                        'No fue posible reanudar el cargue.'
                    );

                    return;
                }

                alert(
                    response.message ||
                    'Cargue reanudado correctamente.'
                );

                cargarMonitor();
            },

            error: function (xhr) {

                let mensaje =
                    'No fue posible reanudar el cargue.';

                if (
                    xhr.responseJSON &&
                    xhr.responseJSON.message
                ) {

                    mensaje =
                        xhr.responseJSON.message;
                }

                alert(mensaje);
            }

        });
    }
);
/* ================================================================
   FINALIZAR CARGUE (desde el Monitor)
================================================================ */

$(document).on(
    'click',
    '.btn-finalizar-cargue',
    function () {

        let cargueId =
            Number(
                $(this).data('cargue-id')
            );

        if (!navigator.onLine || monitorOffline) {

            alert(
                'No hay conexión. Finalizar cargues desde el Monitor requiere conexión al servidor.'
            );

            return;
        }

        if (!cargueId) {

            alert(
                'No se identificó el cargue.'
            );

            return;
        }

        if (
            !confirm(
                '¿Desea finalizar el cargue #' +
                cargueId +
                '? Se registrará la hora actual como hora de fin.'
            )
        ) {

            return;
        }

        $.ajax({

            url:
                "{{ route('gestion-operativa.control-cargues.cargues.finalizar') }}",

            type:
                "POST",

            data: {

                _token:
                    "{{ csrf_token() }}",

                CARG_ID:
                    cargueId
            },

            success: function (response) {

                if (!response.ok) {

                    alert(
                        response.message ||
                        'No fue posible finalizar el cargue.'
                    );

                    return;
                }

                alert(
                    response.message ||
                    'Cargue finalizado correctamente.'
                );

                cargarMonitor();
            },

            error: function (xhr) {

                let mensaje =
                    'No fue posible finalizar el cargue.';

                if (
                    xhr.responseJSON &&
                    xhr.responseJSON.message
                ) {

                    mensaje =
                        xhr.responseJSON.message;
                }

                alert(mensaje);
            }

        });
    }
);

/* ================================================================
   MENSAJE PAUSA
================================================================ */

function mostrarMensajePausa(
    mensaje,
    tipo
) {

    $('#pausa-mensaje')

        .removeClass(
            'alert alert-danger alert-warning alert-success'
        )

        .addClass(
            'alert alert-' + tipo
        )

        .html(
            '<i class="fas fa-info-circle"></i> ' +
            escapeHtml(mensaje)
        )

        .show();
}

/* ================================================================
   COLA DE OPERACIONES OFFLINE
================================================================ */

const STORAGE_OPERACIONES_PENDIENTES =
    'sanimax_operaciones_pendientes';


/**
 * Obtener operaciones pendientes guardadas localmente.
 */
function obtenerOperacionesPendientes() {

    let datos = localStorage.getItem(
        STORAGE_OPERACIONES_PENDIENTES
    );

    if (!datos) {
        return [];
    }

    try {

        return JSON.parse(datos) || [];

    } catch (error) {

        console.error(
            'Error leyendo operaciones pendientes:',
            error
        );

        return [];
    }
}


/**
 * Guardar una operación pendiente.
 */
function guardarOperacionPendiente(
    metodo,
    url,
    datos,
    tipo
) {

    let operaciones =
        obtenerOperacionesPendientes();

    let operacion = {

        id:
            'op_' +
            Date.now() +
            '_' +
            Math.floor(Math.random() * 100000),

        tipo:
            tipo,

        metodo:
            metodo,

        url:
            url,

        datos:
            datos,

        fecha:
            new Date().toISOString(),

        estado:
            'PENDIENTE'

    };


    operaciones.push(operacion);


    localStorage.setItem(

        STORAGE_OPERACIONES_PENDIENTES,

        JSON.stringify(operaciones)

    );




    return operacion;
}


/**
 * Eliminar una operación después de sincronizarla.
 */
function eliminarOperacionPendiente(id) {

    let operaciones =
        obtenerOperacionesPendientes();


    operaciones =
        operaciones.filter(function (operacion) {

            return operacion.id !== id;

        });


    localStorage.setItem(

        STORAGE_OPERACIONES_PENDIENTES,

        JSON.stringify(operaciones)

    );
}


/**
 * Procesar automáticamente las operaciones
 * cuando vuelve la conexión.
 */
function procesarOperacionesPendientes() {

    if (!navigator.onLine) {

        return;

    }


    let operaciones =
        obtenerOperacionesPendientes();


    if (operaciones.length === 0) {


        return;

    }




    procesarSiguienteOperacion(
        operaciones
    );
}


/**
 * Procesar una operación a la vez.
 */
function procesarSiguienteOperacion(
    operaciones
) {

    if (
        !operaciones ||
        operaciones.length === 0
    ) {


        cargarMonitor();

        return;
    }


    if (!navigator.onLine) {

        return;
    }


    let operacion =
        operaciones[0];


    $.ajax({

        url:
            operacion.url,

        type:
            operacion.metodo,

        data:
            operacion.datos,

        cache:
            false,

        success: function (response) {

            /*
             * Si el servidor responde correctamente,
             * eliminamos la operación de la cola.
             */
            if (
                response &&
                response.ok
            ) {

                eliminarOperacionPendiente(
                    operacion.id
                );




                /*
                 * Procesamos la siguiente.
                 */
                let restantes =
                    obtenerOperacionesPendientes();


                procesarSiguienteOperacion(
                    restantes
                );

                return;
            }


            /*
             * El servidor respondió pero rechazó
             * la operación.
             *
             * La dejamos pendiente para no perderla.
             */
            console.warn(
                'Operación no aceptada por el servidor:',
                operacion
            );

        },

        error: function (xhr) {

            /*
             * Si falla la conexión,
             * conservamos la operación.
             */
            console.warn(
                'No fue posible sincronizar:',
                operacion,
                xhr
            );

        }

    });

}
/* ================================================================
   INICIO
================================================================ */

$(document).ready(function () {

    cargarMonitor();

    /*
     * Sincronización con servidor cada 30 segundos
     */
    setInterval(function () {

        cargarMonitor();

    }, 30000);


    /*
     * Actualización visual de cronómetros cada segundo
     */
    setInterval(function () {

        actualizarCronometrosLocales();

    }, 1000);

setInterval(function () {

        actualizarReloj();

    }, 1000);

    actualizarReloj();
    /*
     * Cuando vuelve la conexión
     */
    window.addEventListener('online', function () {

    monitorOffline = false;

    mostrarEstadoConexion();


    /*
     * Primero sincronizamos las operaciones
     * que quedaron pendientes.
     */
    procesarOperacionesPendientes();


    /*
     * Después actualizamos el monitor.
     */
    cargarMonitor();

});


    /*
     * Cuando se pierde la conexión
     */
    window.addEventListener('offline', function () {

        monitorOffline = true;

        mostrarEstadoConexion();

        cargarMonitorLocal();

    });

});


/* ================================================================
   CARGAR MONITOR
================================================================ */

function cargarMonitor() {

    $.ajax({

        url: "{{ route('gestion-operativa.control-cargues.monitor.data') }}",

        type: "GET",

        cache: false,

        success: function (response) {

            /*
             * Si el servidor responde pero indica error,
             * usamos la información local.
             */
            if (!response.ok) {

                monitorOffline = true;

                mostrarEstadoConexion();

                cargarMonitorLocal();

                return;

            }


            /*
             * Conexión correcta
             */
            monitorOffline = false;

            monitorUltimaConexion = new Date();

            monitorCarguesLocal =
                response.cargues || [];


            /*
             * Guardar información local
             */
            localStorage.setItem(

                'sanimax_monitor_cargues',

                JSON.stringify({

                    fecha:
                        new Date().toISOString(),

                    cargues:
                        monitorCarguesLocal,

                    alertas_asistencia:
                        response.alertas_asistencia || [],

                    total_pausas:
                        response.total_pausas || 0,

                    total_minutos_pausados:
                        response.total_minutos_pausados || 0,

                    fecha_monitor:
                        response.fecha || '--'

                })

            );


            mostrarEstadoConexion();


            /* ====================================================
               FECHA
            ==================================================== */

            $('#fecha-monitor').text(

                response.fecha || '--'

            );


            let cargues =
                response.cargues || [];


            let alertasAsistencia =
                response.alertas_asistencia || [];


            mostrarAlertasAsistencia(
                alertasAsistencia
            );


            /* ====================================================
               TOTAL CARGUES
            ==================================================== */

            $('#total-cargues').text(

                cargues.length

            );


            /* ====================================================
               CONTADORES
            ==================================================== */

            let pendientes = 0;

            let enCargue = 0;

            let finalizados = 0;

            let bultosFaltantes = 0;

            let bultosSobrantes = 0;

            let totalAuxiliares = 0;

            let totalPausas = Number(

                response.total_pausas || 0

            );

            let totalMinutosPausados = Number(

                response.total_minutos_pausados || 0

            );


            $.each(

                cargues,

                function (index, cargue) {

                    let estado = String(

                        cargue.ESTADO_OPERATIVO || ''

                    ).trim().toUpperCase();


                    if (estado === 'PENDIENTE') {

                        pendientes++;

                    }


                    if (estado === 'EN CARGUE') {

                        enCargue++;

                    }


                    if (estado === 'FINALIZADO') {

                        finalizados++;

                    }


                    bultosFaltantes += Number(

                        cargue.CARG_BULTOS_FALTANTES || 0

                    );


                    bultosSobrantes += Number(

                        cargue.CARG_BULTOS_SOBRANTES || 0

                    );


                    totalAuxiliares += Number(

                        cargue.TOTAL_AUXILIARES || 0

                    );

                }

            );


            /* ====================================================
               ACTUALIZAR KPI
            ==================================================== */

            $('#cargues-pendientes').text(

                pendientes

            );


            $('#cargues-en-cargue').text(

                enCargue

            );


            $('#cargues-finalizados').text(

                finalizados

            );


            $('#bultos-faltantes').text(

                bultosFaltantes

            );


            $('#bultos-sobrantes').text(

                bultosSobrantes

            );


            $('#total-auxiliares').text(

                totalAuxiliares

            );


            $('#total-pausas').text(

                totalPausas

            );


            $('#total-minutos-pausados').text(

                totalMinutosPausados

            );


            /* ====================================================
               RENDER
            ==================================================== */

            renderCargues(cargues);

            renderTablaCargues(cargues);


            /* ====================================================
               ÚLTIMA ACTUALIZACIÓN
            ==================================================== */

            $('#ultima-actualizacion').text(

                formatearHoraActual(
                    new Date()
                )

            );

        },


        error: function (xhr) {

            console.error(

                'Error monitor:',

                xhr

            );


            monitorOffline = true;

            mostrarEstadoConexion();

            cargarMonitorLocal();

        }

    });

}


/* ================================================================
   CARGAR DESDE ALMACENAMIENTO LOCAL
================================================================ */

function cargarMonitorLocal() {

    let datos = localStorage.getItem(

        'sanimax_monitor_cargues'

    );


    /*
     * Si nunca hemos tenido conexión,
     * no existe información local.
     */
    if (!datos) {

        mostrarErrorMonitor(

            'Sin conexión y no existe información almacenada localmente.'

        );

        return;

    }


    try {

        let informacion = JSON.parse(datos);


        monitorCarguesLocal =

            informacion.cargues || [];


        monitorOffline = true;


        /*
         * Recuperar fecha
         */
        $('#fecha-monitor').text(

            informacion.fecha_monitor || '--'

        );


        /*
         * Recuperar alertas
         */
        mostrarAlertasAsistencia(

            informacion.alertas_asistencia || []

        );


        /*
         * Actualizar indicadores
         */
        actualizarKpisLocales(

            monitorCarguesLocal,

            informacion.total_pausas || 0,

            informacion.total_minutos_pausados || 0

        );


        /*
         * Pintar información
         */
        renderCargues(

            monitorCarguesLocal

        );


        renderTablaCargues(

            monitorCarguesLocal

        );


        $('#ultima-actualizacion').text(

            'SIN CONEXIÓN'

        );


    } catch (error) {

        console.error(

            'Error leyendo almacenamiento local:',

            error

        );


        mostrarErrorMonitor(

            'No fue posible recuperar la información local.'

        );

    }

}


/* ================================================================
   ACTUALIZAR KPI LOCALES
================================================================ */

function actualizarKpisLocales(

    cargues,

    totalPausas,

    totalMinutosPausados

) {

    let pendientes = 0;

    let enCargue = 0;

    let finalizados = 0;

    let bultosFaltantes = 0;

    let bultosSobrantes = 0;

    let totalAuxiliares = 0;


    $.each(

        cargues,

        function (index, cargue) {

            let estado = String(

                cargue.ESTADO_OPERATIVO || ''

            ).trim().toUpperCase();


            if (estado === 'PENDIENTE') {

                pendientes++;

            }


            if (estado === 'EN CARGUE') {

                enCargue++;

            }


            if (estado === 'FINALIZADO') {

                finalizados++;

            }


            bultosFaltantes += Number(

                cargue.CARG_BULTOS_FALTANTES || 0

            );


            bultosSobrantes += Number(

                cargue.CARG_BULTOS_SOBRANTES || 0

            );


            totalAuxiliares += Number(

                cargue.TOTAL_AUXILIARES || 0

            );

        }

    );


    $('#total-cargues').text(

        cargues.length

    );


    $('#cargues-pendientes').text(

        pendientes

    );


    $('#cargues-en-cargue').text(

        enCargue

    );


    $('#cargues-finalizados').text(

        finalizados

    );


    $('#bultos-faltantes').text(

        bultosFaltantes

    );


    $('#bultos-sobrantes').text(

        bultosSobrantes

    );


    $('#total-auxiliares').text(

        totalAuxiliares

    );


    $('#total-pausas').text(

        Number(totalPausas || 0)

    );


    $('#total-minutos-pausados').text(

        Number(totalMinutosPausados || 0)

    );

}


/* ================================================================
   ESTADO DE CONEXIÓN
================================================================ */

function mostrarEstadoConexion() {

    let operacionesPendientes =
        obtenerOperacionesPendientes().length;


    if (monitorOffline) {

        let mensaje =
            '<i class="fas fa-wifi-slash"></i> ' +
            'Sin conexión — información local';


        if (operacionesPendientes > 0) {

            mensaje +=
                ' — ' +
                operacionesPendientes +
                ' operación(es) pendiente(s)';

        }


        $('.monitor-refresh').html(
            mensaje
        );

    } else {

        let mensaje =
            '<i class="fas fa-sync-alt"></i> ' +
            'Conectado — información sincronizada';


        if (operacionesPendientes > 0) {

            mensaje +=
                ' — sincronizando ' +
                operacionesPendientes +
                ' pendiente(s)';

        }


        $('.monitor-refresh').html(
            mensaje
        );

    }

}


/* ================================================================
   ACTUALIZAR CRONÓMETROS LOCALES
================================================================ */

function actualizarCronometrosLocales() {

    if (

        !monitorCarguesLocal ||

        monitorCarguesLocal.length === 0

    ) {

        return;

    }


    /*
     * Solo necesitamos volver a pintar cuando
     * hay cargues activos o información local.
     *
     * Esto permite que el cronómetro continúe
     * avanzando aunque no haya Internet.
     */
    renderCargues(

        monitorCarguesLocal

    );


    renderTablaCargues(

        monitorCarguesLocal

    );

}


/* ================================================================
   CALCULAR DURACIÓN DINÁMICA
================================================================ */

function calcularDuracion(

    inicio,

    fin

) {

    if (!inicio) {

        return '--';

    }


    let fechaInicio = convertirFecha(

        inicio

    );


    if (!fechaInicio) {

        return '--';

    }


    let fechaFin;


    /*
     * Si existe fin usamos el fin real.
     *
     * Si NO existe fin usamos la hora actual.
     *
     * Esto permite que el cronómetro continúe
     * mientras estamos sin conexión.
     */
    if (fin) {

        fechaFin = convertirFecha(

            fin

        );

    } else {

        fechaFin = new Date();

    }


    if (!fechaFin) {

        return '--';

    }


    let diferencia =

        fechaFin.getTime() -

        fechaInicio.getTime();


    if (diferencia < 0) {

        return '--';

    }


    let minutos = Math.floor(

        diferencia / 60000

    );


    if (minutos < 60) {

        return minutos + ' min';

    }


    let horas = Math.floor(

        minutos / 60

    );


    let minutosRestantes =

        minutos % 60;


    return horas +

        ' h ' +

        String(minutosRestantes).padStart(2, '0') +

        ' min';

}

/* ================================================================
   DURACIÓN PRECISA (con segundos)

   Igual que calcularDuracion(), pero sin redondear a minutos: se usa
   para "Duración Total" en la tarjeta del Monitor, para que se vea
   un tiempo real (horas, minutos Y segundos) en vez de un número de
   minutos redondeado.
================================================================ */

function calcularDuracionPrecisa(

    inicio,

    fin

) {

    if (!inicio) {

        return '--';

    }


    let fechaInicio = convertirFecha(

        inicio

    );


    if (!fechaInicio) {

        return '--';

    }


    let fechaFin;


    if (fin) {

        fechaFin = convertirFecha(

            fin

        );

    } else {

        fechaFin = new Date();

    }


    if (!fechaFin) {

        return '--';

    }


    let diferencia =

        fechaFin.getTime() -

        fechaInicio.getTime();


    if (diferencia < 0) {

        return '--';

    }


    let segundosTotales = Math.floor(

        diferencia / 1000

    );


    let horasP = Math.floor(

        segundosTotales / 3600

    );


    let minutosP = Math.floor(

        (segundosTotales % 3600) / 60

    );


    let segundosP =

        segundosTotales % 60;


    if (horasP > 0) {

        return horasP +

            ' h ' +

            String(minutosP).padStart(2, '0') +

            ' min ' +

            String(segundosP).padStart(2, '0') +

            ' seg';

    }


    if (minutosP > 0) {

        return minutosP +

            ' min ' +

            String(segundosP).padStart(2, '0') +

            ' seg';

    }


    return segundosP + ' seg';

}


/* ================================================================
   CONVERTIR FECHA
================================================================ */

function convertirFecha(valor) {

    if (!valor) {

        return null;

    }


    let texto = String(valor).trim();


    /*
     * Formato:
     * YYYY-MM-DD HH:mm:ss
     */
    texto = texto.replace(

        ' ',

        'T'

    );


    let fecha = new Date(texto);


    /*
     * Si el navegador no pudo interpretar
     * el formato, intentamos directamente.
     */
    if (isNaN(fecha.getTime())) {

        fecha = new Date(valor);

    }


    if (isNaN(fecha.getTime())) {

        return null;

    }


    return fecha;

}


/* ================================================================
   RENDER CARGUES
================================================================ */

function renderCargues(cargues) {

    let html = '';


    if (!cargues || cargues.length === 0) {

        html = `

            <div class="monitor-empty">

                <i class="fas fa-truck"></i>

                <strong>
                    No hay cargues registrados
                </strong>

                <div>
                    No existen cargues registrados para la fecha.
                </div>

            </div>

        `;


        $('#monitor-cargues').html(html);

        return;

    }


    $.each(

        cargues,

        function (index, cargue) {

            let estado = String(

                cargue.ESTADO_OPERATIVO || ''

            ).trim().toUpperCase();

            /*
 * Si existe una pausa activa,
 * el cargue debe mostrarse como PAUSADO.
 */
if (cargue.PAUSA_ACTIVA) {

    estado = 'PAUSADO';

}

            /* ====================================================
               ESTADO
            ==================================================== */

           let badgeClass =
    'badge-finalizado';

if (estado === 'PENDIENTE') {

    badgeClass =
        'badge-pendiente';

}
else if (estado === 'EN CARGUE') {

    badgeClass =
        'badge-en-cargue';

}

else if (estado === 'PAUSADO') {

    badgeClass =
        'badge-pausado';

}

else if (estado === 'FINALIZADO') {

    badgeClass =
        'badge-finalizado';


}

            /* ====================================================
               HORAS
            ==================================================== */

            let inicio = formatearHora(

                cargue.CARG_HORAINICIOCARGUE

            );


            let fin = formatearHora(

                cargue.CARG_HORAFINCARGUE

            );


            /* ====================================================
               TIEMPOS
            ==================================================== */

            /*
             * AQUÍ está el cambio importante:
             *
             * si el cargue todavía no tiene fin,
             * calculamos contra la hora actual.
             */
           let duracion;

if (
    cargue.PAUSA_ACTIVA &&
    cargue.PAUSA_FECHAHORAINICIO
) {

    /*
     * Cargue pausado:
     * congelamos el cronómetro en el inicio
     * de la pausa.
     */
    duracion =
        calcularDuracionPrecisa(
            cargue.CARG_HORAINICIOCARGUE,
            cargue.PAUSA_FECHAHORAINICIO
        );

}
else if (
    cargue.CARG_HORAINICIOCARGUE &&
    !cargue.CARG_HORAFINCARGUE
) {

    /*
     * Cargue activo:
     * continúa corriendo.
     */
    duracion =
        calcularDuracionPrecisa(
            cargue.CARG_HORAINICIOCARGUE,
            null
        );

}
else {

    /*
     * Cargue finalizado:
     * duración real con segundos, calculada contra
     * las horas de inicio/fin reales (no el valor
     * TIEMPO_TOTAL del backend, que viene redondeado
     * a minutos).
     */
    duracion =
        calcularDuracionPrecisa(
            cargue.CARG_HORAINICIOCARGUE,
            cargue.CARG_HORAFINCARGUE
        );

}


let tiempoPausado =

    formatearMinutos(

        cargue.MINUTOS_PAUSADOS

    );


let tiempoEfectivo =

    formatearMinutos(

        cargue.TIEMPO_EFECTIVO

    );


let totalPausas = Number(

    cargue.TOTAL_PAUSAS || 0

);

            /* ====================================================
   CONTROLES DEL CARGUE
==================================================== */

let controlesCargue = '';

/*
 * EN CARGUE
 * permite pausar.
 */
if (estado === 'EN CARGUE') {

    controlesCargue = `

        <button type="button"
                class="btn btn-sm btn-pausar-cargue"
                data-cargue-id="${Number(cargue.CARG_ID)}">

            <i class="fas fa-pause"></i>

            Pausar

        </button>

    `;
}


/*
 * PAUSADO
 * permite reanudar.
 */
if (estado === 'PAUSADO') {

    controlesCargue = `

        <button type="button"
                class="btn btn-sm btn-reanudar-cargue"
                data-cargue-id="${Number(cargue.CARG_ID)}">

            <i class="fas fa-play"></i>

            Reanudar

        </button>

    `;
}
let pausaActivaHtml = '';

if (cargue.PAUSA_ACTIVA) {

    let inicioPausa = formatearHora(
        cargue.PAUSA_FECHAHORAINICIO
    );

    let minutosPausa = Number(
        cargue.MINUTOS_PAUSA_ACTIVA || 0
    );

    pausaActivaHtml = `

        <div class="pausa-activa-box">

            <div>
                <strong>
                    <i class="fas fa-pause-circle"></i>
                    PAUSA ACTIVA
                </strong>
            </div>

            <div style="margin-top:5px;">

                <strong>
                    Causa:
                </strong>

                ${escapeHtml(
                    cargue.PAUSA_CAUSA || ''
                )}

            </div>

            <div>

                <strong>
                    Inicio:
                </strong>

                ${escapeHtml(
                    inicioPausa
                )}

            </div>

            <div>

                <strong>
                    Tiempo pausado:
                </strong>

                ${formatearMinutos(
                    minutosPausa
                )}

            </div>

        </div>

    `;
}

            /* ====================================================
               AUXILIARES
            ==================================================== */

            let auxiliaresHtml = '';


            if (

                cargue.AUXILIARES &&

                cargue.AUXILIARES.length > 0

            ) {

                auxiliaresHtml = `

                    <ul class="auxiliares-list">

                `;


                $.each(

                    cargue.AUXILIARES,

                    function (i, auxiliar) {

                        let estadoAuxiliar =

                            String(

                                auxiliar.CAUX_ESTADO || ''

                            ).trim().toUpperCase();


                        let botonTransferir = '';


                        if (

                            estadoAuxiliar === 'ACTIVO'

                        ) {

                            botonTransferir = `

                                <button type="button"
                                        class="btn btn-xs btn-default btn-transferir-auxiliar"
                                        data-caux-id="${Number(auxiliar.CAUX_ID)}"
                                        data-cargue-origen="${Number(cargue.CARG_ID)}"
                                        data-auxiliar-nombre="${escapeHtml(auxiliar.TERC_NOMBRE || '')}">

                                    <i class="fas fa-exchange-alt"></i>

                                    Transferir

                                </button>

                            `;

                        }


                        auxiliaresHtml += `

                            <li class="auxiliar-item">

                                <div class="auxiliar-info">

                                    <span>

                                        ${escapeHtml(

                                            auxiliar.TERC_NOMBRE || ''

                                        )}

                                    </span>


                                    <span class="label label-success auxiliar-estado">

                                        ${escapeHtml(

                                            auxiliar.CAUX_ESTADO || ''

                                        )}

                                    </span>

                                </div>


                                ${botonTransferir}

                            </li>

                        `;

                    }

                );


                auxiliaresHtml +=

                    '</ul>';

            }

            else {

                auxiliaresHtml = `

                    <span class="text-muted">

                        Sin auxiliares asignados

                    </span>

                `;

            }


            /* ====================================================
               TARJETA
            ==================================================== */

            html += `

                <div class="cargue-card">

                    <div class="cargue-card-header">

                        <div class="cargue-card-title">

                            <i class="fas fa-truck"></i>

                            Cargue #

                            ${escapeHtml(

                                cargue.CARG_ID

                            )}

                        </div>

                        <div class="cargue-card-header-right">

                        ${estado === 'EN CARGUE' ? `
                            <button type="button"
                                    class="btn btn-sm btn-finalizar-cargue"
                                    data-cargue-id="${Number(cargue.CARG_ID)}">

                                <i class="fas fa-flag-checkered"></i>

                                Finalizar cargue

                            </button>
                        ` : ''}

                        <span class="badge-estado ${badgeClass}">

                            ${escapeHtml(estado)}

                        </span>

                        </div>

                    </div>


                    <div class="cargue-card-body">


                        <div class="row">

                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Vehículo

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(

                                            cargue.VEHI_PLACA || ''

                                        )}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Responsable

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(

                                            cargue.TERC_NOMBRE || ''

                                        )}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Muelle

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(

                                            cargue.MUEL_NOMBRE || ''

                                        )}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Auxiliares

                                    </span>

                                    <span class="cargue-info-value">

                                        ${Number(

                                            cargue.TOTAL_AUXILIARES || 0

                                        )}

                                    </span>

                                </div>

                            </div>

                        </div>


                        <hr class="cargue-divider">


                        <div class="row">

                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Inicio del cargue

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(inicio)}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Fin del cargue

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(fin)}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Duración total

                                    </span>

                                    <span class="cargue-info-value duracion-normal">

                                        ${escapeHtml(duracion)}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Tiempo efectivo

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(tiempoEfectivo)}

                                    </span>

                                </div>

                            </div>

                        </div>


                        <hr class="cargue-divider">


                        <div class="row">

                            <div class="col-md-4">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Pausas

                                    </span>

                                    <span class="cargue-info-value">

                                        ${totalPausas}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-4">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Tiempo pausado

                                    </span>

                                    <span class="cargue-info-value pausa-normal">

                                        ${escapeHtml(tiempoPausado)}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-4">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Tiempo efectivo

                                    </span>

                                    <span class="cargue-info-value">

                                        ${escapeHtml(tiempoEfectivo)}

                                    </span>

                                </div>

                            </div>

                        </div>


                        <hr class="cargue-divider">


                        <div class="row">

                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Bultos pactados

                                    </span>

                                    <span class="cargue-info-value">

                                        ${Number(

                                            cargue.CARG_BULTOS_PACTADOS || 0

                                        )}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Bultos reales

                                    </span>

                                    <span class="cargue-info-value">

                                        ${Number(

                                            cargue.CARG_BULTOS_REALES || 0

                                        )}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Faltantes

                                    </span>

                                    <span class="cargue-info-value">

                                        ${Number(

                                            cargue.CARG_BULTOS_FALTANTES || 0

                                        )}

                                    </span>

                                </div>

                            </div>


                            <div class="col-md-3">

                                <div class="cargue-info">

                                    <span class="cargue-info-label">

                                        Sobrantes

                                    </span>

                                    <span class="cargue-info-value">

                                        ${Number(

                                            cargue.CARG_BULTOS_SOBRANTES || 0

                                        )}

                                    </span>

                                </div>

                            </div>

                        </div>


                        <hr class="cargue-divider">
<div class="cargue-controles">

    ${controlesCargue}

</div>

${pausaActivaHtml}

                        <div class="auxiliares-section">

                            <div class="auxiliares-title">

                                <i class="fas fa-users"></i>

                                Auxiliares asignados

                            </div>

                            ${auxiliaresHtml}

                        </div>


                    </div>

                </div>

            `;

        }

    );


    $('#monitor-cargues').html(html);

}


/* ================================================================
   TABLA RESUMEN
================================================================ */

function renderTablaCargues(cargues) {

    let html = '';


    if (!cargues || cargues.length === 0) {

        html = `

            <tr>

                <td colspan="15"
                    class="text-center text-muted">

                    No hay registros para hoy.

                </td>

            </tr>

        `;


        $('#tabla-cargues-body').html(html);

        return;

    }


    $.each(

        cargues,

        function (index, cargue) {

            let estado = String(

                cargue.ESTADO_OPERATIVO || ''

            ).trim().toUpperCase();

            if (cargue.PAUSA_ACTIVA) {

    estado = 'PAUSADO';

}

            let badgeClass =

                'badge-finalizado';


            if (estado === 'PENDIENTE') {

                badgeClass =

                    'badge-pendiente';

            }

            else if (estado === 'EN CARGUE') {

                badgeClass =

                    'badge-en-cargue';

            }
            else if (estado === 'PAUSADO') {
    badgeClass = 'badge-pausado';
}

            else if (estado === 'FINALIZADO') {

                badgeClass =

                    'badge-finalizado';

            }


            let inicio = formatearHora(

                cargue.CARG_HORAINICIOCARGUE

            );


            let fin = formatearHora(

                cargue.CARG_HORAFINCARGUE

            );


            /*
             * Cronómetro dinámico también en tabla
             */
            let duracion;

if (
    cargue.PAUSA_ACTIVA &&
    cargue.PAUSA_FECHAHORAINICIO
) {

    duracion =
        calcularDuracion(
            cargue.CARG_HORAINICIOCARGUE,
            cargue.PAUSA_FECHAHORAINICIO
        );

}
else if (
    cargue.CARG_HORAINICIOCARGUE &&
    !cargue.CARG_HORAFINCARGUE
) {

    duracion =
        calcularDuracion(
            cargue.CARG_HORAINICIOCARGUE,
            null
        );

}
else {

    duracion =
        formatearMinutos(
            cargue.TIEMPO_TOTAL
        );

}


           let tiempoPausado =

    formatearMinutos(

        cargue.MINUTOS_PAUSADOS

    );


let tiempoEfectivo =

    formatearMinutos(

        cargue.TIEMPO_EFECTIVO

    );


let totalPausas = Number(

    cargue.TOTAL_PAUSAS || 0

);


            html += `

                <tr>

                    <td>

                        ${escapeHtml(

                            cargue.CARG_ID

                        )}

                    </td>


                    <td>

                        ${escapeHtml(

                            cargue.VEHI_PLACA || ''

                        )}

                    </td>


                    <td>

                        ${escapeHtml(

                            cargue.TERC_NOMBRE || ''

                        )}

                    </td>


                    <td>

                        ${escapeHtml(

                            cargue.MUEL_NOMBRE || ''

                        )}

                    </td>


                    <td>

                        ${Number(

                            cargue.CARG_BULTOS_PACTADOS || 0

                        )}

                    </td>


                    <td>

                        ${Number(

                            cargue.CARG_BULTOS_REALES || 0

                        )}

                    </td>


                    <td>

                        ${Number(

                            cargue.CARG_BULTOS_FALTANTES || 0

                        )}

                    </td>


                    <td>

                        ${Number(

                            cargue.CARG_BULTOS_SOBRANTES || 0

                        )}

                    </td>


                    <td>

                        ${escapeHtml(inicio)}

                    </td>


                    <td>

                        ${escapeHtml(fin)}

                    </td>


                    <td>

                        ${escapeHtml(duracion)}

                    </td>

                    <td>
                        ${totalPausas}
                    </td>

                    <td>
                        ${escapeHtml(tiempoPausado)}
                    </td>

                    <td>
                        ${escapeHtml(tiempoEfectivo)}
                    </td>

                    <td class="table-estado">

                        <span class="badge-estado ${badgeClass}">

                            ${escapeHtml(estado)}

                        </span>

                    </td>

                </tr>

            `;

        }

    );


    $('#tabla-cargues-body').html(html);

}


/* ================================================================
   FORMATEAR HORA
================================================================ */

function formatearHora(valor) {

    if (!valor) {

        return '--:--';

    }


    let texto = String(valor);


    let match = texto.match(

        /(\d{2}):(\d{2})(?::(\d{2}))?/

    );


    if (match) {

        let horas24 = parseInt(match[1], 10);

        let minutos = match[2];

        let meridiano = horas24 >= 12 ? 'PM' : 'AM';

        let horas12 = horas24 % 12;

        if (horas12 === 0) {

            horas12 = 12;

        }

        return horas12 +

            ':' +

            minutos +

            ' ' +

            meridiano;

    }


    return texto;

}


/* ================================================================
   FORMATEAR MINUTOS
================================================================ */

function formatearMinutos(minutos) {

    if (

        minutos === null ||

        minutos === undefined ||

        minutos === ''

    ) {

        return '--';

    }


    minutos = Number(minutos);


    if (isNaN(minutos)) {

        return '--';

    }


    minutos = Math.round(minutos);


    if (minutos < 60) {

        return minutos + ' min';

    }


    let horas = Math.floor(

        minutos / 60

    );


    let minutosRestantes =

        minutos % 60;


    if (minutosRestantes === 0) {

        return horas + ' h';

    }


    return horas +

        ' h ' +

        minutosRestantes +

        ' min';

}


/* ================================================================
   RELOJ
================================================================ */

function actualizarReloj() {

    let ahora = new Date();


    $('#hora-monitor').text(

        formatearHoraActual(ahora)

    );

}


/* ================================================================
   FORMATO HORA ACTUAL
================================================================ */

function formatearHoraActual(fecha) {

    let horas = String(

        fecha.getHours()

    ).padStart(2, '0');


    let minutos = String(

        fecha.getMinutes()

    ).padStart(2, '0');


    let segundos = String(

        fecha.getSeconds()

    ).padStart(2, '0');


    return horas +

        ':' +

        minutos +

        ':' +

        segundos;

}


/* ================================================================
   ESCAPAR HTML
================================================================ */

function escapeHtml(texto) {

    if (

        texto === null ||

        texto === undefined

    ) {

        return '';

    }


    return String(texto)

        .replace(/&/g, '&amp;')

        .replace(/</g, '&lt;')

        .replace(/>/g, '&gt;')

        .replace(/"/g, '&quot;')

        .replace(/'/g, '&#039;');

}


/* ================================================================
   ERROR
================================================================ */

function mostrarErrorMonitor(mensaje) {

    $('#monitor-cargues').html(`

        <div class="alert alert-danger">

            <i class="fas fa-exclamation-circle"></i>

            ${escapeHtml(mensaje)}

        </div>

    `);

}


/* ================================================================
   ALERTAS DE ASISTENCIA
================================================================ */

function mostrarAlertasAsistencia(alertas) {

    if (

        !alertas ||

        alertas.length === 0

    ) {

        $('#panel-alertas-asistencia').hide();

        $('#lista-alertas-asistencia').html('');

        return;

    }


    let html = '';


    $.each(

        alertas,

        function (index, alerta) {

            let minutos = Math.floor(

                Number(

                    alerta.MINUTOS_TRANSCURRIDOS || 0

                )

            );


            let horas = Math.floor(

                minutos / 60

            );


            let minutosRestantes =

                minutos % 60;


            html += `

                <div style="

                    padding:10px;

                    margin-bottom:8px;

                    background:#f2dede;

                    border:1px solid #ebccd1;

                    border-radius:4px;

                    font-weight:600;

                ">

                    <i class="fas fa-user-clock"></i>

                    Auxiliar:

                    ${escapeHtml(

                        alerta.TERC_NOMBRE || ''

                    )}

                    &nbsp; | &nbsp;

                    Cargue:

                    #${escapeHtml(

                        alerta.CARG_ID || ''

                    )}

                    &nbsp; | &nbsp;

                    Entrada:

                    ${escapeHtml(

                        alerta.CASI_HORAENTRADA || ''

                    )}

                    &nbsp; | &nbsp;

                    Permanencia:

                    ${horas} h

                    ${String(

                        minutosRestantes

                    ).padStart(2, '0')} min

                    <strong>

                        — ALERTA_EXCESO

                    </strong>

                </div>

            `;

        }

    );


    $('#lista-alertas-asistencia').html(html);

    $('#panel-alertas-asistencia').show();

}


/* ================================================================
   TRANSFERENCIA DE AUXILIARES
================================================================ */

let transferenciaCargues = [];

let transferenciaCauxId = null;

let transferenciaCargueOrigen = null;

/* ================================================================
   CARGAR DESTINOS DE TRANSFERENCIA
================================================================ */

function cargarDestinosTransferencia(
    cargues
) {

    $('#transferencia-cargue-destino').html(`

        <option value="">
            Seleccione el cargue destino
        </option>

    `);


    $.each(

        cargues || [],

        function (index, cargue) {

            if (

                Number(cargue.CARG_ID) ===
                Number(transferenciaCargueOrigen)

            ) {

                return;

            }


            let estado = String(

                cargue.ESTADO_OPERATIVO || ''

            ).trim().toUpperCase();


            /*
             * Solo se permiten:
             *
             * PENDIENTE
             * EN CARGUE
             */
            if (

                estado !== 'PENDIENTE' &&
                estado !== 'EN CARGUE'

            ) {

                return;

            }


            let texto =
                'Cargue #' +
                cargue.CARG_ID;


            if (cargue.MUEL_NOMBRE) {

                texto +=
                    ' - ' +
                    cargue.MUEL_NOMBRE;

            }


            texto +=
                ' - ' +
                estado;


            $('#transferencia-cargue-destino')
                .append(

                    $('<option>', {

                        value:
                            cargue.CARG_ID,

                        text:
                            texto

                    })

                );

        }

    );

}

/* ================================================================
   ABRIR MODAL TRANSFERENCIA
================================================================ */

function abrirModalTransferencia(
    cauxId,
    cargueOrigen,
    auxiliarNombre
) {

    transferenciaCauxId = cauxId;
    transferenciaCargueOrigen = cargueOrigen;

    $('#transferencia-auxiliar-nombre').text(
        auxiliarNombre
    );

    $('#transferencia-cargue-origen').text(
        '#' + cargueOrigen
    );

    $('#transferencia-cargue-destino').html(`
        <option value="">
            Seleccione el cargue destino
        </option>
    `);

    $('#transferencia-justificacion').val('');

    $('#transferencia-mensaje')
        .hide()
        .html('');

    /*
     * ============================================================
     * SIN CONEXIÓN
     * ============================================================
     */

    if (
        !navigator.onLine ||
        monitorOffline
    ) {

        transferenciaCargues =
            monitorCarguesLocal || [];

        cargarDestinosTransferencia(
            transferenciaCargues
        );

        $('#modalTransferenciaAuxiliar')
            .modal('show');

        return;
    }

    /*
     * ============================================================
     * CON CONEXIÓN
     * ============================================================
     */

    $.ajax({

        url:
            "{{ route('gestion-operativa.control-cargues.monitor.data') }}",

        type:
            "GET",

        cache:
            false,

        success: function (response) {

            if (!response.ok) {

                mostrarMensajeTransferencia(
                    'No fue posible cargar los cargues disponibles.',
                    'danger'
                );

                return;
            }

            transferenciaCargues =
                response.cargues || [];

            cargarDestinosTransferencia(
                transferenciaCargues
            );

            $('#modalTransferenciaAuxiliar')
                .modal('show');

        },

        error: function () {

            /*
             * Si falla la consulta, utilizamos
             * la información que ya tenemos localmente.
             */

            transferenciaCargues =
                monitorCarguesLocal || [];

            if (
                transferenciaCargues.length > 0
            ) {

                cargarDestinosTransferencia(
                    transferenciaCargues
                );

                $('#modalTransferenciaAuxiliar')
                    .modal('show');

                return;
            }

            mostrarMensajeTransferencia(
                'Error al consultar los cargues.',
                'danger'
            );

        }

    });

}
/* ================================================================
   BOTÓN TRANSFERIR AUXILIAR
================================================================ */

$(document).on(
    'click',
    '.btn-transferir-auxiliar',
    function () {

        let cauxId =
            $(this).data('caux-id');

        let cargueOrigen =
            $(this).data('cargue-origen');

        let auxiliarNombre =
            $(this).data('auxiliar-nombre');

        abrirModalTransferencia(
            cauxId,
            cargueOrigen,
            auxiliarNombre
        );
    }
);


/* ================================================================
   CONFIRMAR TRANSFERENCIA
================================================================ */

$(document).on(

    'click',

    '#btn-confirmar-transferencia',

    function () {

        let destino =

            $('#transferencia-cargue-destino').val();


        let justificacion =

            $.trim(

                $('#transferencia-justificacion').val()

            );


        if (!destino) {

            mostrarMensajeTransferencia(

                'Debe seleccionar un cargue destino.',

                'warning'

            );

            return;

        }


        if (!justificacion) {

            mostrarMensajeTransferencia(

                'Debe ingresar una justificación.',

                'warning'

            );

            return;

        }


        let boton =

            $('#btn-confirmar-transferencia');


        boton.prop(

            'disabled',

            true

        );


        boton.html(`

            <i class="fas fa-spinner fa-spin"></i>

            Transfiriendo...

        `);

        /*
 * ============================================================
 * MODO OFFLINE
 * ============================================================
 */

if (
    !navigator.onLine ||
    monitorOffline
) {

    let urlTransferencia =
        "{{ route('gestion-operativa.control-cargues.cargues-auxiliares.transferir') }}";


    let datosTransferencia = {

        _token:
            "{{ csrf_token() }}",

        CAUX_ID:
            transferenciaCauxId,

        CARG_ID_DESTINO:
            destino,

        JUSTIFICACION:
            justificacion

    };


    guardarOperacionPendiente(

        'POST',

        urlTransferencia,

        datosTransferencia,

        'TRANSFERIR_AUXILIAR'

    );


    boton.prop(
        'disabled',
        false
    );


    boton.html(`

        <i class="fas fa-exchange-alt"></i>

        Confirmar transferencia

    `);


    $('#modalTransferenciaAuxiliar')
        .modal('hide');


    mostrarEstadoConexion();


    alert(
        'Sin conexión. La transferencia quedó guardada y se sincronizará automáticamente cuando vuelva la conexión.'
    );


    return;

}

        $.ajax({

            url: "{{ route('gestion-operativa.control-cargues.cargues-auxiliares.transferir') }}",

            type: "POST",

            data: {

                _token:

                    "{{ csrf_token() }}",

                CAUX_ID:

                    transferenciaCauxId,

                CARG_ID_DESTINO:

                    destino,

                JUSTIFICACION:

                    justificacion

            },


            success: function (response) {

                if (!response.ok) {

                    mostrarMensajeTransferencia(

                        response.message ||

                        'No fue posible realizar la transferencia.',

                        'danger'

                    );

                    return;

                }


                $('#modalTransferenciaAuxiliar')

                    .modal('hide');


                /*
                 * Actualizamos inmediatamente
                 */
                cargarMonitor();


                alert(

                    response.message ||

                    'Auxiliar transferido correctamente.'

                );

            },


            error: function (xhr) {

                let mensaje =

                    'No fue posible realizar la transferencia.';


                if (

                    xhr.responseJSON &&

                    xhr.responseJSON.message

                ) {

                    mensaje =

                        xhr.responseJSON.message;

                }


                mostrarMensajeTransferencia(

                    mensaje,

                    'danger'

                );

            },


            complete: function () {

                boton.prop(

                    'disabled',

                    false

                );


                boton.html(`

                    <i class="fas fa-exchange-alt"></i>

                    Confirmar transferencia

                `);

            }

        });

    }

);


/* ================================================================
   MENSAJE TRANSFERENCIA
================================================================ */

function mostrarMensajeTransferencia(

    mensaje,

    tipo

) {

    $('#transferencia-mensaje')

        .removeClass(

            'alert alert-danger alert-warning alert-success'

        )

        .addClass(

            'alert alert-' + tipo

        )

        .html(

            '<i class="fas fa-info-circle"></i> ' +

            escapeHtml(mensaje)

        )

        .show();

}
/* ================================================================
   PANTALLA COMPLETA DEL MONITOR
================================================================ */

$(document).on('click', '#btn-pantalla-completa', function () {

    let monitor = document.querySelector('.monitor-dashboard');

    if (!monitor) {
        return;
    }

    if (!document.fullscreenElement) {

        if (monitor.requestFullscreen) {

            monitor.requestFullscreen();

        } else if (monitor.webkitRequestFullscreen) {

            monitor.webkitRequestFullscreen();

        }

    } else {

        if (document.exitFullscreen) {

            document.exitFullscreen();

        } else if (document.webkitExitFullscreen) {

            document.webkitExitFullscreen();

        }

    }

});


/* ================================================================
   CAMBIAR ICONO AL ENTRAR / SALIR
================================================================ */

$(document).on(
    'fullscreenchange webkitfullscreenchange',
    function () {

        let boton = $('#btn-pantalla-completa');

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

        } else {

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
</script>

@endpush