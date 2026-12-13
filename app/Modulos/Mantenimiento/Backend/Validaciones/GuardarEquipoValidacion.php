<?php

namespace App\Modulos\Mantenimiento\Backend\Validaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro y edición de un equipo de mantenimiento (asistente de 3 pasos y «Editar»).
 * Pocos campos obligatorios: el tipo; el código y el nombre se autocompletan si faltan.
 */
class GuardarEquipoValidacion extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return $u && ($u->can('mantenimiento-gestionar') || $u->can('mantenimiento-admin') || $u->hasAnyRole(['admin', 'owner']));
    }

    public function rules(): array
    {
        $id = (int) $this->route('equipo');

        return [
            'MTTI_ID' => [$id ? 'nullable' : 'required', 'integer', 'exists:MTTO_TIPOS,MTTI_ID'],
            'codigo' => ['nullable', 'string', 'max:20', Rule::unique('ACTIVOS_FICHAS', 'ACFI_CODIGO')->ignore($id, 'ACFI_ID')],
            'nombre' => ['nullable', 'string', 'max:100'],
            'ACGR_ID' => ['nullable', 'integer', 'exists:ACTIVOS_GRUPOS,ACGR_ID'],
            'ACFI_PADRE_ID' => ['nullable', 'integer', 'exists:ACTIVOS_FICHAS,ACFI_ID'],
            'TERC_ID' => ['nullable', 'integer', 'exists:TERCEROS,TERC_ID'],
            'ACLO_ID' => ['nullable', 'integer', 'exists:ACTIVOS_LOCACIONES,ACLO_ID'],
            'marca' => ['nullable', 'string', 'max:50'],
            'modelo' => ['nullable', 'string', 'max:50'],
            'serial' => ['nullable', 'string', 'max:50', Rule::unique('ACTIVOS_FICHAS', 'ACFI_SERIAL')->ignore($id, 'ACFI_ID')],
            'fecha_compra' => ['nullable', 'date', 'before_or_equal:today'],
            'precio_compra' => ['nullable', 'numeric', 'min:0'],
            'medidor' => ['nullable', 'in:HORAS,KM,NINGUNO'],
            'lectura' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'fecha_lectura' => ['nullable', 'date', 'before_or_equal:now'],
            'esp' => ['nullable', 'array'],
            'esp.*' => ['nullable', 'string', 'max:120'],
            'alias' => ['nullable', 'string', 'max:80'],
            'ultimos' => ['nullable', 'array'],
            'ultimos.*.fecha' => ['nullable', 'date', 'before_or_equal:today'],
            'ultimos.*.lectura' => ['nullable', 'numeric', 'min:0'],
            'ultimos.*.nose' => ['nullable'],
        ];
    }

    public function attributes(): array
    {
        return [
            'MTTI_ID' => 'tipo de equipo', 'codigo' => 'código', 'ACFI_PADRE_ID' => 'equipo al que pertenece', 'TERC_ID' => 'responsable',
            'ACLO_ID' => 'ubicación', 'lectura' => 'lectura actual', 'fecha_compra' => 'fecha de compra', 'ultimos.*.fecha' => 'fecha del último mantenimiento',
            'ultimos.*.lectura' => 'lectura del último mantenimiento',
        ];
    }

    public function messages(): array
    {
        return ['codigo.unique' => 'Ya existe un equipo con el código :input. Deje el campo vacío y el sistema le asigna el siguiente.'];
    }
}
