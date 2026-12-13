<?php

namespace App\Modulos\Portal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Cliente;
use Illuminate\Support\Str;

class ClienteToken extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'CLIENTES_TOKENS';

    protected $primaryKey = 'CLTK_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CLTK_FECHACREADO';

    const UPDATED_AT = 'CLTK_FECHAMODIFICADO';

    const DELETED_AT = 'CLTK_FECHAELIMINADO';

    protected $casts = [
        'CLTK_EXPIRES_AT' => 'datetime',
    ];

    protected $fillable = [
        'CLTK_TOKEN',
        'CLTK_EXPIRES_AT',
        'CLTK_USED',
        'CLIE_ID',
        'CLTK_REQLOCATION',
        'PRFA_ID', // Auditoría 2026-12: prefactura a la que se liga el token
    ];

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }

    // Genera un token único
    public static function generateToken($clientId, $prefacturaId = null)
    {
        return self::create([
            'CLIE_ID' => $clientId,
            'PRFA_ID' => $prefacturaId, // Auditoría 2026-12: antes solo se ligaba al cliente
            'CLTK_TOKEN' => Str::random(64),
            'CLTK_EXPIRES_AT' => now()->addDays(5), // Expira en 5 días
        ]);
    }

    // Retorna si el token es válido
    public static function getToken($token, $clientId, $prefacturaId = null)
    {
        return static::vigente($token, $clientId, $prefacturaId)->first();
    }

    /** Auditoría 2026-12: igual que getToken pero bloquea la fila (usar dentro de una transacción) para no usarlo dos veces. */
    public static function getTokenParaUso($token, $clientId, $prefacturaId)
    {
        return static::vigente($token, $clientId, $prefacturaId)->lockForUpdate()->first();
    }

    protected static function vigente($token, $clientId, $prefacturaId)
    {
        return self::where('CLTK_TOKEN', (string) $token)
            ->where('CLIE_ID', $clientId)
            // Auditoría 2026-12: con prefactura, el token tiene que ser de esa prefactura (los viejos sin PRFA_ID no sirven).
            ->when($prefacturaId !== null, fn ($q) => $q->where('PRFA_ID', $prefacturaId))
            ->where('CLTK_EXPIRES_AT', '>=', now())
            ->where('CLTK_USED', false);
    }

    public function markAsUsed()
    {
        $location = getLocationRequest();
        $this->update([
            'CLTK_REQLOCATION' => $location['city'].', '.$location['country'],
            'CLTK_USED' => true,
        ]);
    }
}
