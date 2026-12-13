<style>
/* ===== GENERAL ===== */
#filaT2 > #colTablaT2 > .container-rutas {
    display: flex !important;
    justify-content: flex-start !important;
    width: max-content !important;
    padding: 0 !important;
}
#filaT2 .div-row button {
    margin: 0 !important;
    white-space: nowrap !important;
}
#filaT2 .div-column div.title {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    line-height: 1.2 !important;
    box-sizing: border-box !important;
}

/* ===== COMPUTADOR ===== */
@media (min-width: 768px) {
    #filaT2 {
        display: flex !important;
        gap: 40px !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    #filaT2 > #colTablaT2 {
        flex: 1 1 auto !important;
        width: auto !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        overflow-x: auto !important;
    }
    #filaT2 > #colTablaT2 > .container-rutas {
        margin: 0 0 0 60px !important;
    }
   #filaT2 > #colMonitorT2 {
        flex: 0 0 370px !important;
        width: 370px !important;
        max-width: 370px !important;
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
    }

    /* Tabla */
    #filaT2 .div-row button {
        height: 34px !important;
        min-height: 34px !important;
        line-height: 34px !important;
        padding: 0 4px !important;
        font-size: 15px !important;
    }
    #filaT2 .div-column div.title {
        height: 38px !important;
        font-size: 16px !important;
        padding: 0 4px !important;
    }
    #filaT2 .div-column:not(.index) {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
        flex: 0 0 150px !important;
    }
    #filaT2 .div-column.index {
        width: 40px !important;
        min-width: 40px !important;
        max-width: 40px !important;
        flex: 0 0 40px !important;
    }

    /* Monitor: textos un poco más grandes */
        /* Monitor: textos tamaño medio */
    #colMonitorT2 .monitor-header .panel-heading {
        padding: 8px !important;
    }
    #colMonitorT2 .monitor-header .panel-heading strong {
        font-size: 18px !important;
    }
    #colMonitorT2 .monitor-header .panel-heading h4 {
        font-size: 20px !important;
    }
    #colMonitorT2 .monitor-header .panel-body {
        padding: 6px !important;
    }
    #colMonitorT2 .monitor-header .alert {
        padding: 6px !important;
    }
    #colMonitorT2 .monitor-header .alert strong {
        font-size: 15px !important;
    }
    #colMonitorT2 .monitor-header .alert h3 {
        font-size: 26px !important;
        margin: 2px 0 !important;
    }
    #colMonitorT2 .monitor-header .alert h5 {
        font-size: 14px !important;
        margin: 0 !important;
    }

    /* Panel Avance Esperado vs Real */
    #colMonitorT2 .panel-default .panel-heading {
        padding: 6px 15px !important;
        font-size: 15px !important;
    }
    #colMonitorT2 .panel-default .panel-body {
        padding: 8px 15px !important;
        font-size: 15px !important;
    }
    #colMonitorT2 .panel-default .progress {
        margin-bottom: 4px !important;
    }

    /* Cuadro Adelantado / Por debajo de meta */
    #colMonitorT2 > .alert {
        padding: 6px !important;
        margin-top: 8px !important;
        margin-bottom: 0 !important;
    }
    #colMonitorT2 > .alert h3 {
        margin: 2px 0 !important;
        font-size: 22px !important;
    }
}

/* ===== CELULAR ===== */
@media (max-width: 767px) {
    #filaT2 {
        display: block !important;
        margin: 0 !important;
    }
    #filaT2 > #colTablaT2 {
        width: 100% !important;
        padding: 0 !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }
    #filaT2 > #colTablaT2 > .container-rutas {
        margin: 0 !important;
        width: 100% !important;
    }
    #filaT2 > #colMonitorT2 {
        width: 100% !important;
        max-width: 100% !important;
        margin-top: 15px !important;
        padding: 0 !important;
    }
    #filaT2 .div-row button {
        height: 36px !important;
        min-height: 36px !important;
        line-height: 36px !important;
        padding: 0 2px !important;
        font-size: 14px !important;
    }
    #filaT2 .div-column div.title {
        height: 48px !important;
        font-size: 13px !important;
        padding: 2px !important;
        white-space: normal !important;
    }
    #filaT2 .div-column:not(.index) {
        width: auto !important;
        min-width: 90px !important;
        flex: 1 1 0 !important;
    }
    #filaT2 .div-column.index {
        width: 34px !important;
        min-width: 34px !important;
        flex: 0 0 34px !important;
    }
}
</style>
@push('head')
    <link rel="stylesheet" href="{{ asset('assets/ecogestion/modulos/operaciones/control-transporte.css?v=20261018-5') }}" media="all">
@endpush

<div class="row fila-control-t2" id="filaT2" style="margin-bottom:10px;">
    {{-- TABLA DE ANDENES --}}
  <div class="col-lg-9 col-md-8 contenedor-tabla-rutas" id="colTablaT2">

        <div class="container-rutas">

            @if($t2->count())
                <div class="div-column index">
                    <div class="title">#</div>

                    @for ($i = 1; $i <= $stats['maxGroupRutas']; $i++)
                      
                    <div class="div-row index">
                          <button class="btn btn-link disabled">
                              {{ $i }}
                          </button>
                      </div>
                    @endfor
                </div>
            @endif

            @forelse($t2 as $anden => $rutas)

               <div class="div-column text-center">
                    <div class="title">
                        {{ $anden }}
                        ({{ format_number($stats['andenes'][$anden]['ptg'],1) }}%)
                    </div>

                    @foreach($rutas as $ruta)

                        <div class="div-row bg-{{$ruta->class}}">

                            {{ html()->button($ruta->TRSE_RUTA)
                                ->name('edit')
                                 ->class('btn btn-link btn-edit')
                                 ->attribute('data-ruta-id', $ruta->getKey())
                                 ->attribute('data-ruta', $ruta->TRSE_RUTA)
                                ->attribute('data-toggle', 'modal')
                                ->attribute('data-class', 'info')
                                ->attribute('data-id', $ruta->TRSE_RUTA . ' en ' . $anden)
                                ->attribute('data-model', 'Ruta')
                                ->attribute('data-descripcion', $ruta->TRSE_RUTA)
                                ->attribute('data-method', 'PUT')
                                ->attribute('data-action', route($route . '.update', $ruta->getKey()))
                                ->attribute('data-target', '#pregModalAction')
                                ->attribute('data-form', 'rutas')
                                ->attribute('data-tooltip', 'tooltip')
                                ->attribute('data-container', 'body')
                                ->attribute('data-title', 'Editar')
                                ->attribute('data-text-btn-ok', 'Guardar')
                                ->attribute('data-ini', $ruta->TRSE_FECHA_INICIO)
                                ->attribute('data-end', $ruta->TRSE_FECHA_FIN)
                            }}


                        </div>

                    @endforeach

                </div>

            @empty

                @include('nucleo.ui.alert', [
                    'class' => 'warning',
                    'icon' => 'exclamation-triangle',
                    'title' => $fecha,
                    'message' => 'No se encontraron rutas programadas.',
                ])

            @endforelse

        </div>

    </div>

    {{-- PANEL MONITOR KOF --}}
    <div class="col-lg-3 col-md-4" id="colMonitorT2">

        <div class="panel panel-primary monitor-header">

            <div class="panel-heading text-center">

                <h4 style="margin:0;">
                    <strong>Monitor Cargue Rutas KOF</strong>
                </h4>

                <small class="text-center" style="color:#fff;">
                    Hora Captura
                </small>

                <h4 style="margin:3px 0 0 0;">
                    {{ now()->format('h:i A') }}
                </h4>
                </div> {{-- panel-heading --}}

    {{-- Indicadores Generales --}}
    <div class="panel-body">

        <div class="row" style="margin-bottom:10px;">

            <div class="col-xs-6" style="padding:4px;">

                 <div class="alert alert-info text-center">

            <strong>Total Rutas</strong>

            <h3>{{ $monitor['total'] }}</h3>

            <h5>100%</h5>

        </div>

    </div>

    <div class="col-xs-6" style="padding:4px;">

        <div class="alert alert-success text-center">

            <strong>Despachadas</strong>

            <h3>{{ $monitor['despachadas'] }}</h3>

            <h5>{{ $monitor['ptgDespachadas'] }}%</h5>

        </div>

    </div>

</div>

<div class="row" style="margin-bottom:10px;">

    <div class="col-xs-6" style="padding:4px;">

        <div class="alert alert-warning text-center">

            <strong>En Proceso</strong>

            <h3>{{ $monitor['proceso'] }}</h3>

            <h5>{{ $monitor['ptgProceso'] }}%</h5>

        </div>

    </div>

    <div class="col-xs-6" style="padding:4px;">

    <div class="alert alert-info text-center" style="border:1px solid #ddd; background:#fff;">

            <strong>Sin Iniciar</strong>

            <h3>{{ $monitor['sinIniciar'] }}</h3>

            <h5>{{ $monitor['ptgSinIniciar'] }}%</h5>

    </div>

</div>

</div> {{-- Fin segunda fila --}}

</div> {{-- Fin panel-body monitor --}}

</div> {{-- Fin panel-primary monitor-header --}}


        {{-- AVANCE ESPERADO --}}
<div class="panel panel-default" style="margin-top:8px;">

    <div class="panel-heading">
        Avance Esperado vs Real
    </div>

    <div class="panel-body">

               <div class="row" style="margin-bottom:8px;">
            <div class="col-xs-6">
                <strong>Esperado:</strong><br>
                {{ $esperado['rutasEsperadas'] }}
                ({{ $esperado['porcentaje'] }}%)
            </div>
            <div class="col-xs-6">
                <strong>Real:</strong><br>
                {{ $monitor['despachadas'] }}
                ({{ $monitor['ptgDespachadas'] }}%)
            </div>
        </div>

        <div class="progress">

            <div
                class="progress-bar {{ $cumple ? 'progress-bar-success' : 'progress-bar-danger' }}"
                role="progressbar"
                style="width: {{ $monitor['ptgDespachadas'] }}%;">

                {{ $monitor['ptgDespachadas'] }}%

            </div>

        </div>

        <div class="row text-center">

            <div class="col-xs-4">
                22:00
            </div>

            <div class="col-xs-4">
                {{ now()->format('H:i') }}
            </div>

            <div class="col-xs-4">
                06:00
            </div>

        </div>

    </div>

</div>

        {{-- ESTADO --}}
        @if($cumple)

            <div class="alert alert-success text-center">

                <h3>✓ Adelantado</h3>

                Cumple la meta

            </div>

        @else

            <div class="alert alert-danger text-center">

                <h3>⚠ Por debajo de meta</h3>

                Requiere atención

            </div>

        @endif

    </div>

</div>