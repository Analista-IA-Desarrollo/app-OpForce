@extends('nucleo.cartas.letter')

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
        
        .text-left {
            text-align: left;
        }
        
        /* Estilos para la tabla */
        table {
            width: 100%;
            border-collapse: collapse;
            /*font-size: 9px;*/
            margin-bottom: 20px;
        }
        table th,
        table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }
        table thead {
            background-color: #2C5096;
            color: #fff;
        }
        table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        table tfoot {
            font-weight: bold;
            background-color: #f1f1f1;
        }
        
        /* Pie de página auditoría */
        .footer-audit {
            bottom: -30px;
            font-size:8px;
        }
    </style>
@endpush

@section('content')
    <div class="text-center">
        <h3>Trámite {{ $tramite->TRAM_NOMBRE }}</h3>
        <h4>{{ $tramRadicado->tercero->TERC_IDENTIFICACION .' - '. $tramRadicado->tercero->TERC_NOMBRE }}</h4>
    </div>

    <div class="text-left">
        <h4 class="text-left">Respuestas:</h4>
        @rinclude('respuestas')
    </div>

    <div class="footer footer-audit">
        Fecha de generación: {{ now()->format('Y-m-d H:i:s') }}<br>
        Impreso por: {{ strtolower(Auth::user()->name ?? 'ND') }}<br>
    </div>
@endsection
