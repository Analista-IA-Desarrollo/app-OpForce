<?php

namespace App\Modulos\Tic\Backend\Servicios\Administracion;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\EncuestaServicio;
use Illuminate\Validation\ValidationException;

/**
 * Editor de la configuración (§1.9, §3.13 tarjeta 4; editarConfig html:5238-5282). Las validaciones son las de
 * api_saveConfig (gs:951-996). Se agregan los grupos que el original no tenía en pantalla (encuesta, facturas,
 * mantenimientos, SLA por prioridad, D3/D16). Las metas de los indicadores se editan en la pantalla de Indicadores.
 */
class ConfiguracionPantallaServicio
{
    /** Claves SI/NO. */
    public const SINO = ['notificaciones', 'caso_tomar', 'asigna_admin', 'informe_mensual', 'informe_resumen_pdf', 'informe_pdf_graficos', 'acceso_codigo',
        'facturas_activo', 'mant_aviso_usuario', 'mant_acta_usuario', 'sla_por_prioridad', 'sla_festivos'];

    /** Claves de texto o correo (no numéricas). */
    public const TEXTO = ['correo_copia', 'correo_nombre', 'correo_responder_a', 'correo_desde', 'asigna_modo', 'acceso_codigo_roles', 'dominios_clientes', 'facturas_cuentas',
        'facturas_etiqueta', 'encuesta_sistemas', 'encuesta_empresas', 'mant_festivos', 'kpi_noaplica'];

    public const CORREOS = ['correo_copia', 'correo_responder_a', 'correo_desde'];

    /** Grupos: [título, descripción, [clave => [etiqueta, tipo (sino|num|email|text|textarea|select), opciones?]]]. */
    public static function grupos(): array
    {
        $n = fn ($l) => [$l, 'num'];
        $s = fn ($l) => [$l, 'sino'];

        return [
            ['Correos', 'Remitente y copias de los correos de la plataforma.', [
                'notificaciones' => $s('Notificaciones por correo'),
                'caso_tomar' => $s('Caso nuevo: avisar a todo el equipo con botón «Tomar caso» (NO = solo a administradores, que asignan)'),
                'correo_copia' => ['Copia oculta a (opcional)', 'email'], 'correo_nombre' => ['Nombre que ve quien recibe el correo', 'text'],
                'correo_responder_a' => ['Si responden, que lleguen a (opcional)', 'email'], 'correo_desde' => ['Enviar desde esta dirección alterna (opcional, avanzado)', 'email'],
            ]],
            ['Tiempos de atención', 'Horas LABORALES (no cuentan noches, fines de semana ni almuerzo). Son los mismos para todos los casos, sin importar la prioridad.', [
                'kpi_horas_respuesta' => $n('Tiempo máximo para la primera respuesta (horas laborales)'),
                'kpi_horas_solucion' => $n('Tiempo máximo para resolver un caso (horas laborales); también es el objetivo del indicador de solución'),
                'kpi_min_solucion' => $n('Indicador de solución: tiempo mínimo que cuenta un caso (minutos)'),
            ]],
            ['Tiempos por prioridad (D3)', 'Hoy apagados: todos los casos usan los tiempos de arriba. Al activarlos, cada prioridad usa sus horas.', [
                'sla_por_prioridad' => $s('Usar tiempos por prioridad'), 'sla_festivos' => $s('Descontar festivos en los tiempos de atención'),
                'sla_Critica_resp' => $n('Crítica: respuesta (h)'), 'sla_Critica_res' => $n('Crítica: solución (h)'), 'sla_Alta_resp' => $n('Alta: respuesta (h)'), 'sla_Alta_res' => $n('Alta: solución (h)'),
                'sla_Media_resp' => $n('Media: respuesta (h)'), 'sla_Media_res' => $n('Media: solución (h)'), 'sla_Baja_resp' => $n('Baja: respuesta (h)'), 'sla_Baja_res' => $n('Baja: solución (h)'),
            ]],
            ['Alertas de soporte', 'Pon 0 para apagar una alerta.', [
                'alerta_pct' => $n('Alerta preventiva: % del tiempo consumido (ej. 75)'), 'alerta_sin_asignar_horas' => $n('Avisar caso sin responsable tras (horas)'),
                'alerta_espera_dias' => $n('Avisar caso En espera olvidado tras (días)'), 'alerta_sin_mov_dias' => $n('Avisar caso sin movimiento tras (días)'),
                'alerta_reincidencia' => $n('Avisar reincidencia desde (casos en 30 días)'), 'recordatorio_cierre_dias' => $n('Recordar al solicitante confirmar el cierre cada (días)'),
                'recordatorio_cierre_max' => $n('Cantidad máxima de recordatorios de cierre'), 'cierre_auto_dias' => $n('Cerrar solo el caso resuelto sin confirmar tras (días; 0 = nunca)'),
                'recurrente_dias' => $n('Problemas recurrentes: ventana (días)'), 'recurrente_min_casos' => $n('Problemas recurrentes: mínimo de casos'), 'lista_casos_meses' => $n('Lista de casos: abiertos + movidos en los últimos (meses)'),
            ]],
            ['Automatizaciones', 'Pon 0 en una cifra para apagar esa parte. El estado de cada una se ve en Administración → Automatizaciones.', [
                'asigna_modo' => ['Asignar solos los casos nuevos', 'select', ['NO' => 'No: el equipo toma el caso con el botón', 'CARGA' => 'Sí, al técnico con menos carga', 'LINEA' => 'Sí, al técnico de esa línea con menos carga']],
                'asigna_admin' => $s('Incluir administradores en la asignación automática (NO = solo rol Equipo)'),
                'escala_sin_tomar_horas' => $n('Escalar: caso sin responsable tras (horas laborales)'), 'escala_vencido_horas' => $n('Escalar: caso vencido que sigue abierto tras (horas laborales de atraso)'),
                'tarea_vencida_dias' => $n('Recordar tarea vencida desde (días de atraso)'), 'tarea_recordar_cada' => $n('Repetir el recordatorio cada (días)'), 'tarea_recordar_max' => $n('Recordatorios antes de avisar a administradores'),
                'informe_mensual' => $s('Enviar el informe mensual de indicadores el primer día hábil del mes'), 'informe_resumen_pdf' => $s('Adjuntar al informe mensual el resumen ejecutivo en PDF'),
                'informe_pdf_graficos' => $s('Resumen ejecutivo en PDF con gráficas'),
            ]],
            ['Inventario de equipos', 'Reglas con las que se marcan las alertas de salud del parque de equipos.', [
                'inv_vida_util_anios' => $n('Vida útil de un equipo (años)'), 'inv_ram_min_gb' => $n('Memoria RAM mínima (GB)'), 'inv_mant_meses' => $n('Mantenimiento: cada cuántos meses'),
                'inv_costo_reposicion' => $n('Costo estimado de reponer un equipo ($)'),
            ]],
            ['Mantenimientos', 'Planificador y avisos de mantenimiento de equipos.', [
                'mant_por_dia' => $n('Mantenimientos por día (tope)'), 'mant_min_equipo' => $n('Minutos por mantenimiento (costo)'), 'mant_aviso_dias' => $n('Avisar con (días hábiles) de anticipación'),
                'mant_aviso_usuario' => $s('Avisar al usuario del equipo'), 'mant_acta_usuario' => $s('El acta la firma el usuario'),
                'mant_festivos' => ['Días sin mantenimiento además de los festivos (aaaa-mm-dd, separados por coma)', 'text'],
            ]],
            ['Jornada laboral', '7.5 = 7:30.', [
                'jor_m_ini' => $n('Jornada mañana: inicio'), 'jor_m_fin' => $n('Jornada mañana: fin'), 'jor_t_ini' => $n('Jornada tarde: inicio'), 'jor_t_fin' => $n('Jornada tarde: fin'),
            ]],
            ['Horas y presupuesto', null, [
                'horas_mes' => $n('Horas laborales al mes (para costo por hora)'), 'pct_actividades' => $n('% del día para reuniones y capacitación (0 a 60)'),
                'anio_presupuesto' => $n('Año del presupuesto'), 'kpi_costo_hora_default' => $n('Costo hora si el técnico no tiene uno ($)'),
            ]],
            ['Encuesta de sistemas', 'Sistemas que se califican (máximo 15, separados por punto y coma) y compañías del directorio a las que se envía.', [
                'encuesta_sistemas' => ['Sistemas a calificar', 'text'], 'encuesta_empresas' => ['Compañías (separadas por punto y coma)', 'text'],
                'encuesta_dias_cierre' => $n('Días que queda abierta'), 'encuesta_recordar_dias' => $n('Recordar a los que faltan a los (días)'),
            ]],
            ['Facturas', 'Lectura desde el correo (desactivada mientras no se conecte un buzón).', [
                'facturas_activo' => $s('Lectura automática de facturas'), 'facturas_etiqueta' => ['Etiqueta del correo', 'text'],
                'facturas_cuentas' => ['Cuentas de facturación (correo=Compañía; separadas por punto y coma)', 'textarea'],
            ]],
            ['Acceso de clientes por código', 'Solicitantes externos que entran con un código al correo (D4).', [
                'acceso_codigo' => $s('Acceso por código al correo'), 'acceso_codigo_roles' => ['Roles que pueden entrar por código (Solicitante, Equipo, Gerencia, Admin)', 'text'],
                'dominios_clientes' => ['Dominios de clientes autorizados, separados por coma (ej. fareva.com)', 'text'],
                'codigo_espera_min' => $n('Minutos de espera antes de enviar otro código'), 'sesion_horas' => $n('Horas que dura la sesión por código'),
            ]],
        ];
    }

    /** Normaliza un valor como api_saveConfig. Lanza el mensaje del original si no es válido. */
    public static function normalizar(string $k, mixed $v): string
    {
        $v = is_string($v) ? trim($v) : $v;
        if (in_array($k, self::SINO, true)) {
            return in_array($v, ['SI', true, '1', 1, 'on'], true) ? 'SI' : 'NO';
        }
        switch ($k) {
            case 'asigna_modo':
                return in_array($v, ['CARGA', 'LINEA'], true) ? $v : 'NO';
            case 'facturas_cuentas':
                return mb_substr(trim(preg_replace('/[^\w@.=;\- ]/u', '', (string) $v)), 0, 400);
            case 'facturas_etiqueta':
                return mb_substr(trim(preg_replace('/[^\wÁÉÍÓÚáéíóúñÑ \-]/u', '', (string) $v)), 0, 40) ?: 'Facturas';
            case 'encuesta_sistemas':
                $x = implode(';', EncuestaServicio::sistemas((string) $v === '' ? ' ' : (string) $v));
                if ($x === '') {
                    throw ValidationException::withMessages([$k => 'Escribe al menos un sistema.']);
                }

                return $x;
            case 'encuesta_empresas':
                return mb_substr(preg_replace('/[^\wÁÉÍÓÚáéíóúñÑ ;,]/u', '', (string) $v), 0, 200);
            case 'kpi_noaplica':
                return mb_substr(preg_replace('/[^\wÁÉÍÓÚáéíóúñÑ :;]/u', '', (string) $v), 0, 500);
            case 'mant_festivos':
                return implode(',', array_filter(preg_split('/[,;\s]+/', (string) $v), fn ($x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)));
            case 'acceso_codigo_roles':
                return implode(',', array_filter(preg_split('/[,;\s]+/', (string) $v), fn ($x) => in_array($x, ['Admin', 'Equipo', 'Gerencia', 'Solicitante'], true))) ?: 'Solicitante';
            case 'dominios_clientes':
                return implode(',', array_filter(preg_split('/[,;\s]+/', str_replace('@', '', mb_strtolower((string) $v))), fn ($x) => preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $x)));
            case 'correo_nombre':
                return mb_substr((string) $v, 0, 60) ?: 'Plataforma TI';
        }
        if (in_array($k, self::CORREOS, true)) {
            $v = (string) $v;
            if ($v !== '' && ! filter_var($v, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages([$k => 'Escribe un correo válido en "'.$k.'".']);
            }

            return $v;
        }
        $s = str_replace(',', '.', (string) $v);
        if ($s === '') {
            return ''; // vacío = valor por defecto
        }
        if (! is_numeric($s) || (float) $s < 0) {
            throw ValidationException::withMessages([$k => 'Valor no válido en "'.$k.'".']);
        }
        if ($k === 'pct_actividades' && (float) $s > 60) {
            throw ValidationException::withMessages([$k => 'El % de actividades va de 0 a 60.']);
        }

        return (string) (float) $s;
    }

    /** Guarda las claves enviadas que existen en la configuración; valida todo antes de escribir. Devuelve cuántas cambiaron. */
    public function guardar(array $entrada, string $usuario): int
    {
        $validas = array_keys(ConfiguracionPorDefecto::VALORES);
        $actual = ConfiguracionTiServicio::todo();
        $nuevos = [];
        $errores = [];
        foreach ($entrada as $k => $v) {
            if (! in_array($k, $validas, true)) {
                continue;
            }
            try {
                $nuevos[$k] = self::normalizar($k, $v);
            } catch (ValidationException $e) {
                $errores += $e->errors();
            }
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
        $n = 0;
        foreach ($nuevos as $k => $v) {
            if ((string) ($actual[$k] ?? '') !== $v) {
                ConfiguracionTiServicio::guardar($k, $v, $usuario);
                $n++;
            }
        }

        return $n;
    }
}
