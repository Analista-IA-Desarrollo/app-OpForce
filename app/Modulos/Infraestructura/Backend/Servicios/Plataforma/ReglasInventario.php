<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;

/**
 * Reglas puras del inventario de la Plataforma TI (§3.7): tipos, familias, alertas, puntaje y resumen.
 * Recibe filas con los nombres de campo del original (Tipo, Estado, SO, RamGB…) y la configuración combinada.
 * Copia invFlags_ (gs:2977-3005), INV (gs:2911-2939) e INV_FAM (html:3406-3411).
 */
final class ReglasInventario
{
    /** INES_TIPO → nombre de la Plataforma TI. Los tipos que solo existían en Infraestructura conservan su nombre. */
    public const TIPOS = [
        'portatil' => 'Portátil', 'computador' => 'Equipo de mesa', 'servidor' => 'Servidor', 'servidor_virtual' => 'Servidor virtual',
        'alquilado' => 'Alquilado', 'red' => 'Router', 'celular' => 'Celular', 'tablet' => 'Tablet', 'impresora' => 'Impresora',
        'monitor' => 'Monitor', 'otro' => 'Otro',
    ];

    public const ICONOS = [
        'portatil' => 'fas fa-laptop', 'computador' => 'fas fa-desktop', 'servidor' => 'fas fa-server', 'servidor_virtual' => 'fas fa-cloud',
        'alquilado' => 'fas fa-handshake', 'red' => 'fas fa-network-wired', 'celular' => 'fas fa-mobile-screen', 'tablet' => 'fas fa-tablet-screen-button',
        'impresora' => 'fas fa-print', 'monitor' => 'fas fa-tv', 'otro' => 'fas fa-plug',
    ];

    public const ESTADOS = ['Activo', 'Inactivo', 'En reparación', 'De baja', 'Donación'];

    public const FORMAS_COMPRA = ['Leasing', 'De contado', 'Crédito', 'Alquilado', 'Donación'];

    /** Familias de activos (INV_FAM html:3406): lo que se mide en un portátil no es lo mismo que en un servidor. */
    public const FAMILIAS = [
        'usuario' => ['l' => 'Equipos de usuario', 's' => 'portátiles y de mesa', 'tipos' => ['Portátil', 'Equipo de mesa'], 'al' => ['so', 'av', 'ant', 'ram', 'hdd', 'mant', 'datos', 'dup']],
        'alquilado' => ['l' => 'Alquilados', 's' => 'equipos en arriendo', 'tipos' => ['Alquilado'], 'al' => ['so', 'av', 'mant', 'datos', 'dup']],
        'host' => ['l' => 'Servidores físicos', 's' => 'hosts y servidores', 'tipos' => ['Servidor'], 'al' => ['so', 'ant', 'apag', 'rev', 'mant', 'datos', 'dup']],
        'vm' => ['l' => 'Máquinas virtuales', 's' => 'servidores virtuales', 'tipos' => ['Servidor virtual'], 'al' => ['so', 'rev', 'apag', 'datos']],
        'red' => ['l' => 'Red', 's' => 'routers y comunicaciones', 'tipos' => ['Router'], 'al' => ['apag', 'rev', 'mant', 'datos', 'dup']],
    ];

    public const NOMBRE_ALERTA = [
        'so' => 'Sistema sin soporte', 'av' => 'Sin antivirus', 'ant' => 'Equipo antiguo', 'ram' => 'Poca memoria', 'hdd' => 'Disco mecánico',
        'mant' => 'Sin mantenimiento', 'datos' => 'Datos incompletos', 'dup' => 'Etiqueta repetida', 'rev' => 'Por revisar (uso o licencia)', 'apag' => 'Apagado o inactivo',
    ];

    public const PESO = ['so' => 3, 'av' => 3, 'ant' => 2, 'ram' => 1, 'hdd' => 1, 'mant' => 1, 'datos' => 1, 'dup' => 1, 'rev' => 2, 'apag' => 1];

    /** Fin de soporte del fabricante (INV.soFin gs:2931). Se compara contra hoy: el aviso cambia solo con el tiempo. */
    public const SO_FIN = [
        ['/windows\s*xp/i', '2014-04-08'], ['/windows\s*vista/i', '2017-04-11'], ['/windows\s*7/i', '2020-01-14'], ['/windows\s*8/i', '2023-01-10'],
        ['/windows\s*10/i', '2025-10-14'], ['/server\s*2008/i', '2020-01-14'], ['/server\s*2012/i', '2023-10-10'], ['/centos\s*(4|5|6)/i', '2017-03-31'],
        ['/centos\s*7/i', '2024-06-30'], ['/server\s*2003/i', '2015-07-14'], ['/red hat.*linux\s*(3|4|5)\b/i', '2017-03-31'], ['/red hat.*linux\s*6/i', '2020-11-30'],
        ['/oracle linux\s*(4|5)/i', '2017-06-30'], ['/vsphere\s*5/i', '2018-09-19'], ['/vsphere\s*6/i', '2022-10-15'], ['/suse.*12/i', '2024-10-31'], ['/debian.*9/i', '2022-06-30'],
    ];

    public const REVISAR = '/no se tiene claro|sin activar|no se (estan|están) usando|sin uso|obsolet|por confirmar/iu';

    /** Tipos con nombre e ícono, [clave => ['label' => …, 'icon' => …]] (actas y otras pantallas que pintan el ícono). */
    public static function tiposConIcono(): array
    {
        $out = [];
        foreach (self::TIPOS as $k => $nombre) {
            $out[$k] = ['label' => $nombre, 'icon' => self::ICONOS[$k] ?? 'fas fa-plug'];
        }

        return $out;
    }

    public static function tipoNombre(?string $clave): string
    {
        return self::TIPOS[$clave ?? ''] ?? ($clave ? ucfirst($clave) : 'Otro');
    }

    public static function tipoClave(string $nombre): ?string
    {
        $k = array_search($nombre, self::TIPOS, true);

        return $k === false ? null : $k;
    }

    /** Clave de la familia de un tipo (null si el tipo no está en ninguna: celular, impresora…). */
    public static function familiaDe(string $tipo): ?string
    {
        foreach (self::FAMILIAS as $k => $f) {
            if (in_array($tipo, $f['tipos'], true)) {
                return $k;
            }
        }

        return null;
    }

    public static function esInfra(string $tipo): bool
    {
        return in_array($tipo, ['Servidor', 'Servidor virtual', 'Router'], true);
    }

    public static function soFin(?string $so): string
    {
        foreach (self::SO_FIN as [$re, $fin]) {
            if (preg_match($re, (string) $so)) {
                return $fin;
            }
        }

        return '';
    }

    /**
     * Estado de la Plataforma TI a partir de lo guardado en OpForce: INES_ESTADOPTI manda; si no hay, se deduce
     * de ACFI_ESTADO / INES_ESTADOTECNICO (equipos creados en la pantalla vieja de Infraestructura).
     */
    public static function estadoDe(?string $estadoPti, ?string $acfiEstado, ?string $tecnico): string
    {
        if ($estadoPti && in_array($estadoPti, self::ESTADOS, true)) {
            return $estadoPti;
        }
        if ($acfiEstado === 'BAJA' || $tecnico === 'baja') {
            return 'De baja';
        }

        return $tecnico === 'reparacion' ? 'En reparación' : 'Activo';
    }

    /** Etiquetas que se repiten entre equipos que no están de baja ni donados (para la alerta «dup»). */
    public static function etiquetasRepetidas(array $filas): array
    {
        $rep = [];
        foreach ($filas as $r) {
            $et = mb_strtoupper(trim((string) ($r['Etiqueta'] ?? '')));
            if ($et !== '' && ! in_array($r['Estado'] ?? '', ['De baja', 'Donación'], true)) {
                $rep[$et] = ($rep[$et] ?? 0) + 1;
            }
        }

        return $rep;
    }

    /**
     * Alertas de un equipo (invFlags_ gs:2977). Los dados de baja o donados no generan alertas.
     *
     * @param  array<string,mixed>  $r  fila con Tipo, Estado, SO, Antivirus ('Sí'|'No'|''), RamGB, TipoDisco, FechaFactura, FechaIngreso,
     *                                  UltMantenimiento, NombreEquipo, Etiqueta, Usuario, Serial, Observaciones
     * @return list<string>
     */
    public static function alertas(array $r, string $hoy, array $cfg, array $repetidas = []): array
    {
        $f = [];
        $estado = (string) ($r['Estado'] ?? '');
        if (! in_array($estado, ['Activo', 'En reparación', 'Inactivo'], true)) {
            return $f;
        }
        $tipo = (string) ($r['Tipo'] ?? '');
        $virtual = $tipo === 'Servidor virtual';
        $infra = self::esInfra($tipo);
        $inactivo = $estado === 'Inactivo';
        if ($infra && $inactivo) {
            $f[] = 'apag';
        }
        if ($infra && ! $inactivo && preg_match(self::REVISAR, (string) ($r['Observaciones'] ?? ''))) {
            $f[] = 'rev';
        }
        $fin = self::soFin($r['SO'] ?? '');
        if ($fin !== '' && $fin <= $hoy && ! $inactivo) {
            $f[] = 'so';
        }
        if (($r['Antivirus'] ?? '') === 'No' && ! $infra && ! $inactivo) {
            $f[] = 'av';
        }
        if (! $infra || $tipo === 'Servidor') {
            $base = ($r['FechaFactura'] ?? '') ?: ($r['FechaIngreso'] ?? '');
            $a = $base ? Fecha::anios($base, $hoy) : null;
            if ($a !== null && $a >= ((float) ($cfg['inv_vida_util_anios'] ?? 0) ?: 5) && ! $inactivo) {
                $f[] = 'ant';
            }
        }
        if (! $infra) {
            $ram = (float) ($r['RamGB'] ?? 0);
            if ($ram > 0 && $ram < ((float) ($cfg['inv_ram_min_gb'] ?? 0) ?: 8) && ! $inactivo) {
                $f[] = 'ram';
            }
            if (($r['TipoDisco'] ?? '') === 'Mecánico' && ! $inactivo) {
                $f[] = 'hdd';
            }
        }
        if (! $virtual && $estado === 'Activo') {
            $meses = (float) ($cfg['inv_mant_meses'] ?? 0) ?: 12;
            $um = $r['UltMantenimiento'] ?? '';
            $d = $um ? Fecha::anios($um, $hoy) : null;
            if (! ($d !== null && $d * 12 <= $meses)) {
                $f[] = 'mant';
            }
        }
        $falta = fn ($k) => trim((string) ($r[$k] ?? '')) === '';
        $faltan = $infra ? $falta('NombreEquipo') : ($falta('Etiqueta') || $falta('Usuario') || $falta('Serial'));
        if ($estado === 'Activo' && $faltan) {
            $f[] = 'datos';
        }
        $et = mb_strtoupper(trim((string) ($r['Etiqueta'] ?? '')));
        if ($et !== '' && ($repetidas[$et] ?? 0) > 1) {
            $f[] = 'dup';
        }

        return $f;
    }

    public static function puntaje(array $alertas): int
    {
        return array_sum(array_map(fn ($k) => self::PESO[$k] ?? 0, $alertas));
    }

    /**
     * Calcula alertas y puntaje de todas las filas y el resumen (api_inventario gs:3020): activos, conteo por alerta,
     * equipos para renovar (ant, hdd o ram) y para actualizar (solo so), valor de compras e inversión estimada.
     *
     * @param  list<array<string,mixed>>  $filas
     * @return array{filas: list<array<string,mixed>>, resumen: array<string,mixed>}
     */
    public static function evaluar(array $filas, string $hoy, array $cfg): array
    {
        $rep = self::etiquetasRepetidas($filas);
        $res = ['total' => count($filas), 'activos' => 0, 'riesgos' => array_fill_keys(array_keys(self::NOMBRE_ALERTA), 0), 'paraRenovar' => 0, 'paraActualizar' => 0, 'valorCompras' => 0.0];
        foreach ($filas as &$r) {
            $r['riesgos'] = self::alertas($r, $hoy, $cfg, $rep);
            $r['puntaje'] = self::puntaje($r['riesgos']);
            $r['familia'] = self::familiaDe((string) ($r['Tipo'] ?? ''));
            foreach ($r['riesgos'] as $k) {
                $res['riesgos'][$k]++;
            }
            if (($r['Estado'] ?? '') === 'Activo') {
                $res['activos']++;
                if (array_intersect($r['riesgos'], ['ant', 'hdd', 'ram'])) {
                    $res['paraRenovar']++;
                } elseif (in_array('so', $r['riesgos'], true)) {
                    $res['paraActualizar']++;
                }
            }
            $res['valorCompras'] += (float) ($r['ValorCompra'] ?? 0);
        }
        unset($r);
        $res['costoReposicion'] = (float) ($cfg['inv_costo_reposicion'] ?? 0);
        $res['inversionEstimada'] = $res['paraRenovar'] * $res['costoReposicion'];

        return ['filas' => $filas, 'resumen' => $res];
    }

    /** Normaliza un serial para compararlo (mayúsculas, sin espacios). */
    public static function serialClave(?string $s): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', (string) $s));
    }

    /** «Tipo · Marca Modelo» para ACFI_DESCRIPCION (§1.12). */
    public static function descripcion(string $tipo, ?string $marca, ?string $modelo): string
    {
        $mm = trim(trim((string) $marca).' '.trim((string) $modelo));

        return mb_substr(trim($tipo.($mm !== '' ? ' · '.$mm : '')) ?: 'Equipo de TI', 0, 100);
    }
}
