<?php

namespace App\Modulos\Compras\Backend\Servicios;

use App\Integraciones\Sap\Sap;
use App\Integraciones\Sap\SapException;
use App\Modulos\Compras\Backend\Modelos\EnvioSap;
use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Trabajos\EnviarOrdenSap;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Envío de órdenes de compra a SAP:
 *   documento()  arma el JSON (PurchaseOrders) a partir de la orden y sus ítems;
 *   solicitar()  registra el envío y lo manda (en cola o en la misma petición);
 *   enviar()     hace el envío real con el conector configurado y guarda el resultado.
 */
class EnviosSapServicio
{
    /** Valida y arma el documento. Devuelve [documento, advertencias]. */
    public static function documento(Orden $orden, ?string $cardCode = null): array
    {
        $cfg = config('sap.documento');
        $orden->loadMissing(['items.producto', 'items.solicitud']);
        $items = $orden->items;
        $avisos = [];
        $conCodigo = $items->every(fn (Item $i) => $i->SITE_CODIGO && $i->SITE_CODIGO !== $cfg['codigo_otro']);
        $tipo = $cfg['tipo'] === 'auto' ? ($conCodigo ? 'items' : 'servicios') : $cfg['tipo'];

        $lineas = $items->map(function (Item $i) use ($cfg, $tipo, &$avisos) {
            $precio = $i->precioEstimado();
            if ($precio <= 0) {
                $avisos[] = "«{$i->SITE_DESCRIPCION}» no tiene precio.";
            }
            $l = $tipo === 'items'
                ? ['ItemCode' => $i->SITE_CODIGO, 'Quantity' => (float) $i->SITE_CANTIDAD, 'UnitPrice' => $precio]
                : ['ItemDescription' => mb_substr($i->SITE_DESCRIPCION, 0, 100), 'LineTotal' => round($i->SITE_CANTIDAD * $precio, 2)];
            if ($tipo === 'items' && $cfg['bodega']) {
                $l['WarehouseCode'] = $cfg['bodega'];
            }
            if ($v = $i->{$cfg['impuesto']} ?? null) {
                $l['TaxCode'] = $v;
            }
            if ($v = $i->{$cfg['cuenta']} ?? $i->producto?->CPRO_CUENTAMAYOR) {
                $l['AccountCode'] = $v;
            } elseif ($tipo === 'servicios') {
                $avisos[] = "«{$i->SITE_DESCRIPCION}» no tiene cuenta contable (obligatoria en órdenes de servicio).";
            }
            foreach ($cfg['dimensiones'] as $campoSap => $columna) {
                if ($v = $i->{$columna} ?? null) {
                    $l[$campoSap] = $v;
                }
            }
            if ($v = $i->{$cfg['proyecto']} ?? null) {
                $l['ProjectCode'] = $v;
            }
            $l['FreeText'] = mb_substr(trim(($i->SITE_DETALLE ?? '').' '.($i->solicitud?->codigo ?? '')), 0, 100) ?: null;

            return array_filter($l, fn ($v) => $v !== null && $v !== '');
        })->values()->all();

        $nit = preg_replace('/[^0-9]/', '', explode('-', (string) $orden->OCOM_NIT)[0]);
        $cardCode ??= $nit !== '' ? str_replace('{nit}', $nit, $cfg['socio']) : null;
        if (! $cardCode) {
            $avisos[] = 'El proveedor no tiene NIT; no se puede saber su código en SAP.';
        }

        $doc = array_filter([
            'CardCode' => $cardCode,
            'DocType' => $tipo === 'items' ? 'dDocument_Items' : 'dDocument_Service',
            'DocDate' => now()->toDateString(),
            'DocDueDate' => now()->addDays($cfg['dias_entrega'])->toDateString(),
            'NumAtCard' => $orden->codigo.'-'.$orden->OCOM_ID,
            'Comments' => mb_substr('EcoGestion '.$orden->codigo.' · '.$orden->OCOM_PROVEEDOR.($orden->OCOM_OBSERVACIONES ? ' · '.$orden->OCOM_OBSERVACIONES : ''), 0, 254),
            'DocumentLines' => $lineas,
        ], fn ($v) => $v !== null);

        if (config('sap.driver') === 'http' && config('sap.http.formato') === 'plano') {
            $doc = static::plano($orden) + ['CardCode' => $doc['CardCode'] ?? null, 'NumAtCard' => $doc['NumAtCard'], 'DocumentLines' => $doc['DocumentLines']];
        }

        return [$doc, array_values(array_unique($avisos))];
    }

    /** Formato simple de la versión anterior del conector (para APIs propias que ya lo usan). */
    public static function plano(Orden $orden): array
    {
        return [
            'empresa' => $orden->EMPL_ID, 'numero' => $orden->OCOM_NUMERO, 'codigo' => $orden->codigo,
            'fecha' => ($orden->OCOM_FECHACREADO ?? now())->format('Ymd'),
            'proveedor' => ['nombre' => $orden->OCOM_PROVEEDOR, 'nit' => $orden->OCOM_NIT, 'prov_id' => $orden->PROV_ID],
            'observaciones' => $orden->OCOM_OBSERVACIONES, 'moneda' => 'COP', 'total' => (float) $orden->OCOM_VALOR,
            'items' => $orden->items->map(fn (Item $i) => ['item' => $i->SITE_ID, 'codigo' => $i->SITE_CODIGO, 'detalle' => $i->SITE_DETALLE ?: $i->SITE_DESCRIPCION,
                'cantidad' => (float) $i->SITE_CANTIDAD, 'precio' => $i->precioEstimado(), 'solicitud' => $i->solicitud?->codigo])->all(),
        ];
    }

    /** Registra el envío y lo manda. Devuelve el registro actualizado. */
    public static function solicitar(Orden $orden): EnvioSap
    {
        $envio = DB::transaction(function () use ($orden) {
            $envio = EnvioSap::query()->lockForUpdate()->firstOrNew(['OCOM_ID' => $orden->OCOM_ID]);
            if ($envio->exists && in_array($envio->SAPE_ESTADO, ['enviado', 'enviando'], true)) {
                throw new SapException($envio->SAPE_ESTADO === 'enviado' ? 'Esta orden ya está en SAP (N.º '.$envio->SAPE_DOCNUM.').' : 'Esta orden se está enviando.');
            }
            $envio->fill(['EMPL_ID' => $orden->EMPL_ID, 'SAPE_ESTADO' => 'pendiente', 'SAPE_CONECTOR' => config('sap.driver'), 'SAPE_ERROR' => null])->save();

            return $envio;
        });

        if (config('sap.cola')) {
            EnviarOrdenSap::dispatch($envio->SAPE_ID);
        } else {
            static::enviar($envio);
        }

        return $envio->refresh();
    }

    /** Envío real. Lanza SapException si el error es reintentable (para que la cola reintente). */
    public static function enviar(EnvioSap $envio, bool $relanzar = false): EnvioSap
    {
        $orden = $envio->orden()->with('items.producto', 'items.solicitud')->firstOrFail();
        $envio->update(['SAPE_ESTADO' => 'enviando', 'SAPE_INTENTOS' => $envio->SAPE_INTENTOS + 1]);
        $base = Sap::baseDatos($orden->EMPL_ID);

        try {
            $conector = Sap::conector($envio->SAPE_CONECTOR);
            $card = null;
            if (config('sap.documento.buscar_socio_por_nit') && $orden->OCOM_NIT) {
                $card = $conector->buscarSocio($orden->OCOM_NIT, $base);
            }
            [$doc, $avisos] = static::documento($orden, $card);
            $envio->update(['SAPE_DOCUMENTO' => $doc, 'SAPE_CARDCODE' => $doc['CardCode'] ?? null, 'SAPE_BASEDATOS' => $base]);
            $plano = $envio->SAPE_CONECTOR === 'http' && config('sap.http.formato') === 'plano';
            if ((! $plano && empty($doc['CardCode'])) || empty($doc['DocumentLines'])) {
                throw new SapException(implode(' ', $avisos) ?: 'La orden no está completa para SAP.');
            }
            $r = $conector->crearOrdenCompra($doc, $base);
            $envio->update([
                'SAPE_ESTADO' => 'enviado', 'SAPE_DOCENTRY' => (string) $r['docentry'], 'SAPE_DOCNUM' => (string) ($r['docnum'] ?? $r['docentry']),
                'SAPE_RESPUESTA' => $r['respuesta'], 'SAPE_ERROR' => null, 'SAPE_FECHAENVIADO' => now(),
            ]);
            $orden->forceFill(['OCOM_SAPDOCNUM' => $envio->SAPE_DOCNUM])->saveQuietly();
        } catch (SapException $e) {
            $envio->update(['SAPE_ESTADO' => 'error', 'SAPE_ERROR' => $e->getMessage(), 'SAPE_RESPUESTA' => $e->respuesta ? ['cuerpo' => mb_substr($e->respuesta, 0, 4000)] : null]);
            Log::warning('SAP: no se pudo enviar '.$orden->codigo.': '.$e->getMessage());
            if ($relanzar && $e->reintentable) {
                throw $e;
            }
        } catch (\Throwable $e) {
            $envio->update(['SAPE_ESTADO' => 'error', 'SAPE_ERROR' => 'Error interno: '.$e->getMessage()]);
            report($e);
        }

        return $envio->refresh();
    }
}
