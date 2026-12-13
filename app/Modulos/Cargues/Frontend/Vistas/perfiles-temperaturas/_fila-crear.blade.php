@php
    $detalle = $detalle ?? null;
    $muestrasExistentes = $detalle ? $detalle->muestras->keyBy('MTEM_NUMERO') : collect();
@endphp
<tr>
    <td>
        <input type="hidden" class="fila-ptde-id"
            name="FILAS[{{ $fila }}][PTDE_ID]"
            value="{{ old('FILAS.'.$fila.'.PTDE_ID', optional($detalle)->PTDE_ID) }}">
        <input type="date" class="form-control fila-fecha"
            name="FILAS[{{ $fila }}][PTDE_FECHA]"
            value="{{ old('FILAS.'.$fila.'.PTDE_FECHA', optional($detalle)->PTDE_FECHA) }}">
    </td>
    <td>
        <input type="time" class="form-control"
            name="FILAS[{{ $fila }}][PTDE_HORA]"
            value="{{ old('FILAS.'.$fila.'.PTDE_HORA', optional($detalle)->PTDE_HORA) }}">
    </td>
    <td>
        <select class="form-control fila-producto" name="FILAS[{{ $fila }}][PROD_ID]">
            <option value="">-</option>
            @foreach ($arrProductos as $idProducto => $nombreProducto)
                <option value="{{ $idProducto }}"
                    {{ (string) old('FILAS.'.$fila.'.PROD_ID', optional($detalle)->PROD_ID) === (string) $idProducto ? 'selected' : '' }}>
                    {{ $nombreProducto }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="text" class="form-control fila-lote" list="dl-lotes-perfil"
            name="FILAS[{{ $fila }}][PTDE_LOTE]" autocomplete="off" placeholder="Lote..."
            value="{{ old('FILAS.'.$fila.'.PTDE_LOTE', optional($detalle)->PTDE_LOTE) }}">
    </td>
    <td>
        <input type="number" class="form-control"
            name="FILAS[{{ $fila }}][PTDE_CANTIDAD_MUESTRAS]"
            value="{{ old('FILAS.'.$fila.'.PTDE_CANTIDAD_MUESTRAS', optional($detalle)->PTDE_CANTIDAD_MUESTRAS) }}">
    </td>
    <td>
        <input type="number" class="form-control" step="0.01"
            name="FILAS[{{ $fila }}][PTDE_TEMP_AMBIENTE]"
            value="{{ old('FILAS.'.$fila.'.PTDE_TEMP_AMBIENTE', optional($detalle)->PTDE_TEMP_AMBIENTE) }}">
    </td>
    @for ($i = 1; $i <= 10; $i++)
        <td>
            <input type="number" class="form-control fila-muestra" step="0.01"
                name="FILAS[{{ $fila }}][MUESTRAS][{{ $i }}]"
                value="{{ old('FILAS.'.$fila.'.MUESTRAS.'.$i, optional($muestrasExistentes->get($i))->MTEM_TEMPERATURA) }}">
        </td>
    @endfor
    <td>
        <input type="text" class="form-control fila-promedio" readonly>
    </td>
    <td>
        <input type="text" class="form-control fila-responsable" list="dl-perfiltemp-responsables"
            name="FILAS[{{ $fila }}][PTDE_RESPONSABLE]" autocomplete="off"
            value="{{ old('FILAS.'.$fila.'.PTDE_RESPONSABLE', optional($detalle)->PTDE_RESPONSABLE) }}">
    </td>
    <td class="text-center">
        <button type="button" class="btn btn-danger btn-xs btn-eliminar-fila-perfil" title="Eliminar fila">
            <i class="fas fa-times"></i>
        </button>
    </td>
</tr>
