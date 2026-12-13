<?php

namespace App\Modulos\Indega\Backend\Servicios\Carga;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Carga;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Inventario\InventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\SapInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ClasificadorServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;

/**
 * Lo que muestra la pantalla Carga SAP, solo lectura:
 *  - turno():     marbetes del turno (sin archivar) por familia, unidades, rutas y si cuadran con el Cargue T2;
 *  - historial(): cada carga (IDG_CARGAS) con su avance, sacado de sus marbetes (IDG_MARBETES.CASA_ID);
 *  - previa():    antes de confirmar, a qué familia irá cada marbete, por camión, repetidos y productos sin maestro.
 */
class ResumenCargaServicio
{
    protected const ESTADOS = ['pending' => 'pendientes', 'active' => 'enCurso', 'completed' => 'listos', 'cancelled' => 'cancelados'];

    protected const COLUMNAS = ['MARB_ID', 'FAMI_ID', 'CASA_ID', 'MARB_ESTADO', 'MARB_ARCHIVADO', 'MARB_ARCHIVADOAT', 'MARB_RUTA', 'MARB_RUTANOMBRE',
        'MARB_CAMION', 'MARB_PALLET', 'MARB_TOTALUNIDADES'];

    // ─── Turno ───────────────────────────────────────────────────────────────

    public function turno(Bodega $b): array
    {
        $ms = Marbete::with('familia:FAMI_ID,FAMI_CODIGO,FAMI_NOMBRE')->where('BODE_ID', $b->BODE_ID)->delTurno()
            ->where('MARB_ESTADO', '!=', 'cancelled')->get(self::COLUMNAS);
        $familias = [];
        foreach ($ms->groupBy('FAMI_ID') as $id => $g) {
            $f = $g->first()->familia;
            $familias[] = ['id' => (int) $id, 'codigo' => $f?->FAMI_CODIGO, 'nombre' => $f?->FAMI_NOMBRE] + self::avance($g);
        }
        usort($familias, fn ($x, $y) => $y['pendientes'] <=> $x['pendientes'] ?: $y['marbetes'] <=> $x['marbetes'] ?: strcmp((string) $x['codigo'], (string) $y['codigo']));
        $rutas = self::rutas($ms->all());

        return self::avance($ms) + [
            'familias' => $familias,
            'rutas' => count($rutas),
            't2' => self::cuadreT2($rutas),
            'cargas' => $ms->pluck('CASA_ID')->filter()->unique()->sort()->values()->all(),
        ];
    }

    /** Conteo por estado y unidades de un grupo de marbetes. */
    public static function avance(iterable $ms): array
    {
        $o = ['marbetes' => 0, 'pendientes' => 0, 'enCurso' => 0, 'listos' => 0, 'cancelados' => 0, 'unidades' => 0, 'unidadesPendientes' => 0];
        foreach ($ms as $m) {
            $o['marbetes']++;
            if ($k = self::ESTADOS[$m->MARB_ESTADO] ?? null) {
                $o[$k]++;
            }
            $o['unidades'] += (int) $m->MARB_TOTALUNIDADES;
            if ($m->MARB_ESTADO === 'pending') {
                $o['unidadesPendientes'] += (int) $m->MARB_TOTALUNIDADES;
            }
        }

        return $o;
    }

    /**
     * Ruta (= camión) de un marbete: la misma clave con la que el Cargue T2 lo busca en el tablero; si no trae
     * ruta legible, la del camión.
     */
    public static function claveRuta(?string $ruta, ?string $rutaNombre, ?string $camion): ?string
    {
        $k = T2::claveDeMarbete($ruta, $rutaNombre);

        return $k ? 'r:'.$k['base'].'-'.($k['viaje'] ?? '') : T2::claveCamion($camion, $ruta);
    }

    /**
     * @param  Marbete[]  $ms
     * @return array<string,array{etiqueta:string,ruta:?string,rutaNombre:?string}> rutas distintas de los marbetes
     */
    protected static function rutas(array $ms): array
    {
        $out = [];
        foreach ($ms as $m) {
            $k = self::claveRuta($m->MARB_RUTA, $m->MARB_RUTANOMBRE, $m->MARB_CAMION);
            if ($k) {
                $out[$k] ??= ['etiqueta' => (string) ($m->MARB_RUTANOMBRE ?: $m->MARB_RUTA ?: $m->MARB_CAMION), 'ruta' => $m->MARB_RUTA, 'rutaNombre' => $m->MARB_RUTANOMBRE];
            }
        }

        return $out;
    }

    /** ¿Las rutas de los marbetes están en el tablero de Cargue T2 del día? (la misma búsqueda del muelle). */
    protected static function cuadreT2(array $rutas): array
    {
        $plan = ColaT2Servicio::contexto()['plan'] ?? null;
        if (! $plan || empty($plan['rutas'])) {
            return ['hayTablero' => false];
        }
        $plan = isset($plan['indice']) ? $plan : T2::conIndice($plan);
        $fuera = [];
        $vistas = [];
        foreach ($rutas as $r) {
            $t = T2::buscarRuta($plan, $r['ruta'], $r['rutaNombre']);
            if ($t) {
                $vistas[$t['codigo']] = true;
            } else {
                $fuera[] = $r['etiqueta'];
            }
        }
        sort($fuera, SORT_NATURAL);
        $sinMarbetes = array_values(array_map(fn ($r) => (string) $r['codigo'],
            array_filter($plan['rutas'], fn ($r) => ! isset($vistas[$r['codigo']]) && ($r['estado'] ?? null) !== T2::DESPACHADA)));

        return ['hayTablero' => true, 'fecha' => $plan['fecha'] ?? null, 'rutasTablero' => count($plan['rutas']),
            'enTablero' => count($rutas) - count($fuera), 'fuera' => $fuera, 'sinMarbetes' => $sinMarbetes];
    }

    // ─── Historial ───────────────────────────────────────────────────────────

    public function historial(Bodega $b, int $limite = 12): array
    {
        $cargas = Carga::where('BODE_ID', $b->BODE_ID)->orderByDesc('CASA_ID')->limit($limite)->get();
        $porCarga = Marbete::with('familia:FAMI_ID,FAMI_CODIGO,FAMI_NOMBRE')->whereIn('CASA_ID', $cargas->pluck('CASA_ID'))
            ->get(self::COLUMNAS)->groupBy('CASA_ID');
        $vistos = [];   // turno → nombre base del archivo → carga que lo trajo primero
        $out = [];
        foreach ($cargas->sortBy('CASA_ID') as $c) {
            $g = $porCarga->get($c->CASA_ID, collect());
            $archivados = $g->where('MARB_ARCHIVADO', true);
            $enTurno = $g->isNotEmpty() && $archivados->count() < $g->count();
            // Turno de la carga: el actual o el que se cerró (todos sus marbetes se archivan juntos al finalizar).
            $turno = $enTurno ? 'actual' : (($t = $archivados->max('MARB_ARCHIVADOAT')) ? substr((string) $t, 0, 16) : 'c'.$c->CASA_ID);
            $archivos = self::archivos($c->CASA_ARCHIVOS);
            $repite = [];
            foreach ($archivos as $a) {
                $n = self::nombreBase($a);
                if (isset($vistos[$turno][$n])) {
                    $repite[] = ['archivo' => $a, 'cargaId' => $vistos[$turno][$n]];
                }
                $vistos[$turno][$n] ??= $c->CASA_ID;
            }
            $fams = $g->where('MARB_ESTADO', '!=', 'cancelled')->groupBy('FAMI_ID')
                ->map(fn ($x) => ['codigo' => $x->first()->familia?->FAMI_CODIGO, 'nombre' => $x->first()->familia?->FAMI_NOMBRE, 'marbetes' => $x->count()])
                ->sortByDesc('marbetes')->values()->all();
            $out[] = [
                'id' => $c->CASA_ID,
                'fecha' => $c->ms('CASA_FECHACREADO'),
                'por' => $c->CASA_POR,
                'archivos' => $archivos,
                'marbetes' => (int) ($c->CASA_MARBETES ?? $g->count()),
                'unidades' => (int) ($c->CASA_UNIDADES ?? $g->sum('MARB_TOTALUNIDADES')),
                'rutas' => count(self::rutas($g->all())),
                'familias' => $fams,
                'familiasNuevas' => array_values($c->CASA_FAMILIASNUEVAS ?? []),
                'familiasActualizadas' => array_values($c->CASA_FAMILIASACTUALIZADAS ?? []),
                'avance' => self::avance($g) + ['archivados' => $archivados->count()],
                'enTurno' => $enTurno,
                'repite' => $repite,
            ];
        }

        return array_reverse($out);
    }

    /** Nombres de archivo guardados en CASA_ARCHIVOS («a.pdf, b.pdf»). */
    public static function archivos(?string $txt): array
    {
        return array_values(array_filter(array_map('trim', explode(', ', (string) $txt)), fn ($a) => $a !== ''));
    }

    /** Nombre para comparar archivos: sin mayúsculas, sin la copia «(1)» que agrega el navegador y con guiones iguales. */
    public static function nombreBase(string $archivo): string
    {
        $n = mb_strtolower(trim($archivo));
        $n = preg_replace('/[\x{2013}\x{2014}\x{2212}]/u', '-', $n);
        $n = preg_replace('/\s*\(\d+\)(?=\.[a-z0-9]+$|$)/u', '', $n);
        $n = preg_replace('/\s*-\s*copia(?=\.[a-z0-9]+$|$)/u', '', $n);

        return preg_replace('/\s+/u', ' ', $n);
    }

    // ─── Vista previa ────────────────────────────────────────────────────────

    /**
     * Qué pasaría al confirmar, sin guardar nada. Repite las reglas de ImportadorSapServicio::importar para saber
     * la familia de cada marbete (si cambian allá, cambian aquí): por «zona» → por pallet/ruta = un marbete;
     * familia escrita (MBT) → reglas de SKU/patrones → la zona del archivo.
     */
    public function previa(Bodega $b, array $rows, array $archivos = []): array
    {
        $familias = Familia::where('BODE_ID', $b->BODE_ID)->get();
        $conReglas = $familias->filter->tieneReglas();
        $auto = $conReglas->isNotEmpty();
        $nuevas = [];
        $actualizadas = [];
        $existente = function (string $codigo) use ($familias, &$nuevas) {
            if ($f = $familias->firstWhere('FAMI_CODIGO', $codigo)) {
                return ['codigo' => $f->FAMI_CODIGO, 'nombre' => $f->FAMI_NOMBRE, 'nueva' => false];
            }

            return isset($nuevas[$codigo]) ? ['codigo' => $codigo, 'nombre' => $nuevas[$codigo], 'nueva' => true] : null;
        };
        $crear = function (string $codigo, ?string $nombre) use (&$nuevas) {
            $nuevas[$codigo] ??= $nombre;

            return ['codigo' => $codigo, 'nombre' => $nuevas[$codigo], 'nueva' => true];
        };

        $porZona = [];
        foreach ($rows as $r) {
            $porZona[(string) $r['zona']][] = $r;
        }
        $marbetes = [];
        foreach ($porZona as $zona => $filas) {
            $zona = (string) $zona;
            $primera = $filas[0];
            $fija = null;
            if (! empty($primera['familiaFija'])) {
                $n = ClasificadorServicio::norm($primera['familia'] ?? $zona);
                $f = $familias->first(fn ($f) => $f->FAMI_CODIGO === $zona || ClasificadorServicio::norm($f->FAMI_CODIGO) === $n || ClasificadorServicio::norm($f->FAMI_NOMBRE) === $n);
                $fija = $f ? ['codigo' => $f->FAMI_CODIGO, 'nombre' => $f->FAMI_NOMBRE, 'nueva' => false] : null;
                if (! $fija) {
                    foreach ($nuevas as $c => $nom) {
                        if ($c === $zona || ClasificadorServicio::norm($c) === $n || ClasificadorServicio::norm($nom) === $n) {
                            $fija = ['codigo' => $c, 'nombre' => $nom, 'nueva' => true];
                            break;
                        }
                    }
                }
                $fija ??= $crear($zona, $primera['familia'] ?? $zona);
            } elseif (! $auto) {
                if (! $existente($zona)) {
                    $crear($zona, null);
                } elseif (! isset($nuevas[$zona])) {
                    $actualizadas[$zona] = true;
                }
            }
            $porPallet = [];
            foreach ($filas as $r) {
                $porPallet[($r['pallet'] ?? 'sin-pallet').'_'.($r['ruta'] ?? 'sin-ruta')][] = $r;
            }
            foreach ($porPallet as $fp) {
                $destino = $fija;
                if (! $destino && $auto) {
                    $f = ClasificadorServicio::familiaDe(array_map(fn ($r) => ['codigo' => (string) $r['codigo'], 'descripcion' => (string) ($r['descripcion'] ?? '')], $fp), $conReglas);
                    $destino = $f ? ['codigo' => $f->FAMI_CODIGO, 'nombre' => $f->FAMI_NOMBRE, 'nueva' => false] : ($existente($zona) ?? $crear($zona, null));
                    if ($f) {
                        $actualizadas[$f->FAMI_CODIGO] = true;
                    }
                }
                $destino ??= $existente($zona);
                $p = $fp[0];
                $marbetes[] = ['familia' => $destino, 'ruta' => $p['ruta'] ?? null, 'rutaNombre' => $p['rutaNombre'] ?? null, 'camion' => $p['camion'] ?? null,
                    'placa' => $p['placa'] ?? null, 'pallet' => $p['pallet'] ?? null, 'archivo' => $p['archivo'] ?? null,
                    'unidades' => (int) array_sum(array_map(fn ($r) => (float) $r['cantidad'], $fp)), 'lineas' => count($fp)];
            }
        }

        return [
            'marbetes' => count($marbetes),
            'unidades' => (int) array_sum(array_map(fn ($r) => (float) $r['cantidad'], $rows)),
            'lineas' => count($rows),
            'familias' => self::previaFamilias($marbetes, $actualizadas),
            'camiones' => self::previaCamiones($marbetes),
            'sinRuta' => count(array_filter($marbetes, fn ($m) => ! self::claveRuta($m['ruta'], $m['rutaNombre'], $m['camion']))),
            'repetidos' => $this->repetidos($b, $marbetes),
            'archivosRepetidos' => $this->archivosRepetidos($b, $archivos ?: array_values(array_unique(array_filter(array_column($rows, 'archivo'))))),
            'sinMaestro' => self::sinMaestro($b, $rows),
        ];
    }

    protected static function previaFamilias(array $marbetes, array $actualizadas): array
    {
        $out = [];
        foreach ($marbetes as $m) {
            $c = $m['familia']['codigo'];
            $out[$c] ??= $m['familia'] + ['marbetes' => 0, 'unidades' => 0, 'actualizada' => isset($actualizadas[$c])];
            $out[$c]['marbetes']++;
            $out[$c]['unidades'] += $m['unidades'];
        }
        usort($out, fn ($x, $y) => $y['unidades'] <=> $x['unidades']);

        return $out;
    }

    protected static function previaCamiones(array $marbetes): array
    {
        $plan = ColaT2Servicio::contexto()['plan'] ?? null;
        $plan = $plan && ! empty($plan['rutas']) ? (isset($plan['indice']) ? $plan : T2::conIndice($plan)) : null;
        $out = [];
        foreach ($marbetes as $m) {
            $k = self::claveRuta($m['ruta'], $m['rutaNombre'], $m['camion']);
            if (! $k) {
                continue;
            }
            if (! isset($out[$k])) {
                $t = $plan ? T2::buscarRuta($plan, $m['ruta'], $m['rutaNombre']) : null;
                $out[$k] = ['clave' => $k, 'etiqueta' => (string) ($m['rutaNombre'] ?: $m['ruta'] ?: $m['camion']), 'placa' => $m['placa'] ?: null,
                    'marbetes' => 0, 'unidades' => 0, 'familias' => [],
                    't2' => $plan ? ($t ? ['anden' => $t['anden'] ?? null, 'orden' => $t['orden'] ?? null, 'estado' => $t['estado'] ?? null] : false) : null];
            }
            $out[$k]['marbetes']++;
            $out[$k]['unidades'] += $m['unidades'];
            $out[$k]['familias'][$m['familia']['codigo']] = true;
            $out[$k]['placa'] ??= $m['placa'] ?: null;
        }
        $out = array_map(fn ($c) => ['familias' => count($c['familias'])] + $c, array_values($out));
        usort($out, fn ($x, $y) => strnatcmp($x['etiqueta'], $y['etiqueta']));

        return $out;
    }

    /** Marbetes de la vista previa que ya están en el turno: misma familia, ruta y pallet. */
    protected function repetidos(Bodega $b, array $marbetes): array
    {
        $ya = [];
        foreach (Marbete::with('familia:FAMI_ID,FAMI_CODIGO')->where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')
            ->get(self::COLUMNAS) as $m) {
            $ya[self::claveMarbete($m->familia?->FAMI_CODIGO, $m->MARB_RUTA, $m->MARB_RUTANOMBRE, $m->MARB_CAMION, $m->MARB_PALLET)] = $m->CASA_ID;
        }
        $n = 0;
        $ejemplos = [];
        $cargas = [];
        foreach ($marbetes as $m) {
            $k = self::claveMarbete($m['familia']['codigo'], $m['ruta'], $m['rutaNombre'], $m['camion'], $m['pallet']);
            if (array_key_exists($k, $ya)) {
                $n++;
                $cargas[$ya[$k]] = true;
                if (count($ejemplos) < 6) {
                    $ejemplos[] = trim($m['familia']['codigo'].' · '.($m['rutaNombre'] ?: $m['ruta'] ?: $m['camion']).($m['pallet'] ? ' · pallet '.$m['pallet'] : ''));
                }
            }
        }

        return ['n' => $n, 'ejemplos' => $ejemplos, 'cargas' => array_values(array_filter(array_keys($cargas)))];
    }

    protected static function claveMarbete(?string $familia, ?string $ruta, ?string $rutaNombre, ?string $camion, ?string $pallet): string
    {
        return mb_strtoupper((string) $familia).'|'.(self::claveRuta($ruta, $rutaNombre, $camion) ?? '-').'|'.mb_strtoupper(trim((string) $pallet));
    }

    /** Archivos con el mismo nombre que uno ya cargado en este turno (no se bloquea: solo se avisa). */
    protected function archivosRepetidos(Bodega $b, array $archivos): array
    {
        if (! $archivos) {
            return [];
        }
        $delTurno = Marbete::where('BODE_ID', $b->BODE_ID)->delTurno()->whereNotNull('CASA_ID')->distinct()->pluck('CASA_ID');
        $previos = [];
        foreach (Carga::whereIn('CASA_ID', $delTurno)->orderBy('CASA_ID')->get() as $c) {
            foreach (self::archivos($c->CASA_ARCHIVOS) as $a) {
                $previos[self::nombreBase($a)] ??= ['archivoPrevio' => $a, 'cargaId' => $c->CASA_ID, 'fecha' => $c->ms('CASA_FECHACREADO'), 'por' => $c->CASA_POR,
                    'marbetes' => (int) $c->CASA_MARBETES];
            }
        }
        $out = [];
        foreach (array_unique($archivos) as $a) {
            if ($p = $previos[self::nombreBase((string) $a)] ?? null) {
                $out[] = ['archivo' => $a] + $p;
            }
        }

        return $out;
    }

    /** Códigos que no están en el maestro de productos (al confirmar se crean solos en Inventario). */
    protected static function sinMaestro(Bodega $b, array $rows): array
    {
        if (! SapInventarioServicio::disponible()) {
            return ['disponible' => false, 'n' => 0, 'ejemplos' => []];
        }
        $skus = [];
        foreach ($rows as $r) {
            $s = InventarioServicio::normSku($r['codigo'] ?? '');
            if (preg_match('/^\d+$/', $s)) {   // como SapInventarioServicio::crearProductos: solo SKU numéricos
                $skus[$s] ??= (string) ($r['descripcion'] ?? '');
            }
        }
        $ya = [];
        foreach (array_chunk(array_map('strval', array_keys($skus)), 1000) as $parte) {
            $ya += MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', $parte)->pluck('MAPM_SKU')->flip()->all();
        }
        $faltan = array_diff_key($skus, $ya);
        $ej = [];
        foreach (array_slice($faltan, 0, 6, true) as $s => $d) {
            $ej[] = trim($s.' '.$d);
        }

        return ['disponible' => true, 'n' => count($faltan), 'ejemplos' => $ej];
    }
}
