<?php

namespace App\Modulos\Mantenimiento\Backend\Validaciones;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rutina de mantenimiento (de un equipo o plantilla de la biblioteca).
 * Tareas: una por línea. Repuestos: una por línea, «descripción | cantidad | unidad».
 */
class GuardarPlanValidacion extends FormRequest
{
    public function authorize(): bool
    {
        // Quién puede (mantenimiento, compras o responsables del equipo) lo revisa PlanesControlador::autorizar.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'MTPL_NOMBRE' => ['required', 'string', 'max:150'],
            'MTPL_DESCRIPCION' => ['nullable', 'string', 'max:500'],
            'MTPL_TIPO' => ['required', 'in:PREVENTIVO,INSPECCION,LEGAL'],
            'MTPL_CADAHORAS' => ['nullable', 'numeric', 'min:0.1', 'required_without_all:MTPL_CADAKM,MTPL_CADADIAS'],
            'MTPL_CADAKM' => ['nullable', 'numeric', 'min:1'],
            'MTPL_CADADIAS' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'MTPL_AVISOHORAS' => ['nullable', 'numeric', 'min:0'],
            'MTPL_AVISOKM' => ['nullable', 'numeric', 'min:0'],
            'MTPL_AVISODIAS' => ['nullable', 'integer', 'min:0'],
            'MTPL_DURACIONHORAS' => ['nullable', 'numeric', 'min:0'],
            'MTPL_COSTOESTIMADO' => ['nullable', 'numeric', 'min:0'],
            'MTPL_PRIORIDAD' => ['nullable', 'in:ALTA,MEDIA,BAJA'],
            'MTPL_TAREAS' => ['nullable', 'string', 'max:4000'],
            'MTPL_REPUESTOS' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function attributes(): array
    {
        return ['MTPL_NOMBRE' => 'nombre de la rutina', 'MTPL_CADAHORAS' => 'cada cuántas horas', 'MTPL_CADAKM' => 'cada cuántos km', 'MTPL_CADADIAS' => 'cada cuántos días'];
    }

    public function messages(): array
    {
        return ['MTPL_CADAHORAS.required_without_all' => 'Indique cada cuántas horas, km o días se hace la rutina.'];
    }

    /** Datos listos para MTTO_PLANES (tareas y repuestos como listas). */
    public function datos(): array
    {
        $d = $this->validated();
        $lineas = fn ($t) => collect(preg_split('/\r?\n/', (string) $t))->map(fn ($l) => trim($l))->filter()->values();
        $d['MTPL_TAREAS'] = $lineas($d['MTPL_TAREAS'] ?? '')->all();
        $d['MTPL_REPUESTOS'] = $lineas($d['MTPL_REPUESTOS'] ?? '')->map(function ($l) {
            $p = array_map('trim', explode('|', $l));

            return ['descripcion' => $p[0], 'cantidad' => is_numeric(str_replace(',', '.', $p[1] ?? '')) ? (float) str_replace(',', '.', $p[1]) : 1, 'unidad' => mb_strtoupper(($p[2] ?? '') ?: 'UND')];
        })->all();
        foreach (['MTPL_CADAHORAS', 'MTPL_CADAKM', 'MTPL_CADADIAS', 'MTPL_AVISOHORAS', 'MTPL_AVISOKM', 'MTPL_AVISODIAS', 'MTPL_DURACIONHORAS', 'MTPL_COSTOESTIMADO'] as $k) {
            $d[$k] = isset($d[$k]) && $d[$k] !== '' ? $d[$k] : null;
        }
        $d['MTPL_PRIORIDAD'] = $d['MTPL_PRIORIDAD'] ?? 'MEDIA';

        return $d;
    }
}
