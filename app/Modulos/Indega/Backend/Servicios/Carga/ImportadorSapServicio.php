<?php

namespace App\Modulos\Indega\Backend\Servicios\Carga;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Carga;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Placa;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\SapInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ClasificadorServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\KitsServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\PlanArmadoServicio;
use Illuminate\Support\Facades\DB;

/**
 * Crea los marbetes de una Carga SAP (port de importSapData).
 *
 * Filas → por «zona» → por pallet/ruta = un marbete. Cada marbete cae en su familia:
 *  - formato MBT (familiaFija): la familia escrita en el marbete (se crea si no existe);
 *  - si hay familias con reglas (SKU / patrones): la que más productos acierte;
 *  - si no, o si ninguna acierta: la «zona» del archivo (se crea si no existe).
 * Todo en una transacción: o entra la carga completa o no entra nada.
 */
class ImportadorSapServicio
{
    /** @param array<int,array> $rows filas como las de LectorExcelSap / LectorPdfSap / LectorPdfMbt */
    public function importar(Bodega $b, array $rows, array $archivos = [], ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $res = DB::transaction(function () use ($b, $rows, $archivos, $actor) {
            $familias = Familia::where('BODE_ID', $b->BODE_ID)->get();
            $conReglas = $familias->filter->tieneReglas();
            $auto = $conReglas->isNotEmpty();
            $nuevas = [];
            $actualizadas = [];
            $inventario = [];   // FAMI_ID => [codigo => producto]

            $kitTipos = KitsServicio::tipos($b);
            $nKits = 0;
            $carga = Carga::create(['BODE_ID' => $b->BODE_ID, 'CASA_ARCHIVOS' => mb_substr(implode(', ', array_unique(array_filter($archivos ?: array_column($rows, 'archivo')))), 0, 500) ?: null,
                'CASA_POR' => $actor->nombre]);

            $crearFamilia = function (string $codigo, ?string $nombre, array $filas) use ($b, &$familias, &$nuevas) {
                $f = Familia::create(['BODE_ID' => $b->BODE_ID, 'FAMI_CODIGO' => $codigo, 'FAMI_NOMBRE' => $nombre, 'FAMI_SECTOR' => $filas[0]['sector'] ?? 'A',
                    'FAMI_ESTADO' => 'idle', 'FAMI_PRODUCTOS' => self::inventario($filas)]);
                $familias->push($f);
                $nuevas[] = $codigo;

                return $f;
            };

            $porZona = [];
            foreach ($rows as $r) {
                $porZona[(string) $r['zona']][] = $r;
            }

            $nMarbetes = 0;
            foreach ($porZona as $zona => $filas) {
                $zona = (string) $zona;
                $primera = $filas[0];
                $fija = ! empty($primera['familiaFija']);
                $familiaFija = null;
                if ($fija) {
                    $n = ClasificadorServicio::norm($primera['familia'] ?? $zona);
                    $familiaFija = $familias->first(fn ($f) => $f->FAMI_CODIGO === $zona || ClasificadorServicio::norm($f->FAMI_CODIGO) === $n || ClasificadorServicio::norm($f->FAMI_NOMBRE) === $n)
                        ?? $crearFamilia($zona, $primera['familia'] ?? $zona, $filas);
                }
                if (! $auto && ! $fija) {
                    $f = $familias->firstWhere('FAMI_CODIGO', $zona);
                    if ($f) {
                        $f->update(['FAMI_PRODUCTOS' => self::inventario($filas)]);
                        $actualizadas[] = $zona;
                    } else {
                        $crearFamilia($zona, null, $filas);
                    }
                }

                // Cada pallet/ruta es un marbete.
                $porPallet = [];
                foreach ($filas as $r) {
                    $porPallet[($r['pallet'] ?? 'sin-pallet').'_'.($r['ruta'] ?? 'sin-ruta')][] = $r;
                }
                foreach ($porPallet as $fp) {
                    $destino = $familiaFija;
                    if (! $destino && $auto) {
                        $destino = ClasificadorServicio::familiaDe(array_map(fn ($r) => ['codigo' => (string) $r['codigo'], 'descripcion' => (string) $r['descripcion']], $fp), $conReglas);
                        if ($destino) {
                            foreach ($fp as $r) {
                                $inventario[$destino->FAMI_ID][(string) $r['codigo']] ??= ['codigo' => (string) $r['codigo'], 'descripcion' => $r['descripcion'], 'cantidad' => $r['cantidad']];
                            }
                        } else {
                            // Sin coincidencia: queda en la zona del archivo para no perder datos.
                            $destino = $familias->firstWhere('FAMI_CODIGO', $zona) ?? $crearFamilia($zona, null, $fp);
                        }
                    }
                    $destino ??= $familias->firstWhere('FAMI_CODIGO', $zona);
                    $m = $this->crearMarbete($b, $carga, $destino, $fp);
                    // Kits y promociones: si trae el SKU de un tipo de kit, queda como marbete kit.
                    if ($kitTipos && KitsServicio::detectar($m, $kitTipos)) {
                        $nKits++;
                    }
                    $nMarbetes++;
                }
            }

            foreach ($inventario as $famId => $prods) {
                $f = $familias->firstWhere('FAMI_ID', $famId);
                $f?->update(['FAMI_PRODUCTOS' => array_values($prods)]);
                if ($f && ! in_array($f->FAMI_CODIGO, $actualizadas, true) && ! in_array($f->FAMI_CODIGO, $nuevas, true)) {
                    $actualizadas[] = $f->FAMI_CODIGO;
                }
            }

            $unidades = (int) array_sum(array_map(fn ($r) => (float) $r['cantidad'], $rows));
            $carga->update(['CASA_MARBETES' => $nMarbetes, 'CASA_UNIDADES' => $unidades, 'CASA_FAMILIASNUEVAS' => array_values(array_unique($nuevas)), 'CASA_FAMILIASACTUALIZADAS' => array_values(array_unique($actualizadas))]);
            $this->aprenderCajasPorCama($b, $rows);

            return ['cargaId' => $carga->CASA_ID, 'marbetes' => $nMarbetes, 'kits' => $nKits, 'unidades' => $unidades, 'zonasNuevas' => array_values(array_unique($nuevas)),
                'zonasActualizadas' => array_values(array_unique($actualizadas)), 'familias' => $familias->pluck('FAMI_ID')->all()];
        });

        $nuevasTxt = count($res['zonasNuevas']) ? ' · '.count($res['zonasNuevas']).' familia'.(count($res['zonasNuevas']) === 1 ? ' nueva' : 's nuevas') : '';
        BitacoraServicio::registrar($b->BODE_ID, 'sap_import', "Carga SAP: {$res['marbetes']} marbetes · ".number_format($res['unidades'], 0, ',', '.').' unidades'.$nuevasTxt,
            ['cantidad' => $res['unidades']], $actor);
        $marbetes = app(MarbetesServicio::class);
        foreach (Familia::whereIn('FAMI_ID', $res['familias'])->get() as $f) {
            $marbetes->refrescarEstadoFamilia($f);
        }
        // Inventario (WMS): productos que falten en el maestro y ubicación de picking de cada familia.
        // No mueve stock (los marbetes son lo que se despacha) y nunca detiene la carga.
        try {
            $res['inventario'] = app(SapInventarioServicio::class)->desdeMarbetes($b, $rows, $res['familias']);
            // Cada marbete descuenta del inventario lo que va a salir (puede quedar negativo mientras no haya
            // stock). Se hace después de responder para no demorar la carga.
            $casa = $res['cargaId'];
            app()->terminating(function () use ($casa) {
                $inv = app(MarbetesInventarioServicio::class);
                Marbete::with(['productos', 'familia'])->where('CASA_ID', $casa)->orderBy('MARB_ID')->chunk(200, fn ($ms) => $ms->each(fn ($m) => $inv->sincronizarSeguro($m)));
            });
        } catch (\Throwable $e) {
            report($e);
        }
        unset($res['familias']);
        TiempoReal::avisar($b->BODE_ID, 'carga', ['carga' => $res['cargaId']]);

        return $res;
    }

    protected function crearMarbete(Bodega $b, Carga $carga, Familia $f, array $filas): Marbete
    {
        $p = $filas[0];
        // Consecutivo por familia: M-{familia}-001, sin chocar con cargas anteriores.
        $n = Marbete::withTrashed()->where('FAMI_ID', $f->FAMI_ID)->where('MARB_CODIGO', 'like', "M-{$f->FAMI_CODIGO}-%")->count() + 1;
        $m = Marbete::create([
            'BODE_ID' => $b->BODE_ID, 'FAMI_ID' => $f->FAMI_ID, 'CASA_ID' => $carga->CASA_ID,
            'MARB_CODIGO' => 'M-'.$f->FAMI_CODIGO.'-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT),
            'MARB_RUTA' => $p['ruta'] ?? null, 'MARB_RUTANOMBRE' => $p['rutaNombre'] ?? null, 'MARB_PLACA' => Placa::oNula($p['placa'] ?? null),
            'MARB_ETIQUETA' => $p['etiqueta'] ?? null, 'MARB_PALLET' => $p['pallet'] ?? null, 'MARB_PALLETTOTAL' => $p['palletTotal'] ?? null,
            'MARB_FECHAENTREGA' => $p['fechaEntrega'] ?? null, 'MARB_FAMILIATEXTO' => $p['familia'] ?? null, 'MARB_CAMION' => $p['camion'] ?? null,
            'MARB_ESTADO' => 'pending', 'MARB_TOTALPRODUCTOS' => count($filas), 'MARB_TOTALUNIDADES' => (int) array_sum(array_column($filas, 'cantidad')),
        ]);
        foreach (array_values($filas) as $i => $r) {
            $m->todosLosProductos()->create([
                'MAPR_ORDEN' => $i + 1, 'MAPR_CODIGO' => (string) $r['codigo'], 'MAPR_DESCRIPCION' => mb_substr((string) $r['descripcion'], 0, 200),
                'MAPR_CANTIDAD' => (int) round($r['cantidad']), 'MAPR_ESTADO' => 'pending',
                'MAPR_CAMAS' => $r['camas'] ?? null, 'MAPR_SOBRA' => isset($r['camas']) ? ($r['sobra'] ?? 0) : null, 'MAPR_GRUPO' => $r['grupo'] ?? null,
            ]);
        }

        return $m;
    }

    protected static function inventario(array $filas): array
    {
        $out = [];
        foreach ($filas as $r) {
            $out[(string) $r['codigo']] ??= ['codigo' => (string) $r['codigo'], 'descripcion' => $r['descripcion'], 'cantidad' => $r['cantidad']];
        }

        return array_values($out);
    }

    /**
     * Formato MBT: aprende cuántas cajas caben por cama de cada SKU y de cada formato de caja (el
     * valor más repetido), para el plan por capas de los marbetes que no traen ese dato.
     */
    protected function aprenderCajasPorCama(Bodega $b, array $rows): void
    {
        $porSku = PlanArmadoServicio::aprenderCajasPorCama($rows);
        $porFormato = PlanArmadoServicio::aprenderCajasPorCamaFormato($rows);
        if (! $porSku && ! $porFormato) {
            return;
        }
        $b->ajustarConfig([
            'cajasPorCama' => array_replace((array) $b->cfg('cajasPorCama', []), $porSku),
            'cajasPorCamaFormato' => array_replace((array) $b->cfg('cajasPorCamaFormato', []), $porFormato),
        ]);
        $b->save();
    }
}
