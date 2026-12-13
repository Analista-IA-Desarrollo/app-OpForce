<?php

namespace App\Nucleo\Backend\Servicios\DatosPropios;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lee de la base actual los datos propios de OpForce (CatalogoDatosPropios) y los deja en un paquete .zip.
 * Los usuarios viajan por username y las referencias a producción por su clave natural. Solo lee.
 */
class ExportadorDatosPropios
{
    protected array $diccionarios = [];

    /** ids de usuarios mencionados por las filas exportadas (se exportan al final) */
    protected array $usuarios = [];

    protected array $reporte = ['tablas' => [], 'avisos' => [], 'archivos' => 0, 'archivosFaltan' => []];

    /** @param  string[]  $owners  usuarios a los que se les lleva el rol owner */
    public function __construct(protected array $owners = ['cgarcia']) {}

    public function exportar(string $ruta): array
    {
        $this->cargarDiccionarios();
        $paquete = PaqueteDatosPropios::crear($ruta);
        $tablas = [];
        $archivos = [];

        foreach (CatalogoDatosPropios::tablas() as $def) {
            if ($def['tabla'] === 'users') {
                continue; // al final, cuando se sabe quiénes se mencionan
            }
            if (! Schema::hasTable($def['tabla'])) {
                $this->reporte['avisos'][] = "{$def['tabla']}: no existe en esta base (se omite).";

                continue;
            }
            $filas = [];
            foreach ($this->leer($def) as $fila) {
                foreach ($def['refs'] as $col => $tipo) {
                    if ($tipo === 'usuario' && ! empty($fila[$col])) {
                        $this->usuarios[$fila[$col]] = true;
                    }
                }
                foreach ($def['archivos'] ?? [] as $col) {
                    if (! empty($fila[$col])) {
                        $archivos[$fila[$col]] = $def['tabla'];
                    }
                }
                [$fila, $avisos] = ReferenciasDatosPropios::aClaves($fila, $def['refs'], $this->diccionarios);
                foreach ($avisos as $col => $id) {
                    $this->reporte['avisos'][] = "{$def['tabla']}.{$col}: el id {$id} no existe en su tabla; viaja vacío.";
                }
                $filas[] = $fila;
            }
            $tablas[$def['tabla']] = $filas;
        }

        $usuarios = $this->leerUsuarios();
        $tablas = ['users' => $usuarios] + $tablas;

        foreach ($tablas as $tabla => $filas) {
            $paquete->escribirTabla($tabla, $filas);
            $this->reporte['tablas'][$tabla] = count($filas);
        }

        $disco = disco_archivos();
        foreach ($archivos as $archivo => $tabla) {
            if (! ReferenciasDatosPropios::rutaSegura($archivo)) {
                $this->reporte['avisos'][] = "{$tabla}: ruta de archivo no válida «{$archivo}» (se omite).";
            } elseif ($disco->exists($archivo)) {
                $paquete->escribirArchivo($archivo, $disco->get($archivo));
                $this->reporte['archivos']++;
            } else {
                $this->reporte['archivosFaltan'][] = "{$tabla}: {$archivo}";
            }
        }

        $paquete->escribirManifiesto([
            'formato' => CatalogoDatosPropios::FORMATO,
            'sistema' => 'OpForce',
            'creado' => now()->toIso8601String(),
            'origen' => ['base' => DB::connection()->getDatabaseName(), 'esquema' => DB::selectOne('select current_schema() as s')->s],
            'huellaLlave' => static::huellaLlave(),
            'owners' => $this->owners,
            'tablas' => $this->reporte['tablas'],
            'archivos' => $this->reporte['archivos'],
        ]);
        $paquete->cerrar();

        return $this->reporte;
    }

    /** Huella corta de APP_KEY: permite avisar si el destino usa otra llave, sin revelar la llave. */
    public static function huellaLlave(): string
    {
        return substr(hash('sha256', 'opforce-datos-propios|'.config('app.key')), 0, 12);
    }

    protected function cargarDiccionarios(): void
    {
        foreach (CatalogoDatosPropios::DICCIONARIOS as $tipo => [$tabla, $id, $clave]) {
            $this->diccionarios[$tipo] = Schema::hasTable($tabla)
                ? DB::table($tabla)->pluck($clave, $id)->map(fn ($v) => $v === null ? null : (string) $v)->all()
                : [];
        }
    }

    protected function leer(array $def): iterable
    {
        $t = $def['tabla'];
        if ($t === 'model_has_roles') {
            $q = DB::table('model_has_roles as m')->join('roles as r', 'r.id', '=', 'm.role_id')
                ->join('users as u', 'u.id', '=', 'm.model_id')
                ->where(fn ($w) => $w->where('r.name', 'like', CatalogoDatosPropios::PREFIJO_ROLES.'%')
                    ->orWhere(fn ($o) => $o->where('r.name', 'owner')->whereIn('u.username', $this->owners)))
                ->orderBy('r.name')->orderBy('u.username')
                ->select('m.*');
        } else {
            $q = DB::table($t);
            if ($def['pk']) {
                $q->orderBy($def['pk']);
            }
        }

        return $q->get()->map(fn ($f) => (array) $f)->all();
    }

    protected function leerUsuarios(): array
    {
        $omitir = CatalogoDatosPropios::tabla('users')['omitir'] ?? [];

        return DB::table('users')->whereIn('id', array_keys($this->usuarios))->orderBy('id')->get()
            ->map(fn ($u) => array_diff_key((array) $u, array_flip($omitir)))
            ->all();
    }
}
