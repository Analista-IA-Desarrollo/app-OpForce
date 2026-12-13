<?php

namespace App\Modulos\Tic\Backend\Servicios\Presupuesto;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Importacion\ConversionTi;
use App\Modulos\Tic\Backend\Servicios\Importacion\LectorLibro;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CostoCasoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PresupuestoServicio;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Carga anual del presupuesto (.xlsx con el mismo formato del Google Sheet: una pestaña por compañía y,
 * opcional, la pestaña FACTURAS). D18. Usa el parser del motor (PresupuestoServicio::leerPestana) con los
 * mismos textos de error del original. Reemplaza la nómina y los gastos del año; las facturas se agregan
 * sin duplicar (NIT + número).
 */
class CargaPresupuestoServicio
{
    public function __construct(protected PresupuestoServicio $motor = new PresupuestoServicio) {}

    /** Lee el libro y devuelve la vista previa: por compañía, colaboradores, gastos y totales; errores del parser. */
    public function leer(string $ruta): array
    {
        $libro = new LectorLibro($ruta);
        $out = ['empresas' => [], 'errores' => [], 'facturas' => null, 'pestanas' => $libro->nombres()];
        foreach (PlataformaTiCatalogo::EMPRESAS as $nombre) {
            if (! $libro->tiene($nombre)) {
                $out['errores'][] = 'En tu hoja de presupuesto no encontré la pestaña "'.$nombre.'". El nombre debe ser idéntico.';

                continue;
            }
            try {
                $e = $this->motor->leerPestana($nombre, $libro->filas($nombre));
                $v = $this->motor->vista([$e]);
                $out['empresas'][$nombre] = ['datos' => $e, 'colaboradores' => count($e['colaboradores']), 'gastos' => count($e['gastos']),
                    'nomina' => $v['nomina'], 'gastoOperativo' => $v['gastoOperativo'], 'total' => $v['total']];
            } catch (Throwable $ex) {
                $out['errores'][] = $nombre.': '.$ex->getMessage();
            }
        }
        if ($libro->tiene('FACTURAS')) {
            $out['facturas'] = $this->motor->leerFacturas($libro->filas('FACTURAS'));
        }

        return $out;
    }

    /** Guarda el presupuesto del año (reemplaza) y las facturas nuevas. Devuelve conteos. */
    public function guardar(string $ruta, int $anio, string $usuario): array
    {
        if ($anio < 2020 || $anio > 2100) {
            throw new RuntimeException('Año no válido.');
        }
        $l = $this->leer($ruta);
        if ($l['errores']) {
            throw new RuntimeException(implode(' ', $l['errores']));
        }
        $equipo = $this->equipo();
        $ahora = now();
        $res = ['colaboradores' => 0, 'gastos' => 0, 'facturasNuevas' => 0, 'facturasRepetidas' => 0, 'enlazados' => 0];
        DB::transaction(function () use ($l, $anio, $usuario, $ahora, $equipo, &$res) {
            foreach ($l['empresas'] as $nombre => $x) {
                $e = $x['datos'];
                $empl = ConfiguracionTiServicio::emplId($nombre);
                DB::table('TIC_PRESUPUESTO_NOMINA')->where('TPNO_ANIO', $anio)->where('TPNO_EMPRESA', $nombre)->delete();
                DB::table('TIC_PRESUPUESTO_GASTOS')->where('TPGA_ANIO', $anio)->where('TPGA_EMPRESA', $nombre)->delete();
                foreach ($e['colaboradores'] as $i => $c) {
                    $uid = null;
                    foreach ($equipo as $id => $n) {
                        if (CostoCasoServicio::mismoNombre($n, $c['nombre'])) {
                            $uid = $id;
                            break;
                        }
                    }
                    $res['enlazados'] += $uid ? 1 : 0;
                    $fila = ['TPNO_ANIO' => $anio, 'EMPL_ID' => $empl, 'TPNO_EMPRESA' => $nombre, 'TPNO_ORDEN' => $i + 1, 'TPNO_NOMBRE' => mb_substr($c['nombre'], 0, 150), 'TPNO_CARGO' => mb_substr((string) $c['cargo'], 0, 150) ?: null,
                        'TPNO_SALARIO' => $c['salario'], 'TPNO_AUXTRANSPORTE' => $c['auxTransporte'], 'TPNO_OTROAUXILIO' => $c['otroAuxilio'], 'TPNO_BONIFNOPREST' => $c['bonifNoPrest'], 'TPNO_BONIFPREST' => $c['bonifPrest'],
                        'TPNO_SALUD' => $c['aportes']['salud'], 'TPNO_PENSION' => $c['aportes']['pension'], 'TPNO_ARL' => $c['aportes']['arl'], 'TPNO_CAJA' => $c['aportes']['caja'], 'TPNO_ICBF' => $c['aportes']['icbf'], 'TPNO_SENA' => $c['aportes']['sena'],
                        'TPNO_CESANTIAS' => $c['prestacionesDetalle']['cesantias'], 'TPNO_INTCESANTIAS' => $c['prestacionesDetalle']['intCesantias'], 'TPNO_PRIMA' => $c['prestacionesDetalle']['prima'], 'TPNO_VACACIONES' => $c['prestacionesDetalle']['vacaciones'],
                        'TPNO_COSTOMENSUAL' => $c['costoMensual'], 'TPNO_MESINI' => $c['mesIni'], 'TPNO_MESFIN' => $c['mesFin'], 'USER_ID' => $uid,
                        'TPNO_CREADOPOR' => $usuario, 'TPNO_FECHACREADO' => $ahora];
                    foreach ($c['meses'] as $m => $v) {
                        $fila['TPNO_M'.str_pad((string) ($m + 1), 2, '0', STR_PAD_LEFT)] = $v;
                    }
                    DB::table('TIC_PRESUPUESTO_NOMINA')->insert($fila);
                    $res['colaboradores']++;
                }
                foreach ($e['gastos'] as $i => $g) {
                    $fila = ['TPGA_ANIO' => $anio, 'EMPL_ID' => $empl, 'TPGA_EMPRESA' => $nombre, 'TPGA_ORDEN' => $i + 1, 'TPGA_CATEGORIA' => mb_substr($g['categoria'], 0, 100),
                        'TPGA_CONCEPTO' => mb_substr($g['concepto'], 0, 200), 'TPGA_CREADOPOR' => $usuario, 'TPGA_FECHACREADO' => $ahora];
                    foreach ($g['meses'] as $m => $v) {
                        $fila['TPGA_M'.str_pad((string) ($m + 1), 2, '0', STR_PAD_LEFT)] = $v;
                    }
                    DB::table('TIC_PRESUPUESTO_GASTOS')->insert($fila);
                    $res['gastos']++;
                }
            }
            foreach ($l['facturas'] ?? [] as $f) {
                $this->factura($f, $usuario, $ahora) ? $res['facturasNuevas']++ : $res['facturasRepetidas']++;
            }
        });
        ConfiguracionTiServicio::guardar('anio_presupuesto', (string) $anio, $usuario);

        return $res;
    }

    /** Usuarios del equipo (ti-admin / ti-equipo) por id → nombre, para enlazar TPNO.USER_ID (costo hora). */
    public function equipo(): array
    {
        return DB::table('users')->whereNull('USER_FECHAELIMINADO')
            ->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->whereIn('roles.name', ['ti-admin', 'ti-equipo'])->select('model_id'))
            ->pluck('name', 'id')->all();
    }

    /** Inserta una fila de la pestaña FACTURAS si no existe (misma huella que el importador o mismo NIT + número). */
    protected function factura(array $f, string $usuario, $ahora): bool
    {
        $clave = hash('sha256', implode('|', [$f['Mensaje'], $f['NIT'], $f['Factura'], $f['Fecha'], round($f['Total'], 2)]));
        $existe = DB::table('TIC_FACTURAS')->where('TIFA_CLAVEIMPORTACION', $clave)->exists()
            || ($f['Factura'] !== '' && $f['NIT'] !== '' && DB::table('TIC_FACTURAS')->whereNull('TIFA_FECHAELIMINADO')->where('TIFA_NIT', $f['NIT'])->where('TIFA_NUMERO', $f['Factura'])->exists());
        if ($existe) {
            return false;
        }
        $empresa = ConfiguracionTiServicio::empresaCanonica($f['Compania']) ?: null;
        DB::table('TIC_FACTURAS')->insert([
            'TIFA_FECHA' => $f['Fecha'] ?: null, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa), 'TIFA_EMPRESA' => $empresa ? mb_substr($empresa, 0, 80) : null,
            'TIFA_PROVEEDOR' => mb_substr($f['Proveedor'], 0, 200) ?: null, 'TIFA_NIT' => mb_substr($f['NIT'], 0, 20) ?: null, 'TIFA_NUMERO' => mb_substr($f['Factura'], 0, 40),
            'TIFA_CATEGORIA' => mb_substr($f['Categoria'], 0, 100) ?: null, 'TIFA_CONCEPTO' => mb_substr($f['Concepto'], 0, 200) ?: null,
            'TIFA_SUBTOTAL' => $f['Subtotal'], 'TIFA_IVA' => $f['IVA'], 'TIFA_TOTAL' => $f['Total'],
            'TIFA_ESTADO' => ConversionTi::deLista($f['Estado'], ['Procesada', 'Por revisar', 'Por clasificar', 'Ignorada'], 'Procesada'),
            'TIFA_ORIGEN' => mb_substr($f['Origen'], 0, 300) ?: 'Carga del presupuesto', 'TIFA_MENSAJEID' => mb_substr($f['Mensaje'], 0, 40) ?: null,
            'TIFA_CLAVEIMPORTACION' => $clave, 'TIFA_CREADOPOR' => $usuario, 'TIFA_FECHACREADO' => $ahora,
        ]);

        return true;
    }
}
