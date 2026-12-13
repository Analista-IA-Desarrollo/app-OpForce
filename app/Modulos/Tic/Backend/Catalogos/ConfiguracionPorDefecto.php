<?php

namespace App\Modulos\Tic\Backend\Catalogos;

/**
 * CFG_DEFAULTS de la Plataforma TI (gs:75-101), sin las claves que desaparecen en OpForce
 * (contraseña propia de administradores, archivos de Google, plantilla de Drive, encuesta_auto).
 * El valor guardado en TIC_CONFIGURACION manda; vacío = este valor (cfg_ gs:317).
 */
final class ConfiguracionPorDefecto
{
    public const VALORES = [
        'notificaciones' => 'SI',
        'caso_tomar' => 'SI',
        'asigna_modo' => 'NO', 'asigna_admin' => 'NO', 'escala_sin_tomar_horas' => 4, 'escala_vencido_horas' => 8,
        'tarea_vencida_dias' => 1, 'tarea_recordar_cada' => 3, 'tarea_recordar_max' => 3,
        'informe_mensual' => 'SI', 'informe_resumen_pdf' => 'SI', 'informe_pdf_graficos' => 'SI',
        'anio_presupuesto' => null, // null = año actual
        'correo_copia' => '',
        'acceso_codigo' => 'NO', 'acceso_codigo_roles' => 'Solicitante', 'dominios_clientes' => '',
        'horas_mes' => 182, 'pct_actividades' => 10, 'sesion_horas' => 24, 'codigo_espera_min' => 30,
        'alerta_pct' => 75, 'recordatorio_cierre_dias' => 2, 'recordatorio_cierre_max' => 3, 'cierre_auto_dias' => 10,
        'alerta_sin_asignar_horas' => 1, 'alerta_espera_dias' => 3, 'alerta_sin_mov_dias' => 2, 'alerta_reincidencia' => 3,
        'correo_nombre' => 'Plataforma TI', 'correo_responder_a' => '', 'correo_desde' => '',
        'facturas_activo' => 'NO', 'facturas_etiqueta' => 'Facturas',
        'facturas_cuentas' => 'facturapt@proservis.com.co=Proservis Temporales;facturapg@proservis.com.co=Siamo Servicios;contabilidad.af@affine.com.co=Affine',
        'encuesta_sistemas' => 'Sorttime;Tri;SAP;FFINE;OpForce', 'encuesta_empresas' => 'Proservis;Siamo;Affine',
        'encuesta_dias_cierre' => 21, 'encuesta_recordar_dias' => 7,
        'mant_por_dia' => 4, 'mant_min_equipo' => 45, 'mant_aviso_dias' => 1, 'mant_aviso_usuario' => 'SI', 'mant_acta_usuario' => 'NO',
        'mant_festivos' => '2026-11-02,2026-11-16,2026-12-08,2026-12-25',
        'inv_vida_util_anios' => 5, 'inv_ram_min_gb' => 8, 'inv_mant_meses' => 12, 'inv_costo_reposicion' => 3600000,
        'recurrente_dias' => 90, 'lista_casos_meses' => 12, 'recurrente_min_casos' => 3,
        'kpi_meta_1' => 90, 'kpi_meta_23' => 95, 'kpi_horas_solucion' => 2, 'kpi_horas_respuesta' => 2, 'kpi_min_solucion' => 15,
        'kpi_meta_3' => 4.2, 'kpi_meta_4' => 8, 'kpi_meta_22' => 4.5, 'kpi_meta_24' => 100, 'kpi_meta_7' => 15, 'kpi_meta_10' => 5,
        'kpi_meta_25' => 100, 'kpi_meta_26' => 0, 'kpi_meta_14' => 12, 'kpi_meta_14_max' => 24, 'kpi_meta_27' => 100, 'kpi_meta_28' => 30,
        'kpi_meta_19' => 100, 'kpi_noaplica' => '', 'kpi_reinc_dias' => 30, 'kpi_cobertura_meses' => 6, 'kpi_costo_hora_default' => 0,
        'jor_m_ini' => 7.5, 'jor_m_fin' => 12.5, 'jor_t_ini' => 13.5, 'jor_t_fin' => 17.5,
        // D3: tiempos por prioridad (hoy sin uso) y festivos en el SLA, listos para activarse
        'sla_por_prioridad' => 'NO', 'sla_festivos' => 'NO',
        'sla_Critica_resp' => 1, 'sla_Critica_res' => 4,
        'sla_Alta_resp' => 4, 'sla_Alta_res' => 9,
        'sla_Media_resp' => 9, 'sla_Media_res' => 18,
        'sla_Baja_resp' => 18, 'sla_Baja_res' => 45,
    ];

    /** Valores por defecto con el año del presupuesto resuelto. */
    public static function valores(?int $anio = null): array
    {
        $v = self::VALORES;
        $v['anio_presupuesto'] = $anio ?? (int) date('Y');

        return $v;
    }

    /**
     * Combina los valores guardados con los de defecto como cfg_ (gs:317): un valor vacío usa el de defecto y
     * las claves numéricas aceptan coma decimal ("0,0833").
     *
     * @param  array<string,mixed>  $guardados
     */
    public static function combinar(array $guardados, ?int $anio = null): array
    {
        $c = self::valores($anio);
        foreach ($guardados as $k => $v) {
            if ($k === '' || $v === '' || $v === null) {
                continue;
            }
            if (is_string($v) && preg_match('/^(p_|sla_|jor_|kpi_|horas_mes$|pct_actividades$|anio_presupuesto$)/', $k) && preg_match('/^\s*-?\d+([.,]\d+)?\s*$/', $v)) {
                $v = (float) str_replace(',', '.', trim($v));
            }
            $c[$k] = $v;
        }

        return $c;
    }
}
