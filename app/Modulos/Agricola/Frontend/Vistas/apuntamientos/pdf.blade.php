@extends('nucleo.cartas.letterwhitoutlogo')

@push('head')
    <style type="text/css">
        /* Estilos generales */
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            margin: 20px;
        }
        h2, h3, h4 {
            margin: 0;
            padding: 5px 0;
            text-align: center;
        }
        .text-center {
            text-align: center;
        }
        
        /* Estilos para la tabla */
        table#consolidado {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px; /* Ajusta según el tamaño deseado */
            margin-bottom: 20px;
        }
        table#consolidado th,
        table#consolidado td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }
        table#consolidado thead {
            background-color: #2C5096;
            color: #fff;
        }
        table#consolidado tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        table#consolidado tfoot {
            font-weight: bold;
            background-color: #f1f1f1;
        }
        
        /* Pie de página de la factura */
        .invoice-footer {
            font-size: 8px;
            text-align: center;
            margin-top: 20px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
@endpush

@section('content')
    @foreach($apuntamientosProv as $apuntamiento)
    <div class="text-left">
        <p>
            {{ ucfirst(strtolower($empleador->ciudad_domicilio->CIUD_NOMBRE)) . ', ' . trans('dates.' . ucfirst($today->format('F'))) . ' ' . $today->day . ' de ' . $today->year }}
        </p>
    </div>

    <div style="margin-top:20px;">
        SEÑORES:<br>
        <b>{{ $empleador->EMPL_RAZONSOCIAL }}</b><br>
        NIT: {{ $empleador->EMPL_NIT }}<br>
        {{ ucfirst(strtolower($empleador->ciudad_domicilio->CIUD_NOMBRE))}}
    </div>

    <div style="margin-top:20px;">
        <b>ASUNTO: CUENTA DE COBRO</b><br>
    </div>

    <div style="margin-top:20px;">
        En el presente documento se detalla el valor adeudado a <b>{{ $apuntamiento->PROV_RAZONSOCIAL . ' - CC.' . $apuntamiento->PROV_NIT }}</b> por concepto:
    </div><br>

    <table class="table-striped table" style="width:100%; font-size:12px; margin-bottom:20px;">
        <thead style="background-color: #FAFBFC; color:#1D1D1D;">
            <tr>
                <th>Descripción</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tfoot style="font-weight:bold; background-color:#f1f1f1;">
            <tr>
                <td>Desarrollo de Labores</td>                      
                <td>${{ format_number($apuntamiento->VALOR) }}</td>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top:20px;">
        Páguese como límite en las fechas previamente pactadas.
    </div>

    <div style="margin-top:20px;">
        Cordialmente, <br><br><br><br><br>

        _______________________________________<br>
        <b>{{ $apuntamiento->PROV_RAZONSOCIAL }}</b><br>
        CC. {{ $apuntamiento->PROV_NIT }}<br>
    </div>

    <br><br><br>
    
    <div style="margin-top:20px; font-size: 8px;">
        Nota atinente a: ___________________________________________________________________________________________________<br>________________________________________________________________________________________________________________
        <br>________________________________________________________________________________________________________________
        <br>________________________________________________________________________________________________________________
        <br>________________________________________________________________________________________________________________
    </div>

    {{-- Salto de página para el siguiente proveedor --}}
    <div class="page-break"></div>
    @endforeach
    
@endsection
