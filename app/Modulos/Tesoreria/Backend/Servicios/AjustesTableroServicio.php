<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Ajuste;
use Illuminate\Support\Facades\Schema;

/**
 * Lo que en el Apps Script estaba fijo en código (Config.gs y Charts.html) y ahora edita fin-admin
 * en «Tablero → Ajustes». Se guarda en FIN_AJUSTES (clave 'tablero'); lo que falte toma el valor original.
 */
class AjustesTableroServicio
{
    public const CLAVE = 'tablero';

    public static function predeterminados(): array
    {
        return [
            // Config.gs → PROJECTS. El resultado no operacional se atribuye completo al primer proyecto (SIAMO).
            'proyectos' => ['SIAMO', 'GESTION HUMANA'],
            'proyectosEtiquetas' => ['SIAMO' => 'Proyecto SIAMO', 'GESTION HUMANA' => 'Proyecto Gestión Humana'],
            // Config.gs → CELSIA_CLIENT_NAME y SERVICIOS_AGRICOLAS_UNIT
            'clienteDetalle' => 'CELSIA DE COLOMBIA SA E.S.P',
            'clienteDetalleCorto' => 'CELSIA',
            'unidad' => 'SERVICIOS AGRICOLAS',
            'unidadEtiqueta' => 'Servicios Agrícolas',
            // Config.gs → PROJECTION_TARGET_MARGIN
            'margenMeta' => 0.10,
            // Charts.html → pillC: verde desde este margen
            'margenSemaforo' => 0.12,
            // Charts.html → UMBRALES (pestaña Recomendaciones)
            'umbrales' => [
                'margenNegativo' => 0, 'margenBajo' => 0.05, 'margenBueno' => 0.30,
                'concentracionAlerta' => 0.50, 'concentracionCritica' => 0.65, 'gastosOpAlto' => 0.08,
            ],
            // Charts.html → C y Config.gs → COLORS
            'colores' => [
                'navy' => '#14143C', 'blue' => '#1C5BA8', 'blue2' => '#2E7DD1', 'blueL' => '#9BC2EC',
                'gray' => '#6B7280', 'ok' => '#168F5E', 'warn' => '#C7891B', 'bad' => '#C8453F', 'brand' => '#B72249',
            ],
            'empresa' => 'SIAMO Servicios S.A.S',
            'nit' => '800.155.500-9',
        ];
    }

    public static function obtener(): array
    {
        $guardado = [];
        if (Schema::hasTable('FIN_AJUSTES')) {
            $guardado = Ajuste::where('FIAJ_CLAVE', self::CLAVE)->value('FIAJ_VALOR');
            $guardado = is_string($guardado) ? (json_decode($guardado, true) ?: []) : ($guardado ?: []);
        }

        $a = self::predeterminados();
        foreach ($guardado as $k => $v) {
            $a[$k] = in_array($k, ['umbrales', 'colores'], true) && is_array($v) ? array_replace($a[$k], $v) : $v;
        }

        return $a;
    }

    /** Firma corta de los ajustes (va en la llave de caché del tablero). */
    public static function version(): string
    {
        return substr(md5(json_encode(self::obtener())), 0, 10);
    }

    public static function guardar(array $valores): void
    {
        $a = Ajuste::firstOrNew(['FIAJ_CLAVE' => self::CLAVE]);
        $a->FIAJ_VALOR = $valores;
        $a->save();
    }
}
