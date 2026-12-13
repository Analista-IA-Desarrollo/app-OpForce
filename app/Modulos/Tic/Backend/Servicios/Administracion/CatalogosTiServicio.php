<?php

namespace App\Modulos\Tic\Backend\Servicios\Administracion;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\CatalogoTi;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Catálogos de la Plataforma TI (§1.8; pantalla nueva de §3.13): Cliente, Negocio, Tipo, Fase y las líneas de
 * soporte y de proyecto. Si una lista no tiene valores activos, el sistema usa los valores por defecto.
 */
class CatalogosTiServicio
{
    public const LISTAS = [
        'Cliente' => 'Clientes', 'Negocio' => 'Negocios', 'Tipo' => 'Tipos de caso', 'Fase' => 'Fases de tareas',
        'LineaSoporte' => 'Líneas de soporte', 'LineaProyecto' => 'Líneas de proyecto',
    ];

    /** @return array<string,Collection> */
    public function listas(): array
    {
        $todos = CatalogoTi::orderBy('TICT_ORDEN')->orderBy('TICT_VALOR')->get()->groupBy('TICT_LISTA');
        $out = [];
        foreach (array_keys(self::LISTAS) as $l) {
            $out[$l] = $todos[$l] ?? collect();
        }

        return $out;
    }

    public function guardar(array $d, ?CatalogoTi $c = null): CatalogoTi
    {
        $lista = (string) ($c?->TICT_LISTA ?? ($d['lista'] ?? ''));
        if (! isset(self::LISTAS[$lista])) {
            throw ValidationException::withMessages(['lista' => 'Lista no válida.']);
        }
        $valor = mb_substr(trim((string) ($d['valor'] ?? '')), 0, 100);
        if ($valor === '') {
            throw ValidationException::withMessages(['valor' => 'Escribe el valor.']);
        }
        $dup = CatalogoTi::withTrashed()->where('TICT_LISTA', $lista)->whereRaw('lower("TICT_VALOR") = ?', [mb_strtolower($valor)])
            ->when($c, fn ($q) => $q->where('TICT_ID', '!=', $c->TICT_ID))->first();
        if ($dup && ! $dup->trashed()) {
            throw ValidationException::withMessages(['valor' => '«'.$valor.'» ya está en la lista.']);
        }
        if ($dup && ! $c) {
            $dup->restore(); // se había borrado: se recupera
            $c = $dup;
        }
        $c ??= new CatalogoTi(['TICT_LISTA' => $lista, 'TICT_ORDEN' => (int) CatalogoTi::where('TICT_LISTA', $lista)->max('TICT_ORDEN') + 1]);
        $c->fill(['TICT_VALOR' => $valor, 'TICT_ACTIVO' => array_key_exists('activo', $d) ? in_array($d['activo'], ['1', 1, true, 'on'], true) : ($c->TICT_ACTIVO ?? true)]);
        if (isset($d['orden']) && $d['orden'] !== '') {
            $c->TICT_ORDEN = max(0, min(999, (int) $d['orden']));
        }
        $c->save();

        return $c;
    }

    /** Los valores por defecto de una lista (los que usa el sistema si se queda vacía). */
    public static function porDefecto(string $lista): array
    {
        return PlataformaTiCatalogo::CATALOGOS[$lista] ?? [];
    }
}
