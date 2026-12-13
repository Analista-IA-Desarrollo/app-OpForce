<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

/**
 * Reglas de los movimientos de inventario del WMS (port de backend/services/inventario-reglas.ts, WMS-FASE1 §3).
 * Lógica PURA: no toca la base. InventarioServicio lee en una transacción el producto, las ubicaciones y los
 * saldos que toca el movimiento, llama a `aplicar` y escribe lo que devuelve. Si devuelve error, no escribe nada.
 *
 * Invariantes:
 *  - nunca deja un saldo negativo (salvo los marbetes, y el ajuste de un conteo físico hasta lo que los marbetes
 *    vivos tienen comprometido en esa posición: `$ctx['comprometido']`, lo pone el servicio); un saldo que llega a 0 se borra;
 *  - no mueve stock desde ni hacia una ubicación que no esté activa;
 *  - lote / vencimiento obligatorios según el producto;
 *  - motivo obligatorio en ajustes, bloqueos y desbloqueos;
 *  - en el kardex todo movimiento sale de `desde` y entra a `hacia` con la misma cantidad (en bloqueo y
 *    desbloqueo desde = hacia, neto 0): la suma del kardex por ubicación siempre da el saldo.
 */
final class ReglasInventario
{
    const CANTIDAD_MAXIMA = 1_000_000_000;

    const ENTRADAS = ['carga_inicial', 'ajuste_entrada', 'reverso_marbete', 'devolucion'];

    const SALIDAS = ['ajuste_salida', 'salida_marbete'];

    const DE_ESTADO = ['bloqueo', 'desbloqueo'];

    const TIPOS = ['carga_inicial', 'ajuste_entrada', 'ajuste_salida', 'traslado', 'bloqueo', 'desbloqueo', 'salida_marbete', 'reverso_marbete', 'devolucion'];

    /**
     * Movimientos que genera el sistema con los marbetes de SAP y las devoluciones. Los marbetes descuentan
     * lo que se va a despachar aunque todavía no haya stock: el saldo de la ubicación de la familia puede quedar
     * NEGATIVO (lo comprometido que falta poner), y se compensa al cargar el inventario. Van sin lote: el lote
     * real sale al armar (fase 2).
     */
    const DEL_SISTEMA = ['salida_marbete', 'reverso_marbete', 'devolucion'];

    const CON_MOTIVO = ['ajuste_entrada', 'ajuste_salida', 'bloqueo', 'desbloqueo'];

    /** Mensaje para la persona de cada código de error. */
    const MENSAJES = [
        'TIPO_INVALIDO' => 'Ese tipo de movimiento no existe.',
        'CANTIDAD_INVALIDA' => 'La cantidad debe ser un número entero mayor que 0.',
        'FALTA_MOTIVO' => 'Escribe o elige el motivo.',
        'FALTA_UBICACION' => 'Falta la ubicación.',
        'MISMA_UBICACION' => 'El origen y el destino son la misma ubicación.',
        'PRODUCTO_INEXISTENTE' => 'Ese SKU no está en el maestro de productos.',
        'PRODUCTO_INACTIVO' => 'Ese producto está desactivado.',
        'FALTA_LOTE' => 'Este producto maneja lote: escribe el lote.',
        'LOTE_NO_APLICA' => 'Este producto no maneja lote: deja el lote vacío.',
        'FALTA_VENCIMIENTO' => 'Este producto maneja vencimiento: escribe la fecha.',
        'VENCE_INVALIDO' => 'La fecha de vencimiento no es válida.',
        'UBICACION_INEXISTENTE' => 'La ubicación no existe',
        'UBICACION_NO_ACTIVA' => 'La ubicación no está activa',
        'STOCK_INSUFICIENTE' => 'No hay suficiente stock en el origen',
        'STOCK_BLOQUEADO' => 'Ese stock está bloqueado: un traslado solo mueve stock disponible (para darlo de baja usa un ajuste de salida).',
        'SIN_CAMBIO' => 'El saldo ya estaba en ese estado.',
    ];

    public static function texto(?string $v): ?string
    {
        $t = trim((string) $v);

        return $t === '' ? null : $t;
    }

    /** "AAAA-MM-DD" que además es una fecha real (rechaza 2027-02-30). */
    public static function esFechaValida(string $v): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Llave del saldo dentro del contexto: ubicación|sku|lote. */
    public static function llave(string $ubicacion, string $sku, ?string $lote): string
    {
        return $ubicacion.'|'.$sku.'|'.($lote ?? '');
    }

    private static function falla(string $error, array $extra = []): array
    {
        return ['ok' => false, 'error' => $error] + $extra;
    }

    /**
     * Valida un movimiento y calcula su efecto. No modifica el contexto.
     *
     * @param  array{tipo:string,sku:string,cantidad?:mixed,lote?:?string,vence?:?string,desde?:?string,hacia?:?string,motivo?:?string,docRef?:?string}  $e
     * @param  array{producto:?array{sku:string,activo:bool,manejaLote:bool,manejaVencimiento:bool}, ubicaciones:array<string,?array{estado:string}>, saldos:array<string,?array{cantidad:int,estado:string,vence:?string}>, comprometido?:int}  $ctx
     * @return array{ok:true,movimiento:array,cambios:array<string,?array>}|array{ok:false,error:string,disponible?:int,detalle?:string}
     */
    public static function aplicar(array $e, array $ctx): array
    {
        $tipo = $e['tipo'] ?? null;
        if (! in_array($tipo, self::TIPOS, true)) {
            return self::falla('TIPO_INVALIDO');
        }
        $esEntrada = in_array($tipo, self::ENTRADAS, true);
        $esEstado = in_array($tipo, self::DE_ESTADO, true);

        if (! $esEstado) {
            $c = $e['cantidad'] ?? null;
            if (! is_int($c) || $c <= 0 || $c > self::CANTIDAD_MAXIMA) {
                return self::falla('CANTIDAD_INVALIDA');
            }
        }
        $motivo = self::texto($e['motivo'] ?? null);
        if (in_array($tipo, self::CON_MOTIVO, true) && ! $motivo) {
            return self::falla('FALTA_MOTIVO');
        }

        // Qué ubicaciones usa cada tipo.
        $desde = $esEntrada ? null : self::texto($e['desde'] ?? null);
        $hacia = $esEntrada || $tipo === 'traslado' ? self::texto($e['hacia'] ?? null) : null;
        if ((! $esEntrada && ! $desde) || (($esEntrada || $tipo === 'traslado') && ! $hacia)) {
            return self::falla('FALTA_UBICACION');
        }
        if ($tipo === 'traslado' && $desde === $hacia) {
            return self::falla('MISMA_UBICACION');
        }

        $p = $ctx['producto'] ?? null;
        if (! $p || $p['sku'] !== ($e['sku'] ?? null)) {
            return self::falla('PRODUCTO_INEXISTENTE');
        }
        if (! $p['activo']) {
            return self::falla('PRODUCTO_INACTIVO');
        }
        $sistema = in_array($tipo, self::DEL_SISTEMA, true);
        $lote = $sistema ? null : self::texto($e['lote'] ?? null);
        if ($p['manejaLote'] && ! $lote && ! $sistema) {
            return self::falla('FALTA_LOTE');
        }
        if (! $p['manejaLote'] && $lote) {
            return self::falla('LOTE_NO_APLICA');
        }
        // El vencimiento solo se pide al entrar; después viaja con el saldo.
        $venceEntrada = null;
        if ($esEntrada && $p['manejaVencimiento'] && ! $sistema) {
            $venceEntrada = self::texto($e['vence'] ?? null);
            if (! $venceEntrada) {
                return self::falla('FALTA_VENCIMIENTO');
            }
            if (! self::esFechaValida($venceEntrada)) {
                return self::falla('VENCE_INVALIDO');
            }
        }
        foreach ([$desde, $hacia] as $codigo) {
            if (! $codigo) {
                continue;
            }
            $u = $ctx['ubicaciones'][$codigo] ?? null;
            if (! $u) {
                return self::falla('UBICACION_INEXISTENTE', ['detalle' => $codigo]);
            }
            if ($u['estado'] !== 'activa') {
                return self::falla('UBICACION_NO_ACTIVA', ['detalle' => $codigo]);
            }
        }

        $sku = $p['sku'];
        $kOrigen = $desde ? self::llave($desde, $sku, $lote) : null;
        $kDestino = $hacia ? self::llave($hacia, $sku, $lote) : null;
        $origen = $kOrigen ? ($ctx['saldos'][$kOrigen] ?? null) : null;
        $destino = $kDestino ? ($ctx['saldos'][$kDestino] ?? null) : null;
        $base = ['tipo' => $tipo, 'sku' => $sku, 'lote' => $lote, 'motivo' => $motivo, 'docRef' => self::texto($e['docRef'] ?? null)];

        // ── Bloqueo / desbloqueo: cambia el estado del saldo completo ──
        if ($esEstado) {
            if (! $origen) {
                return self::falla('STOCK_INSUFICIENTE', ['disponible' => 0]);
            }
            $estado = $tipo === 'bloqueo' ? 'bloqueado' : 'disponible';
            if ($origen['estado'] === $estado) {
                return self::falla('SIN_CAMBIO');
            }

            return ['ok' => true, 'cambios' => [$kOrigen => ['estado' => $estado] + $origen],
                'movimiento' => $base + ['vence' => $origen['vence'], 'cantidad' => $origen['cantidad'], 'desde' => $desde, 'hacia' => $desde,
                    'saldoDesde' => $origen['cantidad'], 'saldoHacia' => $origen['cantidad']]];
        }

        $cantidad = $e['cantidad'];
        $cambios = [];
        $mov = $base + ['vence' => $venceEntrada, 'cantidad' => $cantidad, 'desde' => $desde, 'hacia' => $hacia, 'saldoDesde' => null, 'saldoHacia' => null];

        // ── Salida por marbete: puede dejar el saldo negativo (comprometido sin stock todavía) ──
        if ($tipo === 'salida_marbete') {
            $resta = (int) ($origen['cantidad'] ?? 0) - $cantidad;
            $cambios[$kOrigen] = $resta === 0 ? null : ($origen ? ['cantidad' => $resta] + $origen : ['cantidad' => $resta, 'estado' => 'disponible', 'vence' => null]);
            $mov['saldoDesde'] = $resta;
            $mov['vence'] = $origen['vence'] ?? null;

            return ['ok' => true, 'movimiento' => $mov, 'cambios' => $cambios];
        }

        // ── Salida del origen (traslado y ajuste de salida) ──
        if ($kOrigen) {
            $disponible = (int) ($origen['cantidad'] ?? 0);
            // Ajuste de un conteo físico en una posición con marbetes vivos: el saldo (físico − comprometido) puede
            // quedar negativo, pero nunca por debajo de lo comprometido (el físico no baja de 0).
            $piso = $tipo === 'ajuste_salida' ? -max(0, (int) ($ctx['comprometido'] ?? 0)) : 0;
            if ((! $origen && $piso === 0) || $disponible - $cantidad < $piso) {
                return self::falla('STOCK_INSUFICIENTE', ['disponible' => max(0, $disponible - $piso)]);
            }
            if ($tipo === 'traslado' && $origen['estado'] === 'bloqueado') {
                return self::falla('STOCK_BLOQUEADO');
            }
            $resta = $disponible - $cantidad;
            $cambios[$kOrigen] = $resta === 0 ? null : ($origen ? ['cantidad' => $resta] + $origen : ['cantidad' => $resta, 'estado' => 'disponible', 'vence' => null]);
            $mov['saldoDesde'] = $resta;
            $mov['vence'] = $origen['vence'] ?? null;
        }

        // ── Entrada al destino (entradas y traslado) ──
        if ($kDestino) {
            if ($tipo === 'traslado' && ($destino['estado'] ?? null) === 'bloqueado') {
                return self::falla('STOCK_BLOQUEADO');
            }
            $suma = (int) ($destino['cantidad'] ?? 0) + $cantidad;
            // Una entrada a un saldo negativo (comprometido por marbetes) lo compensa; si llega a 0 se borra.
            $cambios[$kDestino] = $suma === 0 ? null : ($destino ? ['cantidad' => $suma] + $destino : ['cantidad' => $suma, 'estado' => 'disponible', 'vence' => $mov['vence']]);
            $mov['saldoHacia'] = $suma;
        }

        return ['ok' => true, 'movimiento' => $mov, 'cambios' => $cambios];
    }

    // ─── Códigos de ubicación (ubicaciones.ts) ───────────────────────────────

    const PARTES = ['area', 'pasillo', 'nivel', 'posicion'];

    /** Valida y normaliza un código: 1 a 4 partes de A-Z y dígitos (máx. 10 cada una) separadas por «-». */
    public static function parsearCodigo(?string $entrada): array
    {
        $codigo = mb_strtoupper(trim((string) $entrada));
        if ($codigo === '') {
            return ['ok' => false, 'error' => 'El código está vacío.'];
        }
        $trozos = explode('-', $codigo);
        if (count($trozos) > 4) {
            return ['ok' => false, 'error' => "«{$codigo}» tiene más de 4 partes (AREA-PASILLO-NIVEL-POSICION)."];
        }
        foreach ($trozos as $t) {
            if (! preg_match('/^[A-Z0-9]{1,10}$/', $t)) {
                return ['ok' => false, 'error' => "«{$codigo}» no es válido: cada parte, separada por «-», lleva de 1 a 10 letras (sin tildes) o números."];
            }
        }
        $partes = [];
        foreach ($trozos as $i => $t) {
            $partes[self::PARTES[$i]] = $t;
        }

        return ['ok' => true, 'codigo' => $codigo, 'partes' => $partes];
    }

    /** Código de ubicación leído de un QR «UBI:<código>», o null si no es de ubicación. */
    public static function leerQr(?string $texto): ?string
    {
        $t = trim((string) $texto);
        if (strtoupper(substr($t, 0, 4)) !== 'UBI:') {
            return null;
        }
        $r = self::parsearCodigo(substr($t, 4));

        return $r['ok'] ? $r['codigo'] : null;
    }
}
