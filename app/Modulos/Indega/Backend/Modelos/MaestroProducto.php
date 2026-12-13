<?php

namespace App\Modulos\Indega\Backend\Modelos;

/** Una fila del maestro de productos: estándar de paletizado de un SKU (ver Services/Plan/Maestro). */
class MaestroProducto extends ModeloIndega
{
    /** Se reemplaza entero en cada subida: sin auditoría fila por fila. */
    public static $auditingDisabled = true;

    protected $table = 'IDG_MAESTRO_PRODUCTOS';

    protected $primaryKey = 'MAPM_ID';

    const CREATED_AT = 'MAPM_FECHACREADO';

    const UPDATED_AT = 'MAPM_FECHAMODIFICADO';

    const DELETED_AT = 'MAPM_FECHAELIMINADO';

    /** Columna ↔ clave corta del original (ItemMaestro). */
    public const CLAVES = ['MAPM_DESCRIPCION' => 'd', 'MAPM_UNIDADES' => 'u', 'MAPM_TENDIDO' => 't', 'MAPM_ALTURA' => 'a', 'MAPM_ESTIBA' => 'e',
        'MAPM_MEDIDA' => 'm', 'MAPM_TAMANO' => 'tam', 'MAPM_TIPO' => 'tipo', 'MAPM_ENVASE' => 'env', 'MAPM_SEGMENTO' => 'seg'];

    protected $fillable = ['BODE_ID', 'MAPM_SKU', 'MAPM_DESCRIPCION', 'MAPM_UNIDADES', 'MAPM_TENDIDO', 'MAPM_ALTURA', 'MAPM_ESTIBA', 'MAPM_MEDIDA', 'MAPM_TAMANO', 'MAPM_TIPO', 'MAPM_ENVASE', 'MAPM_SEGMENTO',
        'MAPM_EAN', 'MAPM_MANEJALOTE', 'MAPM_MANEJAVENCE', 'MAPM_ACTIVO'];

    protected $casts = ['MAPM_EAN' => 'array', 'MAPM_MANEJALOTE' => 'boolean', 'MAPM_MANEJAVENCE' => 'boolean', 'MAPM_ACTIVO' => 'boolean'];

    // ─── WMS (productos-wms.ts): unidad base = unidad (UN) ─────────────────────────────────────
    // Medida del Excel: CJ o PAQ (cajas / paquetes) o UN. «Unidades» = unidades por caja; «Estiba» = cajas
    // de una estiba llena. Sin medida se asume caja (así viene en SAP).

    /** Unidad mayor del producto (CJ, PAQ) o null si se maneja solo en unidades. */
    public function unidadMayor(): ?string
    {
        $m = mb_strtolower(trim((string) $this->MAPM_MEDIDA));
        $u = in_array($m, ['un', 'und', 'unidad'], true) ? 'UN' : (in_array($m, ['paq', 'paquete'], true) ? 'PAQ' : 'CJ');

        return $u !== 'UN' && $this->MAPM_UNIDADES ? $u : null;
    }

    /** Unidades base por unidad mayor y por pallet: {CJ|PAQ: n, PAL: n}. */
    public function conversiones(): array
    {
        $out = [];
        if ($mayor = $this->unidadMayor()) {
            $out[$mayor] = (int) $this->MAPM_UNIDADES;
            if ($this->MAPM_ESTIBA) {
                $out['PAL'] = (int) $this->MAPM_ESTIBA * (int) $this->MAPM_UNIDADES;
            }
        } elseif ($this->MAPM_ESTIBA && mb_strtolower(trim((string) $this->MAPM_MEDIDA)) === 'un') {
            $out['PAL'] = (int) $this->MAPM_ESTIBA;
        }

        return $out;
    }

    /** "8 CJ + 4 UN" (o solo unidades si no hay conversión de caja). */
    public function textoCantidad(int $unidades): string
    {
        if ($unidades < 0) {
            return '−'.$this->textoCantidad(-$unidades);
        }
        $mayor = $this->unidadMayor();
        if (! $mayor) {
            return "{$unidades} UN";
        }
        $f = (int) $this->MAPM_UNIDADES;
        $partes = array_filter([intdiv($unidades, $f) ? intdiv($unidades, $f)." {$mayor}" : null, $unidades % $f ? ($unidades % $f).' UN' : null]);

        return $partes ? implode(' + ', $partes) : '0 UN';
    }

    public function paraWms(): array
    {
        return [
            'sku' => $this->MAPM_SKU,
            'descripcion' => $this->MAPM_DESCRIPCION,
            'medida' => $this->MAPM_MEDIDA,
            'unidadMayor' => $this->unidadMayor(),
            'conversiones' => (object) $this->conversiones(),
            'ean' => $this->MAPM_EAN ?: [],
            'manejaLote' => (bool) $this->MAPM_MANEJALOTE,
            'manejaVencimiento' => (bool) $this->MAPM_MANEJAVENCE,
            'activo' => $this->MAPM_ACTIVO !== false,
        ];
    }

    /** Como ItemMaestro del original: {d, u?, t?, a?, e?, m?, tam?, tipo?, env?, seg?}. */
    public function item(): array
    {
        $out = [];
        foreach (self::CLAVES as $col => $k) {
            $v = $this->{$col};
            if ($v !== null && $v !== '') {
                $out[$k] = in_array($k, ['u', 't', 'a', 'e'], true) ? (int) $v : $v;
            }
        }

        return $out;
    }
}
