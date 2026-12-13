<?php

namespace App\Modulos\Mantenimiento\Backend\Validaciones;

use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ejecutar / cerrar una OT desde el celular: checklist, lectura, repuestos, mano de obra,
 * horas de parada, falla, fotos. «Guardar avance» y «Cerrar» usan las mismas reglas.
 */
class CerrarOrdenValidacion extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return $u && ($u->can('mantenimiento-gestionar') || $u->can('mantenimiento-admin') || $u->hasAnyRole(['admin', 'owner']));
    }

    public function rules(): array
    {
        return [
            'fecha' => ['nullable', 'date', 'before_or_equal:now'],
            'lectura' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.tarea' => ['nullable', 'string', 'max:300'],
            'checklist.*.hecho' => ['nullable'],
            'tecnico' => ['nullable', 'string', 'max:120'],
            'TERC_ID' => ['nullable', 'integer', 'exists:TERCEROS,TERC_ID'],
            'costo_mano_obra' => ['nullable', 'numeric', 'min:0'],
            'horas_parada' => ['nullable', 'numeric', 'min:0', 'max:8760'],
            'falla' => ['nullable', 'string', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:300'],
            'estado_operativo' => ['nullable', 'in:OPERATIVO,EN MANTENIMIENTO,FUERA DE SERVICIO'],
            'planes' => ['nullable', 'array'],
            'planes.*' => ['integer'],
            'insumos' => ['nullable', 'array'],
            'insumos.*.id' => ['nullable', 'integer'],
            'insumos.*.descripcion' => ['nullable', 'string', 'max:300'],
            'insumos.*.cantidad' => ['nullable', 'numeric', 'min:0'],
            'insumos.*.unidad' => ['nullable', 'string', 'max:10'],
            'insumos.*.valor_unitario' => ['nullable', 'numeric', 'min:0'],
            'insumos.*.prod_id' => ['nullable', 'integer'],
            'insumos.*.cpro_id' => ['nullable', 'integer'],
            'fotos' => ['nullable', 'array', 'max:10'],
            'fotos.*' => ['file', 'max:12288', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf'],
        ];
    }

    public function attributes(): array
    {
        return ['lectura' => 'lectura del medidor', 'costo_mano_obra' => 'costo de mano de obra', 'horas_parada' => 'horas de parada', 'fotos.*' => 'foto o acta', 'TERC_ID' => 'técnico'];
    }

    public function messages(): array
    {
        return ['fotos.*.max' => 'Cada foto puede pesar hasta 12 MB.', 'fotos.*.mimes' => 'Suba fotos (JPG, PNG, WEBP, HEIC) o el acta en PDF.'];
    }

    /** Datos normalizados para Programador::cerrarOt(). */
    public function datos(): array
    {
        $d = $this->validated();
        $txt = fn ($k) => isset($d[$k]) && trim((string) $d[$k]) !== '' ? trim((string) $d[$k]) : null;

        return [
            'fecha' => $d['fecha'] ?? null,
            'lectura' => LecturasServicio::numero($d['lectura'] ?? null),
            'checklist' => collect($d['checklist'] ?? [])->filter(fn ($c) => trim((string) ($c['tarea'] ?? '')) !== '')
                ->map(fn ($c) => ['tarea' => trim($c['tarea']), 'hecho' => ! empty($c['hecho'])])->values()->all() ?: null,
            'tecnico' => $txt('tecnico'),
            'terc_id' => $d['TERC_ID'] ?? null,
            'costo_mano_obra' => LecturasServicio::numero($d['costo_mano_obra'] ?? null),
            'horas_parada' => LecturasServicio::numero($d['horas_parada'] ?? null),
            'falla' => $txt('falla'),
            'observaciones' => $txt('observaciones'),
            'estado_operativo' => $d['estado_operativo'] ?? null,
            'planes' => array_map('intval', $d['planes'] ?? []),
            'insumos' => collect($d['insumos'] ?? [])->filter(fn ($i) => trim((string) ($i['descripcion'] ?? '')) !== '')->map(fn ($i) => [
                'id' => $i['id'] ?? null, 'descripcion' => trim($i['descripcion']), 'cantidad' => (float) ($i['cantidad'] ?? 1) ?: 1,
                'unidad' => trim((string) ($i['unidad'] ?? '')) ?: 'UND', 'valor_unitario' => isset($i['valor_unitario']) && $i['valor_unitario'] !== '' ? (float) $i['valor_unitario'] : null,
                'prod_id' => $i['prod_id'] ?? null, 'cpro_id' => $i['cpro_id'] ?? null,
            ])->values()->all(),
        ];
    }
}
