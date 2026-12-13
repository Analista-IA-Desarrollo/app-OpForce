@extends('nucleo.layouts.menu')

@section('title', '/ Personal por Planta ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')

    <div class="row">

        <span id="titulo">
            Personal por Planta {{ $trash ? 'Eliminados' : '' }}
        </span>

        <span id="btns-top" class="pull-right">

            @if (!$trash)

                <a class='btn btn-warning'
                    role='button'
                    href="{{ route($route . '.trash') }}"
                    data-tooltip="tooltip"
                    title="Papelera"
                    name="trash">
                    <i class="far fa-trash-can" aria-hidden="true"></i>
                </a>

                <a class='btn btn-primary'
                    role='button'
                    href="{{ route($route . '.create') }}"
                    data-tooltip="tooltip"
                    title="Asignar auxiliar"
                    name="create">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                </a>

            @else

                <a class="btn btn-warning"
                    role="button"
                    href="{{ url()->previous() == url()->current() ? './' : url()->previous() }}"
                    data-tooltip="tooltip"
                    title="Regresar">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                </a>

            @endif

        </span>

    </div>

@endsection


@section('section')

    <table class="table-striped table"
        id="tabla"
        data-order="[[ 0, &quot;desc&quot; ]]">

        <thead>
            <tr>
                <th>ID</th>
                <th>Personal asignado</th>
                <th>Planta</th>
                <th>Tipo de personal</th>
                <th>Estado</th>
                <th>Observaciones</th>
                <th>Creado</th>
                <th>Fecha Creado</th>
                <th>Modificado Por</th>
                <th>Fecha Modificado</th>
                <th class="all notFilter" style="max-width: 10px;"></th>
            </tr>
        </thead>

        <tbody></tbody>

    </table>

    @include('nucleo.ui.modals.modal-withaction')

    @include('nucleo.ui.datatable.datatable-ajax', [
        'columns' => [
            'CTP_ID',
            'TERC_ID',
            'PLNT_ID',
            'CTP_TIPO_PERSONAL',
            'CTP_ESTADO',
            'CTP_OBSERVACIONES',
            'CTPL_CREADOPOR',
            'CTPL_FECHACREADO',
            'CTPL_MODIFICADOPOR',
            'CTPL_FECHAMODIFICADO',
        ],
    ])

@endsection