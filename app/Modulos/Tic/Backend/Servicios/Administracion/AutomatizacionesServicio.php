<?php

namespace App\Modulos\Tic\Backend\Servicios\Administracion;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Panel de automatizaciones (§3.13 tarjeta 5; api_automatizaciones gs:5213-5240). Solo lectura más el
 * encendido y apagado de sus banderas: los procesos (tic:alertas-horarias, tic:diario…) son de la fase 3.
 * Uso de 30 días contado en TIC_NOTIFICACIONES (sin Omitido ni Error); última corrida en TIC_AVISOS (tipo corrida).
 */
class AutomatizacionesServicio
{
    /** id => [nombre, claves de la bandera, tipos de TIC_NOTIFICACIONES]. */
    public const LISTA = [
        'asigna' => ['Asignación automática de casos', ['asigna_modo'], ['Asignación automática']],
        'sin_asignar' => ['Aviso de caso sin responsable', ['alerta_sin_asignar_horas'], ['Sin asignar']],
        'escala' => ['Escalamiento de casos', ['escala_sin_tomar_horas', 'escala_vencido_horas'], ['Escalamiento']],
        'tareas' => ['Recordatorio de tareas vencidas', ['tarea_vencida_dias'], ['Recordatorio tarea', 'Escalamiento tarea']],
        'informe' => ['Informe mensual de indicadores', ['informe_mensual'], ['Informe mensual']],
        'resumen' => ['Correos de la plataforma (resumen diario y semanal, avisos de casos)', ['notificaciones'], ['Resumen diario', 'Resumen semanal']],
        'encuesta' => ['Encuesta de sistemas', [], ['Encuesta de sistemas']],
        'facturas' => ['Lectura de facturas del correo', ['facturas_activo'], ['Facturas']],
    ];

    public static function activa(string $id, array $c): bool
    {
        return match ($id) {
            'asigna' => in_array($c['asigna_modo'] ?? 'NO', ['CARGA', 'LINEA'], true),
            'sin_asignar' => (float) ($c['alerta_sin_asignar_horas'] ?? 0) > 0,
            'escala' => (float) ($c['escala_sin_tomar_horas'] ?? 0) > 0 || (float) ($c['escala_vencido_horas'] ?? 0) > 0,
            'tareas' => (float) ($c['tarea_vencida_dias'] ?? 0) > 0,
            'informe' => ($c['informe_mensual'] ?? 'SI') !== 'NO',
            'resumen' => ($c['notificaciones'] ?? 'SI') === 'SI',
            'facturas' => ($c['facturas_activo'] ?? 'NO') === 'SI',
            'encuesta' => true,
            default => false,
        };
    }

    public static function detalle(string $id, array $c): string
    {
        return match ($id) {
            'asigna' => ['NO' => 'Apagada: los casos nuevos los toma el equipo con el botón «Tomar caso».', 'CARGA' => 'Cada caso nuevo va al técnico con menos casos abiertos.', 'LINEA' => 'Cada caso nuevo va al técnico de esa línea con menos casos abiertos.'][$c['asigna_modo'] ?? 'NO'] ?? '',
            'sin_asignar' => 'A los administradores, con botones para asignar, a las '.($c['alerta_sin_asignar_horas'] ?? 0).' h sin responsable.',
            'escala' => 'Administradores y gerencia: casos sin responsable tras '.($c['escala_sin_tomar_horas'] ?? 0).' h laborales y casos vencidos hace más de '.($c['escala_vencido_horas'] ?? 0).' h laborales.',
            'tareas' => 'Al responsable cada '.($c['tarea_recordar_cada'] ?? 0).' días (máximo '.($c['tarea_recordar_max'] ?? 0).' veces); luego aviso a administradores.',
            'informe' => 'Primer día hábil de cada mes, a administradores y gerencia, con CSV y resumen ejecutivo en PDF adjuntos.',
            'resumen' => 'Interruptor general de los correos no forzados: diario para cada técnico y semanal para administradores y gerencia.',
            'encuesta' => 'Envíos programados y recordatorio a los '.($c['encuesta_recordar_dias'] ?? 7).' días (se configuran en la pantalla Encuesta). Sale aunque los correos estén apagados.',
            'facturas' => 'Lectura diaria del buzón de facturas. Sin buzón conectado las facturas se registran a mano.',
            default => '',
        };
    }

    public function panel(): array
    {
        $c = ConfiguracionTiServicio::todo();
        $desde = now()->subDays(30);
        $lista = [];
        foreach (self::LISTA as $id => [$nombre, $claves, $tipos]) {
            $q = DB::table('TIC_NOTIFICACIONES')->whereIn('TINF_TIPO', $tipos)->where('TINF_FECHA', '>=', $desde);
            $ult = (clone $q)->orderByDesc('TINF_FECHA')->first();
            $lista[] = [
                'id' => $id, 'nombre' => $nombre, 'activa' => self::activa($id, $c), 'detalle' => self::detalle($id, $c), 'interruptor' => (bool) $claves,
                'total' => (clone $q)->where('TINF_RESULTADO', 'not like', 'Omitido%')->where('TINF_RESULTADO', 'not like', 'Error%')->count(),
                'errores' => (clone $q)->where('TINF_RESULTADO', 'like', 'Error%')->count(), 'ultimo' => $ult,
            ];
        }
        $corridas = DB::table('TIC_AVISOS')->where('TIAV_TIPO', 'corrida')->pluck('TIAV_ULTIMO', 'TIAV_CLAVE')->all();

        return ['lista' => $lista, 'notificaciones' => ($c['notificaciones'] ?? 'SI') === 'SI', 'corridas' => [
            'Por hora' => $corridas['hor'] ?? $corridas['horaria'] ?? null, 'Diaria' => $corridas['dia'] ?? $corridas['diaria'] ?? null, 'Semanal' => $corridas['sem'] ?? $corridas['semanal'] ?? null,
        ]];
    }

    /** Enciende o apaga una automatización tocando solo su bandera (al encender se usa el valor por defecto o CARGA). */
    public function cambiar(string $id, bool $encender, string $usuario): void
    {
        if (! isset(self::LISTA[$id]) || ! self::LISTA[$id][1]) {
            throw ValidationException::withMessages(['automatizacion' => 'Esa automatización no tiene interruptor.']);
        }
        foreach (self::LISTA[$id][1] as $k) {
            $def = ConfiguracionPorDefecto::VALORES[$k] ?? null;
            $v = match (true) {
                $k === 'asigna_modo' => $encender ? 'CARGA' : 'NO',
                in_array($def, ['SI', 'NO'], true) => $encender ? 'SI' : 'NO',
                default => $encender ? (string) (((float) $def) > 0 ? $def : 1) : '0',
            };
            ConfiguracionTiServicio::guardar($k, $v, $usuario);
        }
    }
}
