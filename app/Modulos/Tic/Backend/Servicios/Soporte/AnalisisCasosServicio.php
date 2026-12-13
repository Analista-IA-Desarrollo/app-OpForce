<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;

/**
 * Análisis puro de casos (sin base de datos), con las reglas del original:
 *  - casos parecidos ya resueltos (api_casosParecidos gs:5912-5937, solucionDeCaso_ gs:5893);
 *  - problemas recurrentes (ejRecurrentes_ gs:5777-5805, ejProblemas_ gs:5707-5775, ejCasosPorEquipo_ gs:5668).
 * Los casos llegan con los nombres de campo de la Plataforma TI (ID, Creado, Asunto, Descripcion, Linea, EmailSolicitante,
 * Solicitante, EquipoID, Reincidente, CasoRelacionado, Estado, Horas, Costo, Empresa, Reaperturas, Resuelto, Cerrado).
 */
class AnalisisCasosServicio
{
    /** EJ_PARASITAS (gs:5655). */
    public const PARASITAS = ['para', 'como', 'esta', 'este', 'esto', 'estan', 'tengo', 'tiene', 'favor', 'ayuda', 'necesito', 'solicito', 'solicitud', 'urgente', 'problema', 'problemas', 'error', 'falla', 'fallas', 'caso', 'usuario', 'cuando', 'desde', 'hacer', 'puede', 'puedo', 'sobre', 'sigue', 'nuevo', 'nueva', 'equipo', 'sistema', 'revisar', 'revision', 'apoyo', 'por', 'con', 'que', 'del', 'los', 'las', 'una', 'uno', 'unos', 'unas', 'mas', 'muy', 'sin', 'pero', 'hola', 'buenas', 'buenos', 'dias', 'tardes', 'gracias', 'poder', 'puedan', 'pueden', 'quiero', 'quisiera', 'aparece', 'sale', 'dice', 'nada', 'todo', 'todos', 'toda', 'todas', 'ayer', 'hoy', 'siempre', 'vez', 'veces', 'otra', 'otro', 'otros', 'cada', 'donde', 'hasta', 'porque', 'dado', 'solo', 'ahora', 'estoy', 'estamos', 'tenemos', 'hemos', 'hace', 'hacen', 'aun', 'ademas', 'tambien'];

    public function __construct(protected ?\DateTimeImmutable $hoy = null)
    {
        $this->hoy ??= Fecha::ahora();
    }

    /** sinTild_ (gs:4982): minúsculas, sin tildes ni diacríticos (la ñ queda en n). */
    public static function sinTild(?string $s): string
    {
        return trim(Texto::sinTildes(mb_strtolower((string) $s)));
    }

    /** Palabras de un texto (ejTokens_): ≥ 4 letras, sin números ni vacías, sin «s» final si tiene más de 5 letras. */
    public static function tokens(string $texto): array
    {
        $out = [];
        foreach (preg_split('/\s+/', preg_replace('/[^a-z0-9ñ ]+/u', ' ', self::sinTild($texto))) as $w) {
            if (strlen($w) < 4 || ctype_digit($w) || in_array($w, self::PARASITAS, true)) {
                continue;
            }
            if (strlen($w) > 5 && str_ends_with($w, 's')) {
                $w = substr($w, 0, -1);
            }
            $out[$w] = true;
        }

        return array_keys($out);
    }

    /* =============================================================== casos parecidos */

    /**
     * Solución de un caso (solucionDeCaso_): el último comentario del equipo (no del sistema, ni una reapertura, ni del
     * solicitante), de ≥ 15 caracteres. Con notas internas.
     *
     * @param  list<array{Autor:string,Texto:string,Fecha:string,Publico?:bool}>  $comentarios
     */
    public static function solucion(array $caso, array $comentarios, bool $conPrivadas = true): string
    {
        $sol = null;
        foreach ($comentarios as $k) {
            $t = trim((string) ($k['Texto'] ?? ''));
            if (($k['Autor'] ?? '') === 'Sistema' || str_starts_with($t, 'Reabierto:') || self::sinTild($k['Autor'] ?? '') === self::sinTild($caso['Solicitante'] ?? '')) {
                continue;
            }
            if (! $conPrivadas && empty($k['Publico'])) {
                continue;
            }
            if (mb_strlen($t) < 15) {
                continue;
            }
            if (! $sol || (string) $k['Fecha'] > (string) $sol['Fecha']) {
                $sol = $k;
            }
        }

        return $sol ? trim((string) $sol['Texto']) : '';
    }

    /**
     * Casos parecidos ya resueltos (top 3): candidatos resueltos o cerrados en los últimos 24 meses, con solución.
     *
     * @param  array<string,list>  $comentariosPorCaso  ID → comentarios
     * @param  array<string,string>  $nombres  responsable → nombre visible
     */
    public function parecidos(array $caso, array $casos, array $comentariosPorCaso, array $nombres = []): array
    {
        $q = self::tokens(($caso['Asunto'] ?? '').' '.mb_substr((string) ($caso['Descripcion'] ?? ''), 0, 400));
        if (count($q) < 2) {
            return [];
        }
        $qset = array_flip($q);
        $desde = $this->hoy->modify('first day of this month')->modify('-24 months')->format('Y-m-01');
        $out = [];
        foreach ($casos as $c) {
            if (($c['ID'] ?? '') === ($caso['ID'] ?? null) || ! in_array($c['Estado'] ?? '', ['Resuelto', 'Cerrado'], true) || str_starts_with((string) ($c['Descripcion'] ?? ''), '[DEMO]')) {
                continue;
            }
            $fr = substr((string) (($c['Resuelto'] ?? '') ?: ($c['Cerrado'] ?? '')), 0, 10);
            if ($fr < $desde) {
                continue;
            }
            $t = self::tokens(($c['Asunto'] ?? '').' '.mb_substr((string) ($c['Descripcion'] ?? ''), 0, 400));
            if (! $t) {
                continue;
            }
            $comunes = count(array_filter($t, fn ($w) => isset($qset[$w])));
            if (! $comunes) {
                continue;
            }
            $sim = $comunes / sqrt(count($q) * count($t));
            if (! (($comunes >= 2 && $sim >= 0.3) || ($comunes === 1 && count($q) <= 3 && $sim >= 0.5))) {
                continue;
            }
            $sol = self::solucion($c, $comentariosPorCaso[$c['ID']] ?? [], true);
            if ($sol === '') {
                continue;
            }
            $out[] = ['ID' => $c['ID'], '_id' => $c['_id'] ?? null, 'asunto' => $c['Asunto'] ?? '', 'empresa' => $c['Empresa'] ?? '', 'resuelto' => $fr,
                'solucion' => mb_substr($sol, 0, 700), 'similitud' => (int) round($sim * 100),
                'tecnico' => $nombres[$c['Responsable'] ?? ''] ?? '', 'mismaEmpresa' => ($c['Empresa'] ?? '') === ($caso['Empresa'] ?? '')];
        }
        usort($out, fn ($a, $b) => ((int) $b['mismaEmpresa'] <=> (int) $a['mismaEmpresa']) ?: ($b['similitud'] <=> $a['similitud']) ?: strcmp($b['resuelto'], $a['resuelto']));

        return array_slice($out, 0, 3);
    }

    /* =============================================================== problemas recurrentes */

    /** ejPalabras_: raíz (6 letras) → [palabra, peso]: asunto peso 2, 300 caracteres de la descripción peso 1. */
    public static function palabras(array $c): array
    {
        $m = [];
        $add = function (string $txt, int $peso) use (&$m) {
            foreach (preg_split('/\s+/', preg_replace('/[^a-z0-9ñ ]+/u', ' ', self::sinTild($txt))) as $w) {
                if (strlen($w) < 4 || ctype_digit($w) || in_array($w, self::PARASITAS, true)) {
                    continue;
                }
                if (strlen($w) > 5 && str_ends_with($w, 's')) {
                    $w = substr($w, 0, -1);
                }
                $raiz = strlen($w) > 6 ? substr($w, 0, 6) : $w;
                $m[$raiz] ??= ['w' => $w, 'p' => 0];
                if ($peso > $m[$raiz]['p']) {
                    $m[$raiz]['p'] = $peso;
                }
            }
        };
        $add((string) ($c['Asunto'] ?? ''), 2);
        $add(mb_substr((string) ($c['Descripcion'] ?? ''), 0, 300), 1);

        return $m;
    }

    protected static function abierto(array $c): bool
    {
        return ! in_array($c['Estado'] ?? '', ['Resuelto', 'Cerrado'], true);
    }

    /** Edad de un equipo en años (kpiEdad_ gs:4106): desde FechaFactura o FechaIngreso. */
    public function edad(array $e): ?float
    {
        return Fecha::anios(($e['FechaFactura'] ?? '') ?: ($e['FechaIngreso'] ?? ''), $this->hoy);
    }

    /** ejProblemas_: grupos de casos que hablan de lo mismo, con tipo, causa, acción, tendencia y puntaje. */
    public function problemas(array $casos, array $inv, array $cfg, bool $verCostos, int $dias, int $minimo): array
    {
        $n = count($casos);
        if ($n < 2) {
            return ['lista' => [], 'casosEnProblemas' => 0, 'problemasTotal' => 0];
        }
        if ($n > 1500) {
            usort($casos, fn ($a, $b) => strcmp((string) $b['Creado'], (string) $a['Creado']));
            $casos = array_slice($casos, 0, 1500);
            $n = 1500;
        }
        $casos = array_values($casos);
        $pal = array_map([self::class, 'palabras'], $casos);
        $df = [];
        $post = [];
        foreach ($pal as $i => $m) {
            foreach (array_keys($m) as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
                $post[$t][] = $i;
            }
        }
        $idf = fn ($t) => log(($n + 1) / (($df[$t] ?? 0) + 1)) + 1;
        $peso = array_map(function ($m) use ($idf) {
            $s = 0;
            foreach ($m as $t => $x) {
                $s += $x['p'] * $idf($t);
            }

            return $s;
        }, $pal);
        $padre = range(0, $n - 1);
        $find = function ($i) use (&$padre) {
            while ($padre[$i] !== $i) {
                $padre[$i] = $padre[$padre[$i]];
                $i = $padre[$i];
            }

            return $i;
        };
        $une = function ($a, $b) use (&$padre, $find) {
            $a = $find($a);
            $b = $find($b);
            if ($a !== $b) {
                $padre[$a] = $b;
            }
        };
        $idx = [];
        foreach ($casos as $i => $c) {
            $idx[$c['ID']] = $i;
        }
        $enlaces = [];
        foreach ($casos as $i => $c) {
            $r = $idx[trim((string) ($c['CasoRelacionado'] ?? ''))] ?? null;
            if ($r !== null && $r !== $i) {
                $une($i, $r);
                $enlaces[$i] = $enlaces[$r] = true;
            }
        }
        $topeDf = max(6, $n * 0.35);
        $topeFuerte = max(4, $n * 0.15);
        foreach ($casos as $i => $c) {
            $cand = [];
            foreach (array_keys($pal[$i]) as $t) {
                if ($df[$t] <= $topeDf) {
                    foreach ($post[$t] as $j) {
                        if ($j < $i) {
                            $cand[$j] = true;
                        }
                    }
                }
            }
            foreach (array_keys($cand) as $j) {
                $b = $casos[$j];
                $comp = 0;
                $comunes = 0;
                $fuerte = false;
                foreach ($pal[$i] as $t => $x) {
                    if (isset($pal[$j][$t])) {
                        $comunes++;
                        $comp += min($x['p'], $pal[$j][$t]['p']) * $idf($t);
                        if ($x['p'] >= 2 && $pal[$j][$t]['p'] >= 2 && $df[$t] >= 2 && $df[$t] <= $topeFuerte) {
                            $fuerte = true;
                        }
                    }
                }
                $sim = $comp / max(1, min($peso[$i], $peso[$j]));
                $mismaLinea = ($c['Linea'] ?? '') === ($b['Linea'] ?? '');
                $mismoEq = ! empty($c['EquipoID']) && $c['EquipoID'] === ($b['EquipoID'] ?? null);
                $mismoUsu = ! empty($c['EmailSolicitante']) && $c['EmailSolicitante'] === ($b['EmailSolicitante'] ?? null);
                if (($comunes >= 2 && $sim >= 0.45) || ($fuerte && $mismaLinea) || ($comunes >= 1 && $mismaLinea && $sim >= 0.6) || ($comunes >= 1 && ($mismoEq || ($mismoUsu && $mismaLinea)) && $sim >= 0.25)) {
                    $une($i, $j);
                    if (($c['Reincidente'] ?? '') === 'Sí' || ($b['Reincidente'] ?? '') === 'Sí') {
                        $enlaces[$i] = $enlaces[$j] = true;
                    }
                }
            }
        }
        $grupos = [];
        foreach ($casos as $i => $c) {
            $grupos[$find($i)][] = $i;
        }
        $hoyT = $this->hoy->setTime(0, 0)->getTimestamp();
        $mitad = date('Y-m-d', (int) ($hoyT - $dias / 2 * 86400));
        $vida = (float) ($cfg['inv_vida_util_anios'] ?? 5) ?: 5;
        $invPorId = [];
        foreach ($inv as $e) {
            $invPorId[$e['ID']] = $e;
        }
        $lista = [];
        foreach ($grupos as $ix) {
            $cs = array_map(fn ($i) => $casos[$i], $ix);
            $k = count($cs);
            if ($k < $minimo && ! ($k >= 2 && array_filter($ix, fn ($i) => isset($enlaces[$i])))) {
                continue;
            }
            $cuentaPor = function (callable $f) use ($cs) {
                $m = [];
                foreach ($cs as $c) {
                    $v = $f($c);
                    if ($v !== '' && $v !== null) {
                        $m[$v] = ($m[$v] ?? 0) + 1;
                    }
                }
                arsort($m);
                $o = [];
                foreach ($m as $v => $nn) {
                    $o[] = ['v' => (string) $v, 'n' => $nn];
                }

                return $o;
            };
            $tf = [];
            foreach ($ix as $i) {
                foreach ($pal[$i] as $t => $x) {
                    $tf[$t] ??= ['n' => 0, 'w' => $x['w']];
                    $tf[$t]['n']++;
                }
            }
            $claves = array_keys(array_filter($tf, fn ($x) => $x['n'] >= (int) ceil($k / 2)));
            usort($claves, fn ($a, $b) => ($tf[$b]['n'] * $idf($b)) <=> ($tf[$a]['n'] * $idf($a)));
            $mejor = $cs;
            usort($mejor, function ($a, $b) use ($claves, $pal, $idx, $idf) {
                $sa = $sb = 0;
                foreach ($claves as $t) {
                    if (isset($pal[$idx[$a['ID']]][$t])) {
                        $sa += $idf($t);
                    }
                    if (isset($pal[$idx[$b['ID']]][$t])) {
                        $sb += $idf($t);
                    }
                }

                return ($sb <=> $sa) ?: strcmp((string) $b['Creado'], (string) $a['Creado']);
            });
            $mejor = $mejor[0];
            $usuarioDe = fn ($c) => mb_strtolower((string) (($c['EmailSolicitante'] ?? '') ?: ($c['Solicitante'] ?? '')));
            $usuarios = $cuentaPor($usuarioDe);
            $equipos = $cuentaPor(fn ($c) => $c['EquipoID'] ?? '');
            $empresas = $cuentaPor(fn ($c) => $c['Empresa'] ?? '');
            $lineas = $cuentaPor(fn ($c) => $c['Linea'] ?? '');
            $abiertos = count(array_filter($cs, [self::class, 'abierto']));
            $reab = count(array_filter($cs, fn ($c) => (int) ($c['Reaperturas'] ?? 0) > 0 || ($c['Reincidente'] ?? '') === 'Sí' || ! empty($c['CasoRelacionado'])));
            $fechas = array_map(fn ($c) => substr((string) $c['Creado'], 0, 10), $cs);
            sort($fechas);
            $ultimo = end($fechas);
            $primero = $fechas[0];
            $rec = count(array_filter($fechas, fn ($f) => $f >= $mitad));
            $ant = $k - $rec;
            $diasUlt = (int) round(($hoyT - strtotime($ultimo)) / 86400);
            $tendencia = $rec >= 2 && $ant === 0 ? 'nuevo' : ($rec > $ant * 1.3 + 0.5 ? 'sube' : ($rec < $ant * 0.7 - 0.5 ? 'baja' : 'estable'));
            $activo = $abiertos > 0 || $diasUlt <= 30;
            $horas = round(array_sum(array_map(fn ($c) => (float) ($c['Horas'] ?? 0), $cs)), 1);
            $costo = $verCostos ? round(array_sum(array_map(fn ($c) => (float) ($c['Costo'] ?? 0), $cs))) : null;
            $eqTop = $equipos[0] ?? null;
            $usuTop = $usuarios[0] ?? null;
            if ($eqTop && $eqTop['n'] >= ceil($k * 0.6) && $eqTop['n'] >= 2) {
                $e = $invPorId[$eqTop['v']] ?? [];
                $edad = $e ? $this->edad($e) : null;
                $tipo = 'Equipo';
                $causa = 'Se concentra en un solo equipo ('.(($e['Etiqueta'] ?? '') ?: $eqTop['v']).(! empty($e['Usuario']) ? ' de '.$e['Usuario'] : '').': '.$eqTop['n'].' de '.$k.' casos).';
                $accion = $edad !== null && $edad >= $vida ? 'El equipo ya cumplió su vida útil ('.Texto::num($edad, 1).' años): programar su reemplazo.' : 'Hacerle un diagnóstico y mantenimiento; si sigue fallando, evaluar su reposición.';
            } elseif (count($usuarios) >= 3 && $usuTop['n'] < $k * 0.5) {
                $tipo = 'Sistema o proceso';
                $causa = 'Lo reportan '.count($usuarios).' personas distintas: es una falla de fondo, no de un usuario.';
                $accion = 'Abrir un proyecto o ajuste para corregir la causa raíz y dejar la solución documentada para que el equipo no la repita caso a caso.';
            } elseif ($usuTop && $usuTop['n'] >= $k * 0.6) {
                $quien = '';
                foreach ($cs as $c) {
                    if ($usuarioDe($c) === $usuTop['v']) {
                        $quien = (string) ($c['Solicitante'] ?? '');
                        break;
                    }
                }
                $tipo = 'Usuario';
                $causa = 'Casi todos son de la misma persona ('.$quien.': '.$usuTop['n'].' de '.$k.').';
                $accion = 'Acompañarla o capacitarla en el tema; si usa siempre el mismo equipo, revisarlo.';
            } else {
                $tipo = 'Mixto';
                $causa = 'Lo reportan '.count($usuarios).' persona(s) en '.(count($equipos) ?: 'varios').' equipo(s): no apunta a un único origen.';
                $accion = 'Revisar los casos juntos y decidir si hay una causa común (aplicativo, red, configuración).';
            }
            if ($reab >= ceil($k * 0.4)) {
                $accion .= ' Varios se reabren o se ligan a otro caso: la solución anterior fue temporal, registrar la causa raíz al cerrarlos.';
            }
            $puntaje = $k * 2 + $abiertos * 3 + $horas * 0.5 + ($activo ? 5 : 0) + (in_array($tendencia, ['sube', 'nuevo'], true) ? 3 : 0);
            $ej = $cs;
            usort($ej, fn ($a, $b) => strcmp((string) $b['Creado'], (string) $a['Creado']));
            $lista[] = [
                'titulo' => $mejor['Asunto'] ?? '', 'palabras' => array_map(fn ($t) => $tf[$t]['w'], array_slice($claves, 0, 4)), 'casos' => $k,
                'personas' => count($usuarios), 'equipos' => count($equipos), 'abiertos' => $abiertos, 'horas' => $horas, 'costo' => $costo,
                'empresas' => array_map(fn ($x) => $x['v'].' ('.$x['n'].')', $empresas), 'linea' => $lineas[0]['v'] ?? '', 'primero' => $primero, 'ultimo' => $ultimo,
                'diasUltimo' => $diasUlt, 'tendencia' => $tendencia, 'activo' => $activo, 'tipo' => $tipo, 'causa' => $causa, 'accion' => $accion, 'puntaje' => $puntaje,
                'ejemplos' => array_map(fn ($c) => ['ID' => $c['ID'], '_id' => $c['_id'] ?? null, 'fecha' => substr((string) $c['Creado'], 0, 10), 'asunto' => $c['Asunto'] ?? '',
                    'estado' => $c['Estado'] ?? '', 'solicitante' => $c['Solicitante'] ?? '', 'empresa' => $c['Empresa'] ?? ''], array_slice($ej, 0, 12)),
            ];
        }
        usort($lista, fn ($a, $b) => $b['puntaje'] <=> $a['puntaje']);
        $total = array_sum(array_column($lista, 'casos'));

        return ['lista' => array_slice($lista, 0, 10), 'casosEnProblemas' => $total, 'problemasTotal' => count($lista)];
    }

    /** ejCasosPorEquipo_: por EquipoID o por el nombre del solicitante si tiene un solo portátil o equipo de mesa activo. */
    public static function casosPorEquipo(array $inv, array $casos): array
    {
        $porUsuario = [];
        foreach ($inv as $e) {
            if (($e['Estado'] ?? '') === 'Activo' && in_array($e['Tipo'] ?? '', ['Portátil', 'Equipo de mesa'], true) && trim((string) ($e['Usuario'] ?? '')) !== '') {
                $porUsuario[self::sinTild($e['Usuario'])][] = $e;
            }
        }
        $invPorId = [];
        foreach ($inv as $e) {
            $invPorId[$e['ID']] = $e;
        }
        $mapa = [];
        foreach ($casos as $c) {
            $eq = null;
            $directo = false;
            if (! empty($c['EquipoID']) && isset($invPorId[$c['EquipoID']])) {
                $eq = $invPorId[$c['EquipoID']];
                $directo = true;
            } else {
                $l = $porUsuario[self::sinTild($c['Solicitante'] ?? '')] ?? null;
                if ($l && count($l) === 1) {
                    $eq = $l[0];
                }
            }
            if (! $eq) {
                continue;
            }
            $mapa[$eq['ID']] ??= ['eq' => $eq, 'casos' => [], 'directos' => 0];
            $mapa[$eq['ID']]['casos'][] = $c;
            if ($directo) {
                $mapa[$eq['ID']]['directos']++;
            }
        }

        return $mapa;
    }

    /** ejRecurrentes_: usuarios, equipos y problemas de los últimos N días (por defecto recurrente_dias, tope 365). */
    public function recurrentes(array $casos, array $inv, array $cfg, bool $verCostos, ?int $diasOpc = null): array
    {
        $dias = $diasOpc && $diasOpc > 0 ? min(365, $diasOpc) : ((int) ($cfg['recurrente_dias'] ?? 90) ?: 90);
        $minimo = (int) ($cfg['recurrente_min_casos'] ?? 3) ?: 3;
        $desde = date('Y-m-d', $this->hoy->setTime(0, 0)->getTimestamp() - $dias * 86400);
        $casos = array_values(array_filter($casos, fn ($c) => substr((string) $c['Creado'], 0, 10) >= $desde && ! str_starts_with((string) ($c['Descripcion'] ?? ''), '[DEMO]')));
        $horas = fn ($cs) => round(array_sum(array_map(fn ($c) => (float) ($c['Horas'] ?? 0), $cs)), 1);
        $costo = fn ($cs) => $verCostos ? round(array_sum(array_map(fn ($c) => (float) ($c['Costo'] ?? 0), $cs))) : null;

        $pu = [];
        foreach ($casos as $c) {
            $k = mb_strtolower((string) (($c['EmailSolicitante'] ?? '') ?: ($c['Solicitante'] ?? '')));
            if ($k !== '') {
                $pu[$k][] = $c;
            }
        }
        $usuarios = [];
        foreach ($pu as $k => $cs) {
            if (count($cs) >= $minimo) {
                $usuarios[] = ['nombre' => ($cs[0]['Solicitante'] ?? '') ?: $k, 'email' => (string) ($cs[0]['EmailSolicitante'] ?? ''), 'empresa' => $cs[0]['Empresa'] ?? '',
                    'casos' => count($cs), 'horas' => $horas($cs), 'costo' => $costo($cs)];
            }
        }
        usort($usuarios, fn ($a, $b) => $b['casos'] <=> $a['casos']);
        $usuarios = array_slice($usuarios, 0, 8);

        $vida = (float) ($cfg['inv_vida_util_anios'] ?? 5) ?: 5;
        $repo = (float) ($cfg['inv_costo_reposicion'] ?? 0);
        $equipos = [];
        foreach (self::casosPorEquipo($inv, $casos) as $m) {
            $cs = $m['casos'];
            if (count($cs) < $minimo) {
                continue;
            }
            $e = $m['eq'];
            $edad = $this->edad($e);
            $anual = array_sum(array_map(fn ($c) => (float) ($c['Costo'] ?? 0), $cs)) * 365 / $dias;
            if ($edad !== null && $edad >= $vida) {
                [$rec, $motivo] = ['Reemplazar', 'Ya cumplió su vida útil ('.Texto::num($edad, 1).' años) y sigue dando casos.'];
            } elseif ($verCostos && $repo > 0 && $anual >= $repo * 0.5) {
                [$rec, $motivo] = ['Reemplazar', 'Atenderlo cuesta al año '.Texto::dinero($anual).', más de la mitad de reponerlo ('.Texto::dinero($repo).').'];
            } else {
                [$rec, $motivo] = ['Vigilar', count($cs).' casos en '.$dias.' días: revisar si es el equipo o el uso.'];
            }
            $equipos[] = ['ID' => $e['ID'], '_id' => $e['_id'] ?? null, 'etiqueta' => $e['Etiqueta'] ?? '', 'usuario' => $e['Usuario'] ?? '', 'empresa' => $e['Empresa'] ?? '', 'tipo' => $e['Tipo'] ?? '',
                'marca' => trim(($e['Marca'] ?? '').' '.($e['Modelo'] ?? '')), 'edad' => $edad === null ? null : round($edad, 1), 'casos' => count($cs), 'horas' => $horas($cs),
                'costo' => $costo($cs), 'anual' => $verCostos ? round($anual) : null, 'recomendacion' => $rec, 'motivo' => $motivo, 'directo' => $m['directos'] === count($cs)];
        }
        usort($equipos, fn ($a, $b) => (($a['recomendacion'] === 'Reemplazar' ? 0 : 1) <=> ($b['recomendacion'] === 'Reemplazar' ? 0 : 1)) ?: ($b['casos'] <=> $a['casos']));
        $equipos = array_slice($equipos, 0, 8);

        $pr = $this->problemas($casos, $inv, $cfg, $verCostos, $dias, $minimo);

        return ['dias' => $dias, 'minimo' => $minimo, 'desde' => $desde, 'totalCasos' => count($casos), 'usuarios' => $usuarios, 'equipos' => $equipos,
            'problemas' => $pr['lista'], 'casosEnProblemas' => $pr['casosEnProblemas'], 'problemasTotal' => $pr['problemasTotal'],
            'pctRepetidos' => $casos ? (int) round($pr['casosEnProblemas'] / count($casos) * 100) : 0,
            'ahorroPosible' => $verCostos ? round(array_sum(array_map(fn ($x) => $x['recomendacion'] === 'Reemplazar' ? (float) $x['anual'] : 0, $equipos))) : null];
    }
}
