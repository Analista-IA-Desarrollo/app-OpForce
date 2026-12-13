<?php

namespace App\Nucleo\Backend\Servicios\DatosPropios;

use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Carga un paquete de datos propios en la base actual, DESPUÉS de `php artisan migrate`.
 *
 * - Todo en una transacción: si algo falla no queda nada a medias. Con $simular se deshace al final.
 * - Idempotente: cada fila se busca por su clave natural; si ya está, se actualiza (modo sincronizar) o se deja
 *   (modo solo_crear). Una segunda importación no crea nada.
 * - Nunca borra datos de producción. La única tabla que se reemplaza es NAVEGACION (el menú), salvo $conservarMenu.
 * - Los archivos se escriben en disco_archivos() después de confirmar la transacción y solo si faltan o cambiaron.
 */
class ImportadorDatosPropios
{
    protected array $diccionarios = [];

    /** tabla => [id origen => id destino] */
    protected array $mapas = [];

    protected array $reporte = ['tablas' => [], 'avisos' => [], 'archivos' => ['creados' => 0, 'actualizados' => 0, 'iguales' => 0]];

    protected string $esquema;

    public function __construct(
        protected PaqueteDatosPropios $paquete,
        protected bool $simular = false,
        protected bool $sinIndega = false,
        protected bool $conservarMenu = false,
    ) {}

    public function importar(): array
    {
        $manifiesto = $this->paquete->manifiesto();
        $this->esquema = DB::selectOne('select current_schema() as s')->s;
        if (($manifiesto['huellaLlave'] ?? null) !== ExportadorDatosPropios::huellaLlave()) {
            $this->reporte['avisos']['APP_KEY del destino distinta a la del origen: los tokens de Mi correo (CORREO_ASISTENTES) '
                .'no se podrán leer y cada persona tendrá que volver a conectar su Gmail.'] = 1;
        }

        DB::beginTransaction();
        try {
            $this->cargarDiccionarios();
            foreach (CatalogoDatosPropios::tablas() as $def) {
                if (! $this->paquete->tiene($def['tabla'])) {
                    continue;
                }
                if ($this->sinIndega && $def['grupo'] === 'indega') {
                    $this->reporte['tablas'][$def['tabla']] = ['paquete' => count($this->paquete->filas($def['tabla'])), 'omitida' => '--sin-indega'];

                    continue;
                }
                if ($def['tabla'] === 'NAVEGACION' && $this->conservarMenu) {
                    $this->reporte['tablas']['NAVEGACION'] = ['paquete' => count($this->paquete->filas('NAVEGACION')), 'omitida' => '--conservar-menu'];

                    continue;
                }
                if (! Schema::hasTable($def['tabla'])) {
                    throw new RuntimeException("La tabla {$def['tabla']} no existe en el destino: ¿se corrió `php artisan migrate --force`?");
                }
                $def['modo'] === 'reemplazar' ? $this->reemplazar($def) : $this->sincronizar($def);
            }
            $this->simular ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->archivos();
        if (! $this->simular) {
            MenuNavegacionServicio::limpiarCache();
            if (class_exists(PermissionRegistrar::class)) {
                app(PermissionRegistrar::class)->forgetCachedPermissions();
            }
        }

        return $this->reporte;
    }

    /* ------------------------------------------------------------------ tablas */

    protected function sincronizar(array $def): void
    {
        $tabla = $def['tabla'];
        $pk = $def['pk'];
        $columnas = $this->columnas($tabla);
        $cuenta = ['paquete' => 0, 'creadas' => 0, 'actualizadas' => 0, 'iguales' => 0, 'omitidas' => 0];
        $destino = [];
        foreach (DB::table($tabla)->get() as $n => $f) {
            $destino[$pk === null ? $n : $f->{$pk}] = (array) $f;
        }
        $indice = ReferenciasDatosPropios::indexar($destino, $def['claves'], null);
        $tomadas = [];
        $diferidas = [];
        $sinColumna = [];

        foreach ($this->paquete->filas($tabla) as $original) {
            $cuenta['paquete']++;
            $idOrigen = $pk !== null ? ($original[$pk] ?? null) : null;
            $r = ReferenciasDatosPropios::aIds($original, $def['refs'], $this->diccionarios, $this->mapas, $tabla);
            $fila = ReferenciasDatosPropios::renombrarProducto($r['fila'], $def['renombrar'] ?? []);
            unset($fila[$pk ?? '']);
            foreach (array_keys($fila) as $col) {
                if (! isset($columnas[$col])) {
                    $sinColumna[$col] = true;
                    unset($fila[$col]);
                }
            }
            // Referencias que no existen en el destino: quedan vacías; si la columna es obligatoria, la fila no entra.
            $obligatoria = array_filter(array_keys($r['sinResolver']), fn ($c) => isset($columnas[$c]) && ! $columnas[$c]);
            foreach ($r['sinResolver'] as $col => $valor) {
                $this->aviso($tabla, "{$col} = «{$valor}» no existe en el destino".($obligatoria ? '; la fila no se carga' : '; queda vacío'));
            }
            if ($obligatoria) {
                $cuenta['omitidas']++;

                continue;
            }

            $existente = ReferenciasDatosPropios::buscar($fila, $def['claves'], $indice, $tomadas);
            if ($existente !== null) {
                $tomadas[$existente] = true;
                if ($tabla === 'users' && ($destino[$existente]['username'] ?? null) !== ($fila['username'] ?? null)) {
                    $this->aviso($tabla, "«{$fila['username']}» se enlaza con el usuario existente «{$destino[$existente]['username']}» (mismo correo o cédula)");
                }
                $cambios = $def['modo'] === 'sincronizar'
                    ? ReferenciasDatosPropios::diferencias($destino[$existente], $fila, array_keys($r['diferidas']))
                    : [];
                if ($cambios) {
                    $this->donde(DB::table($tabla), $def, $existente, $destino[$existente])
                        ->update(array_intersect_key($fila, array_flip($cambios)));
                    $cuenta['actualizadas']++;
                } else {
                    $cuenta['iguales']++;
                }
                $idDestino = $existente;
            } else {
                // Valores únicos que en el destino ya tiene otra fila (p. ej. el correo de un usuario de producción).
                foreach ($def['unicos'] ?? [] as $col) {
                    $ocupados = array_column($destino, $col);
                    $libre = ReferenciasDatosPropios::valorLibre($fila[$col] ?? null, $ocupados);
                    if ($libre !== ($fila[$col] ?? null)) {
                        $this->aviso($tabla, '«'.($fila['username'] ?? '')."»: {$col} «{$fila[$col]}» ya lo tiene otro registro del destino; "
                            ."se crea con «{$libre}» (revisar a mano)");
                        $fila[$col] = $libre;
                    }
                }
                if ($pk === null) {
                    DB::table($tabla)->insert($fila);
                    $idDestino = 'n'.count($destino);
                } elseif ($def['conservarId'] && $idOrigen !== null && ! isset($destino[$idOrigen])) {
                    DB::table($tabla)->insert([$pk => $idOrigen] + $fila);
                    $idDestino = $idOrigen;
                    $this->ajustarSecuencia($tabla, $pk); // que los ids siguientes no choquen con este
                } else {
                    $idDestino = DB::table($tabla)->insertGetId($fila, $pk);
                }
                $destino[$idDestino] = $pk === null ? $fila : [$pk => $idDestino] + $fila;
                ReferenciasDatosPropios::agregarAlIndice($indice, $fila, $def['claves'], $idDestino);
                $tomadas[$idDestino] = true;
                $cuenta['creadas']++;
            }
            if ($pk !== null && $idOrigen !== null) {
                $this->mapas[$tabla][$idOrigen] = $idDestino;
            }
            if (isset($def['provee'])) {
                [$dic, $col] = $def['provee'];
                if (isset($original[$col])) {
                    $this->diccionarios[$dic][(string) $original[$col]] = $idDestino;
                }
            }
            foreach ($r['diferidas'] as $col => $valor) {
                $diferidas[] = [$idDestino, $col, $valor];
            }
        }

        // Referencias a la misma tabla (p. ej. caso relacionado): cuando ya están todos los ids.
        foreach ($diferidas as [$id, $col, $valorOrigen]) {
            $nuevo = $this->mapas[$tabla][$valorOrigen] ?? null;
            if ($nuevo === null) {
                $this->aviso($tabla, "{$col} = {$valorOrigen} no está en el paquete; queda vacío");
            }
            if (! ReferenciasDatosPropios::iguales($destino[$id][$col] ?? null, $nuevo)) {
                DB::table($tabla)->where($pk, $id)->update([$col => $nuevo]);
            }
        }
        foreach (array_keys($sinColumna) as $col) {
            $this->aviso($tabla, "la columna {$col} no existe en el destino; se ignora");
        }
        $this->reporte['tablas'][$tabla] = $cuenta;
    }

    /** NAVEGACION: el menú queda exactamente como en el paquete (mismos ids, porque NAVE_PADRE apunta a ellos). */
    protected function reemplazar(array $def): void
    {
        $tabla = $def['tabla'];
        $pk = $def['pk'];
        $columnas = $this->columnas($tabla);
        $filas = [];
        foreach ($this->paquete->filas($tabla) as $original) {
            $r = ReferenciasDatosPropios::aIds($original, $def['refs'], $this->diccionarios, $this->mapas, $tabla);
            foreach ($r['sinResolver'] as $col => $valor) {
                $this->aviso($tabla, "{$col} = «{$valor}» no existe en el destino; queda vacío");
            }
            $filas[$original[$pk]] = array_intersect_key(ReferenciasDatosPropios::renombrarProducto($r['fila'], $def['renombrar'] ?? []), $columnas);
        }
        $actuales = DB::table($tabla)->orderBy($pk)->get()->keyBy($pk)->map(fn ($f) => (array) $f)->all();
        $iguales = count($actuales) === count($filas);
        foreach ($filas as $id => $f) {
            if (! $iguales) {
                break;
            }
            $iguales = isset($actuales[$id]) && ! ReferenciasDatosPropios::diferencias($actuales[$id], $f);
        }
        if ($iguales) {
            $this->reporte['tablas'][$tabla] = ['paquete' => count($filas), 'iguales' => count($filas)];

            return;
        }
        DB::table($tabla)->delete();
        foreach (array_chunk($filas, 200) as $lote) {
            DB::table($tabla)->insert(array_values($lote));
        }
        $this->ajustarSecuencia($tabla, $pk);
        $this->reporte['tablas'][$tabla] = ['paquete' => count($filas), 'reemplazada' => 'antes '.count($actuales).' filas, ahora '.count($filas)];
    }

    /* ------------------------------------------------------------------ archivos */

    protected function archivos(): void
    {
        $disco = disco_archivos();
        foreach ($this->paquete->archivos() as $ruta) {
            if (! ReferenciasDatosPropios::rutaSegura($ruta)) {
                $this->aviso('archivos', "ruta no válida «{$ruta}»; se omite");

                continue;
            }
            $contenido = $this->paquete->contenidoArchivo($ruta);
            if (! $disco->exists($ruta)) {
                $clave = 'creados';
            } elseif ($disco->size($ruta) !== strlen($contenido) || $disco->get($ruta) !== $contenido) {
                $clave = 'actualizados';
            } else {
                $clave = 'iguales';
            }
            if ($clave !== 'iguales' && ! $this->simular) {
                $disco->put($ruta, $contenido);
            }
            $this->reporte['archivos'][$clave]++;
        }
    }

    /* ------------------------------------------------------------------ apoyo */

    protected function cargarDiccionarios(): void
    {
        foreach (CatalogoDatosPropios::DICCIONARIOS as $tipo => [$tabla, $id, $clave]) {
            $this->diccionarios[$tipo] = [];
            if (! Schema::hasTable($tabla)) {
                continue;
            }
            foreach (DB::table($tabla)->whereNotNull($clave)->orderBy($id)->get([$id, $clave]) as $f) {
                $this->diccionarios[$tipo][(string) $f->{$clave}] ??= $f->{$id};
            }
        }
    }

    /** columna => admite nulos */
    protected function columnas(string $tabla): array
    {
        return collect(DB::select(
            'select column_name, is_nullable from information_schema.columns where table_schema = ? and table_name = ?',
            [$this->esquema, $tabla]
        ))->mapWithKeys(fn ($c) => [$c->column_name => $c->is_nullable === 'YES'])->all();
    }

    protected function donde($q, array $def, int|string $id, array $fila)
    {
        if ($def['pk'] !== null) {
            return $q->where($def['pk'], $id);
        }
        foreach ($def['claves'][0] as $c) {
            $q->where($c, $fila[$c]);
        }

        return $q;
    }

    protected function ajustarSecuencia(string $tabla, string $pk): void
    {
        $sec = DB::selectOne('select pg_get_serial_sequence(?, ?) as s', ['"'.$tabla.'"', $pk])->s ?? null;
        if (! $sec) {
            return;
        }
        $max = (int) DB::table($tabla)->max($pk);
        $ultimo = (int) DB::selectOne("select last_value as v from {$sec}")->v;
        if ($max > $ultimo) {
            DB::select('select setval(?, ?)', [$sec, $max]);
        }
    }

    protected function aviso(string $tabla, string $texto): void
    {
        $clave = "{$tabla}: {$texto}";
        $this->reporte['avisos'][$clave] = ($this->reporte['avisos'][$clave] ?? 0) + 1;
    }
}
