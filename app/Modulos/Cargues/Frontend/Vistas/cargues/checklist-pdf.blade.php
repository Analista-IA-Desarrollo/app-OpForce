<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Check List Cargue {{ $cargue->CARG_ID }}</title>
<style>
    @page { margin: 10px 22px; }
    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 9px;
        color: #000;
    }
    table {
        border-collapse: collapse;
        width: 100%;
    }
    table.bordered td, table.bordered th {
        border: 1px solid #000;
        padding: 3px 5px;
        vertical-align: middle;
    }
    .no-border, .no-border td {
        border: none !important;
    }
    .label {
        font-weight: bold;
        font-size: 8px;
        vertical-align: top;
        text-align: left;
    }
    .center {
        text-align: center;
    }
    .right {
        text-align: right;
    }
    .small {
        font-size: 7.5px;
    }
    .mb6 { margin-bottom: 6px; }
    .mb10 { margin-bottom: 10px; }
    .mb0 { margin-bottom: 0; }
    .mt0 { margin-top: 0; }
    table.bordered-outer {
        border: 1px solid #000;
    }
    table.bordered-outer td.lote-field {
        border: none;
        border-bottom: 1px solid #000;
        padding: 3px 5px;
        font-size: 8px;
        height: 11px;
    }
    table.bordered-outer tr:last-child td.lote-field {
        border-bottom: none;
    }
    .section-title {
        font-weight: bold;
        font-size: 10px;
        margin: 8px 0 4px 0;
    }
    .value-cell {
        height: 16px;
    }
    .page-break {
        page-break-before: always;
    }
    .nota-temp td {
        background: #f5f5f5;
        font-size: 7.5px;
        padding: 4px 5px;
    }
    table.perfil-temp {
        font-size: 7px;
    }
    table.perfil-temp th {
        padding: 3px 2px;
    }
    table.perfil-temp td {
        padding: 2px 2px;
        height: 10px;
    }
    .box {
        border: 1px solid #000;
        padding: 5px;
        min-height: 28px;
        font-size: 8.5px;
    }
</style>
</head>
<body>

@php
    $fmtFecha = function ($valor) {
        if (!$valor) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($valor)->format('d/m/Y');
        } catch (\Throwable $e) {
            return $valor;
        }
    };

    $fmtHora = function ($valor) {
        if (!$valor) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($valor)->format('H:i');
        } catch (\Throwable $e) {
            return $valor;
        }
    };

    $num = function ($valor, $decimales = 2) {
        if ($valor === null || $valor === '') {
            return '';
        }

        return number_format((float) $valor, $decimales, ',', '.');
    };

    $esp = function ($checklist, $campo) {
        return $checklist ? $checklist->{$campo} : null;
    };

    $pesoFinal = $esp($checklist, 'CHEK_PESO_BASCULA_FINAL');
    $pesoInicial = $esp($checklist, 'CHEK_PESO_BASCULA_INICIAL');
    $pesoNeto = $esp($checklist, 'CHEK_PESO_NETO');

    $pesoNetoTexto = '';
    if ($pesoFinal !== null && $pesoInicial !== null) {
        $pesoNetoTexto = $num($pesoFinal) . ' - ' . $num($pesoInicial) . ' = ' . $num((float) $pesoFinal - (float) $pesoInicial);
    } elseif ($pesoNeto !== null) {
        $pesoNetoTexto = $num($pesoNeto);
    }

    $sanimaxLogoBase64 = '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';
@endphp

{{-- ====================== PÁGINA 1 ====================== --}}

<table class="bordered mb6">
    <tr>
        <td rowspan="3" style="width:16%; text-align:center;">
            <img src="data:image/jpeg;base64,{{ $sanimaxLogoBase64 }}" style="max-width:100%; max-height:50px;">
        </td>
        <td rowspan="3" style="width:54%; text-align:center;">
            <div style="font-weight:bold; font-size:11px;">FORMATO</div>
            <div style="font-size:9px;">CONTROL DESPACHO PRODUCTO TERMINADO - INSPECCIÓN DE VEHÍCULOS</div>
        </td>
        <td style="width:30%;"><strong>Código:</strong>&nbsp;CORP-CAL-FOR-006</td>
    </tr>
    <tr>
        <td><strong>Versión:</strong>&nbsp;1</td>
    </tr>
    <tr>
        <td><strong>Fecha:</strong>&nbsp;10/02/2021</td>
    </tr>
</table>

<table class="bordered mb6">
    <tr>
        <td><strong>PROCESO:</strong>&nbsp;{{ $esp($checklist, 'CHEK_PROCESO') }}</td>
    </tr>
</table>

<table class="bordered mb0">
    <tr>
        <td class="label" style="width:17.3%;">FECHA</td>
        <td class="label" style="width:6.0%;">DÍA</td>
        <td class="label" style="width:12.4%;">PLACA</td>
        <td class="label" style="width:46.7%;">NOMBRE CONDUCTOR</td>
        <td class="label" style="width:17.6%;">CELULAR</td>
    </tr>
    <tr>
        <td class="center value-cell">{{ $fmtFecha($esp($checklist, 'CHEK_FECHA')) }}</td>
        <td class="center value-cell">{{ $esp($checklist, 'CHEK_DIA') }}</td>
        <td class="center value-cell">{{ $vehiculo->VEHI_PLACA ?? '' }}</td>
        <td class="value-cell">&nbsp;{{ $esp($checklist, 'CHEK_CONDUCTOR') }}</td>
        <td class="center value-cell">{{ $esp($checklist, 'CHEK_CELULAR') }}</td>
    </tr>
</table>

<table class="bordered mb0">
    <tr>
        <td class="label center">CLIENTE</td>
    </tr>
    <tr>
        <td class="value-cell">&nbsp;{{ $cliente->CLIENTE_NOMBRE ?? '' }}</td>
    </tr>
</table>

<table class="bordered mb6">
    <tr>
        <td class="label" style="width:17.3%;">TOTAL BULTOS</td>
        <td class="label" style="width:18.3%;">Kg</td>
        <td class="label" style="width:42.1%;" colspan="2">PESO NETO (Kg) ((PESO FINAL BÁSCULA (Kg))-PESO INICIAL BÁSCULA (Kg))</td>
    </tr>
    <tr>
        <td class="center value-cell">{{ $num($totalBultos ?? null, 0) }}</td>
        <td class="center value-cell">{{ $num($totalKg ?? null) }}</td>
        <td class="center value-cell" colspan="2">{{ $pesoNetoTexto }}</td>
    </tr>
    <tr>
        <td class="label" colspan="2">HORA DE INICIO CARGUE</td>
        <td class="label" style="width:42.1%;">HORA FINALIZACIÓN DE CARGUE</td>
        <td class="label" style="width:22.2%;">TIEMPO TOTAL DE CARGUE</td>
    </tr>
    <tr>
        <td class="center value-cell" colspan="2">{{ $fmtHora($horaInicio) }}</td>
        <td class="center value-cell">{{ $fmtHora($horaFin) }}</td>
        <td class="center value-cell">{{ $tiempoTotal }}</td>
    </tr>
</table>

<div class="section-title">LOTES</div>
<table class="bordered-outer mb6">
    @php $lotesChecklist = collect($checklist->lotes ?? [])->values(); @endphp
    @for ($i = 0; $i < 9; $i++)
        @php $cklo = $lotesChecklist->get($i); @endphp
        <tr>
            <td class="lote-field" style="width:17%;"><strong>Lote:</strong> {{ $cklo->lote->LOTE_NUMERO ?? '' }}</td>
            <td class="lote-field" style="width:12%;"><strong>Bultos:</strong> {{ $num($cklo->lote->LOTE_BULTOS_REALES ?? null, 0) }}</td>
            <td class="lote-field" style="width:12%;"><strong>Kg:</strong> {{ $num($cklo->lote->LOTE_PESO_REAL_KG ?? null) }}</td>
            <td class="lote-field" style="width:12%;"><strong>Ubic.:</strong> {{ $cklo->CKLO_UBICACION ?? '' }}</td>
            <td class="lote-field" style="width:12%;"><strong>Saldo:</strong> {{ $cklo->CKLO_SALDO ?? '' }}</td>
            <td class="lote-field" style="width:13%;"><strong>T Máx. Prom. °C:</strong> {{ $cklo->CKLO_TMAX_PROM ?? '' }}</td>
            <td class="lote-field" style="width:11%;"><strong>Descosidos:</strong> {{ $num($cklo->lote->LOTE_DESCOSIDOS ?? null, 0) }}</td>
            <td class="lote-field" style="width:11%;"><strong>Rotos:</strong> {{ $num($cklo->lote->LOTE_ROTOS ?? null, 0) }}</td>
        </tr>
    @endfor
</table>

<table class="bordered mb6" style="font-size:9px;">
    <tr>
        <td style="padding:3px 5px;">
            <strong>INSPECCIÓN DEL VEHÍCULO:</strong>
            Se encuentra el vehículo bajo todas las especificaciones de limpieza y desinfección contempladas en este formato
        </td>
    </tr>
    <tr>
        <td class="center" style="padding:5px 5px;">
            SÍ&nbsp;&nbsp;
            @if ($esp($checklist, 'CHEK_INSPECCION_VEHICULO') === 'SI')
                <strong>[ X ]</strong>
            @else
                [&nbsp;&nbsp;&nbsp;]
            @endif
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            NO&nbsp;&nbsp;
            @if ($esp($checklist, 'CHEK_INSPECCION_VEHICULO') === 'NO')
                <strong>[ X ]</strong>
            @else
                [&nbsp;&nbsp;&nbsp;]
            @endif
        </td>
    </tr>
</table>

<table class="bordered mb6 nota-temp">
    <tr>
        <td style="width:55%;">
            La temperatura máxima para despacho de producto terminado será de acuerdo a los lineamientos establecidos para cada planta teniendo en cuenta su ubicación geográfica, estos lineamientos son los siguientes:
        </td>
        <td style="width:45%;">
            1. Planta Sibaté máximo 35°C<br>
            2. Planta Amagá máximo 36°C<br>
            3. Planta Barranquilla máximo 38°C
        </td>
    </tr>
</table>

<table class="bordered mb6 perfil-temp">
    <tr>
        <td colspan="16" class="center" style="font-weight:bold; font-size:9px;">Perfil Temperatura (°C)</td>
    </tr>
    <tr>
        <th>Lote</th>
        <th>Producto</th>
        <th>Tamaño del lote</th>
        <th>N° muestras parciales</th>
        <th>T° Amb.</th>
        <th>T1</th><th>T2</th><th>T3</th><th>T4</th><th>T5</th>
        <th>T6</th><th>T7</th><th>T8</th><th>T9</th><th>T10</th>
        <th>Responsable toma temperaturas</th>
    </tr>
    @php $temperaturasChecklist = collect($checklist->temperaturas ?? [])->values(); @endphp
    @for ($i = 0; $i < 9; $i++)
        @php $ckte = $temperaturasChecklist->get($i); @endphp
        <tr>
            <td class="center">{{ $ckte->lote->LOTE_NUMERO ?? '' }}</td>
            <td class="center">{{ $ckte->lote->cargueProducto->producto->PROD_NOMBRE ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_TAMANO_LOTE ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_N_MUESTRAS ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T_AMBIENTE ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T1 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T2 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T3 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T4 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T5 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T6 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T7 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T8 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T9 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_T10 ?? '' }}</td>
            <td class="center">{{ $ckte->CKTE_RESPONSABLE_NOMBRE ?? '' }}</td>
        </tr>
    @endfor
</table>

<table class="mb6" style="table-layout:fixed;">
    <tr>
        <td style="width:29.5%; border:none; height:24px;">&nbsp;</td>
        <td style="width:12.1%; border:none;" rowspan="2">&nbsp;</td>
        <td style="width:58.4%; border:1px solid #000; padding:3px 5px; vertical-align:top; height:46px;" rowspan="2">
            <strong>COMENTARIOS:</strong><br>
            {{ $esp($checklist, 'CHEK_COMENTARIOS') }}
        </td>
    </tr>
    <tr>
        <td class="label" style="border:1px solid #000; padding:3px 5px; height:22px;">RESPONSABLE CARGUE: &nbsp;{{ $esp($checklist, 'CHEK_RESP_CARGUE_NOMBRE') }}</td>
    </tr>
</table>

{{-- ====================== PÁGINA 2 ====================== --}}

<div class="page-break"></div>

<table class="bordered mb6">
    <tr>
        <td rowspan="3" style="width:16%; text-align:center;">
            <img src="data:image/jpeg;base64,{{ $sanimaxLogoBase64 }}" style="max-width:100%; max-height:50px;">
        </td>
        <td rowspan="3" style="width:54%; text-align:center;">
            <div style="font-weight:bold; font-size:11px;">FORMATO</div>
            <div style="font-size:9px;">CONTROL DESPACHO PRODUCTO TERMINADO - INSPECCIÓN DE VEHÍCULOS</div>
        </td>
        <td style="width:30%;"><strong>Código:</strong>&nbsp;CORP-CAL-FOR-006</td>
    </tr>
    <tr>
        <td><strong>Versión:</strong>&nbsp;1</td>
    </tr>
    <tr>
        <td><strong>Fecha:</strong>&nbsp;10/02/2021</td>
    </tr>
</table>

<table class="bordered mb6" style="table-layout:fixed;">
    <tr>
        <td colspan="4" class="center" style="font-weight:bold; font-size:10px;">ESPECIFICACIONES PARA EL CARGUE</td>
    </tr>
    @foreach ($especificaciones as $grupo)
        @php
            preg_match('/^(\d+)\.\s*(.*)$/', $grupo['titulo'], $mGrupo);
            $grupoNum = $mGrupo[1] ?? '';
            $grupoTexto = $mGrupo[2] ?? $grupo['titulo'];
        @endphp
        <tr>
            <th class="center" style="width:11%;">{{ $grupoNum }}</th>
            <th style="width:61%;">{{ $grupoTexto }}</th>
            <th class="center" style="width:16%;">Sí</th>
            <th class="center" style="width:12%;">No</th>
        </tr>
        @foreach ($grupo['items'] as $codigo => $texto)
            @php
                $fieldName = 'CHEK_ESP_' . $codigo;
                $valEsp = $esp($checklist, $fieldName);
                preg_match('/^(\d+\.\d+)\s*(.*)$/', $texto, $mItem);
                $itemNum = $mItem[1] ?? '';
                $itemTexto = $mItem[2] ?? $texto;
            @endphp
            <tr>
                <td class="center">{{ $itemNum }}</td>
                <td>{{ $itemTexto }}</td>
                <td class="center">{{ $valEsp === 'SI' ? 'X' : '' }}</td>
                <td class="center">{{ $valEsp === 'NO' ? 'X' : '' }}</td>
            </tr>
        @endforeach
        @if ($grupo['titulo'] === '2. Controles Físicos y Sanitarios')
            @php
                $val27 = $esp($checklist, 'CHEK_ESP_27');
            @endphp
            <tr>
                <td class="center">2.7</td>
                <td>
                    Lleva carga compartida ¿Cuál?
                    &nbsp;{{ $esp($checklist, 'CHEK_ESP_27_CUAL') }}
                </td>
                <td class="center">{{ $val27 === 'SI' ? 'X' : '' }}</td>
                <td class="center">{{ $val27 === 'NO' ? 'X' : '' }}</td>
            </tr>
        @endif
    @endforeach
</table>

<div class="section-title">Observaciones</div>
<div class="box mb6">{{ $esp($checklist, 'CHEK_OBSERVACIONES') }}</div>

</body>
</html>
