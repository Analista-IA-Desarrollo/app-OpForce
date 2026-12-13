<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Movimiento de inventario (kardex del WMS, WMS-FASE1 §2.4). Solo se agrega: nadie lo edita ni lo borra
 * (además de este modelo, un trigger de la base lo impide). La suma de entradas menos salidas por ubicación,
 * SKU y lote da el saldo de IDG_STOCK.
 */
class Kardex extends Model
{
    protected $table = 'IDG_KARDEX';

    protected $primaryKey = 'KARD_ID';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    const TIPOS = ['carga_inicial' => 'Carga inicial', 'ajuste_entrada' => 'Ajuste de entrada', 'ajuste_salida' => 'Ajuste de salida',
        'traslado' => 'Traslado', 'bloqueo' => 'Bloqueo', 'desbloqueo' => 'Desbloqueo',
        'salida_marbete' => 'Salida por marbete', 'reverso_marbete' => 'Reverso de marbete', 'devolucion' => 'Devolución'];

    protected $fillable = ['BODE_ID', 'KARD_TIPO', 'KARD_SKU', 'KARD_LOTE', 'KARD_VENCE', 'KARD_CANTIDAD', 'KARD_DESDE', 'KARD_HACIA',
        'KARD_SALDODESDE', 'KARD_SALDOHACIA', 'KARD_MOTIVO', 'KARD_DOCREF', 'KARD_CLAVE', 'USER_ID', 'KARD_ACTOR', 'KARD_FECHA'];

    protected $casts = ['KARD_CANTIDAD' => 'integer', 'KARD_SALDODESDE' => 'integer', 'KARD_SALDOHACIA' => 'integer', 'KARD_FECHA' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El kardex no se edita.'));
        static::deleting(fn () => throw new LogicException('El kardex no se borra.'));
    }

    public function paraVista(): array
    {
        return [
            'id' => $this->KARD_ID,
            'tipo' => $this->KARD_TIPO,
            'tipoTexto' => self::TIPOS[$this->KARD_TIPO] ?? $this->KARD_TIPO,
            'sku' => $this->KARD_SKU,
            'lote' => $this->KARD_LOTE,
            'vence' => $this->KARD_VENCE,
            'cantidad' => (int) $this->KARD_CANTIDAD,
            'desde' => $this->KARD_DESDE,
            'hacia' => $this->KARD_HACIA,
            'saldoDesde' => $this->KARD_SALDODESDE,
            'saldoHacia' => $this->KARD_SALDOHACIA,
            'motivo' => $this->KARD_MOTIVO,
            'docRef' => $this->KARD_DOCREF,
            'actor' => $this->KARD_ACTOR,
            'fecha' => $this->KARD_FECHA?->getTimestampMs(),
        ];
    }
}
