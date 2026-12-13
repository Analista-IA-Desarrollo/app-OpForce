<?php

namespace App\Modulos\Correo\Backend\Servicios;

use App\Integraciones\Google\Gmail;
use App\Integraciones\Google\GoogleCalendar;
use App\Modulos\Correo\Backend\Modelos\CorreoAsistente;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Lo que la campana de EcoGestion le avisa a cada persona (y lo que sale como notificación de escritorio):
 *  · correos nuevos sin leer (según su preferencia: importantes / todos / ninguno),
 *  · urgentes, conversaciones que vuelven hoy y personas que no responden (resumen que deja su asistente),
 *  · tareas vencidas o que vencen hoy, recordatorios del día y reuniones que empiezan pronto.
 * Se calcula en el servidor y se guarda unos segundos en caché para no consultar Google a cada rato.
 */
class AvisosServicio
{
    const ZONA = 'America/Bogota';

    public static function clave(int $userId): string
    {
        return "correo:avisos:$userId";
    }

    public static function olvidar(int $userId): void
    {
        Cache::forget(self::clave($userId));
    }

    public static function de(CorreoAsistente $a): array
    {
        if (! $a->conectado()) {
            return ['conectado' => false, 'avisos' => []];
        }

        return Cache::remember(self::clave($a->USER_ID), max(30, (int) config('correo.avisos.cache_segundos', 90)), fn () => [
            'conectado' => true,
            'avisos' => self::armar($a),
            'generado' => now()->toIso8601String(),
        ]);
    }

    protected static function armar(CorreoAsistente $a): array
    {
        $ahora = now(self::ZONA);
        $hoy = $ahora->toDateString();
        $url = url('mi-correo');
        $out = [];
        $add = function (array $x) use (&$out) {
            $out[] = $x + ['nivel' => 'normal', 'fecha' => null, 'url' => url('mi-correo')];
        };

        // 1. Recordatorios del día (o atrasados)
        foreach ($a->CRAS_RECORDATORIOS ?: [] as $r) {
            if (! empty($r['hecho']) || empty($r['fecha']) || $r['fecha'] > $hoy) {
                continue;
            }
            if ($r['fecha'] === $hoy && ! empty($r['hora']) && $r['hora'] > $ahora->format('H:i')) {
                continue; // aún no es la hora
            }
            $add(['id' => 'rec:'.($r['id'] ?? md5($r['texto'] ?? '')).':'.$r['fecha'], 'tipo' => 'recordatorio', 'icono' => 'fa-bell',
                'titulo' => 'Recordatorio'.($r['fecha'] < $hoy ? ' atrasado' : ''), 'texto' => Str::limit((string) ($r['texto'] ?? ''), 160),
                'nivel' => 'alto', 'fecha' => $r['fecha'], 'url' => $url.'#calendario']);
        }

        // 2. Tareas vencidas o que vencen hoy
        foreach ($a->CRAS_TAREAS ?: [] as $t) {
            if (in_array($t['estado'] ?? '', ['COMPLETADO', 'CANCELADO'], true) || empty($t['fechaLimite']) || $t['fechaLimite'] > $hoy) {
                continue;
            }
            $vencida = $t['fechaLimite'] < $hoy;
            $add(['id' => 'tarea:'.($t['id'] ?? '').':'.$t['fechaLimite'], 'tipo' => 'tarea', 'icono' => 'fa-list-check',
                'titulo' => $vencida ? 'Tarea vencida' : 'Tarea para hoy', 'texto' => Str::limit((string) ($t['titulo'] ?? ''), 160),
                'nivel' => $vencida ? 'alto' : 'normal', 'fecha' => $t['fechaLimite'], 'url' => $url.'#tarea='.rawurlencode((string) ($t['id'] ?? ''))]);
        }

        // 3. Lo que dejó su asistente al ordenar la bandeja
        $res = $a->CRAS_RESUMEN ?: [];
        foreach (array_slice($res['urgentes'] ?? [], 0, 5) as $u) {
            $add(['id' => 'urg:'.($u['hiloId'] ?? ''), 'tipo' => 'urgente', 'icono' => 'fa-fire',
                'titulo' => 'Urgente · '.Str::limit((string) ($u['contacto'] ?? ''), 60), 'texto' => Str::limit((string) ($u['asunto'] ?? ''), 160),
                'nivel' => 'alto', 'fecha' => $u['fecha'] ?? null, 'url' => $url.'#hilo='.rawurlencode((string) ($u['hiloId'] ?? ''))]);
        }
        foreach (array_slice($res['vuelven'] ?? [], 0, 5) as $u) {
            $add(['id' => 'vuelve:'.($u['hiloId'] ?? '').':'.$hoy, 'tipo' => 'vuelve', 'icono' => 'fa-alarm-clock',
                'titulo' => 'Vuelve hoy · '.Str::limit((string) ($u['contacto'] ?? ''), 60), 'texto' => Str::limit((string) ($u['asunto'] ?? ''), 160),
                'fecha' => $hoy, 'url' => $url.'#hilo='.rawurlencode((string) ($u['hiloId'] ?? ''))]);
        }
        foreach (array_slice($res['sinRespuesta'] ?? [], 0, 3) as $u) {
            $add(['id' => 'seg:'.($u['hiloId'] ?? '').':'.($u['dias'] ?? 0), 'tipo' => 'seguimiento', 'icono' => 'fa-hourglass-half',
                'titulo' => Str::limit((string) ($u['contacto'] ?? ''), 60).' no responde hace '.($u['dias'] ?? '?').' días', 'texto' => Str::limit((string) ($u['asunto'] ?? ''), 160),
                'fecha' => $hoy, 'url' => $url.'#hilo='.rawurlencode((string) ($u['hiloId'] ?? ''))]);
        }

        // 4. Correos nuevos sin leer (en vivo, desde Gmail)
        $pref = $a->CRAS_CONFIG['avisosCorreo'] ?? 'importantes';
        if ($pref !== 'ninguno') {
            try {
                $reglas = $a->CRAS_ENTRENAMIENTO['reglas'] ?? [];
                $contiene = fn (string $t, $lista) => collect($lista ?: [])->first(fn ($v) => ($v = Str::lower(trim((string) $v))) !== '' && str_contains(Str::lower($t), $v));
                $yaUrgentes = collect($res['urgentes'] ?? [])->pluck('hiloId')->all();
                foreach ((new Gmail($a))->novedades((string) config('correo.avisos.consulta_nuevos'), 8) as $m) {
                    $texto = $m['de'].' '.$m['asunto'];
                    if ($contiene($texto, $reglas['ignorar'] ?? null) || in_array($m['hiloId'], $yaUrgentes, true)) {
                        continue;
                    }
                    $vip = $contiene($m['de'], $reglas['vip'] ?? null);
                    $clave = $contiene($texto, $reglas['palabrasClave'] ?? null);
                    $importante = $vip || $clave || in_array('IMPORTANT', $m['etiquetas'], true) || preg_match('/urgent|inmediat|hoy mismo|asap/i', $m['asunto']);
                    if ($pref === 'importantes' && ! $importante) {
                        continue;
                    }
                    $nombre = trim(preg_replace('/<.*>/', '', $m['de']), " \"'") ?: Gmail::soloDireccion($m['de']);
                    $add(['id' => 'msg:'.$m['id'], 'tipo' => 'correo', 'icono' => $vip ? 'fa-star' : 'fa-envelope',
                        'titulo' => ($vip ? '⭐ ' : '').'Nuevo de '.Str::limit($nombre, 60), 'texto' => Str::limit($m['asunto'], 160),
                        'nivel' => $importante ? 'alto' : 'normal', 'fecha' => $m['fecha'], 'url' => $url.'#hilo='.rawurlencode($m['hiloId'])]);
                }
            } catch (\Throwable $e) {
                Log::info('Mi asistente de correo · avisos (Gmail)', ['usuario' => $a->USER_ID, 'error' => $e->getMessage()]);
            }
        }

        // 5. Reuniones de Google Calendar que empiezan en la próxima hora
        if ($a->conCalendario()) {
            try {
                foreach ((new GoogleCalendar($a))->eventos($ahora->copy()->subMinutes(10), $ahora->copy()->addMinutes(65), 10) as $e) {
                    if ($e['todoElDia']) {
                        continue;
                    }
                    $ini = Carbon::parse($e['inicio']);
                    if ($ini->lt($ahora->copy()->subMinutes(10))) {
                        continue;
                    }
                    $min = (int) max(0, round($ahora->diffInMinutes($ini, false)));
                    $add(['id' => 'cal:'.$e['id'].':'.$e['inicio'], 'tipo' => 'reunion', 'icono' => 'fa-calendar-day',
                        'titulo' => $min <= 1 ? 'Reunión ahora' : "Reunión en $min min · ".$e['hora'], 'texto' => $e['titulo'].($e['lugar'] ? ' · '.$e['lugar'] : ''),
                        'nivel' => $min <= 15 ? 'alto' : 'normal', 'fecha' => $e['inicio'], 'url' => $e['reunion'] ?: ($e['enlace'] ?: $url.'#calendario')]);
                }
            } catch (\Throwable $e) {
                Log::info('Mi asistente de correo · avisos (Calendar)', ['usuario' => $a->USER_ID, 'error' => $e->getMessage()]);
            }
        }

        // Lo más importante primero; dentro, lo más reciente.
        usort($out, fn ($x, $y) => (($y['nivel'] === 'alto') <=> ($x['nivel'] === 'alto')) ?: strcmp((string) $y['fecha'], (string) $x['fecha']));

        return array_slice($out, 0, 25);
    }
}
