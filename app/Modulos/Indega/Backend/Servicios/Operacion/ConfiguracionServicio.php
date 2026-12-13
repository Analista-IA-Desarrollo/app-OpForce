<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Support\Str;

/**
 * Configuración de la bodega (port de mod-configuracion.tsx, config-pausas.tsx y
 * config-prioritarios.tsx). Se guarda en BODE_CONFIG con las mismas claves del original
 * y llega al instante a la app del armador.
 */
class ConfiguracionServicio
{
    /** Valores por defecto del original (mod-configuracion.tsx). */
    const DEFECTO = [
        'turnoMananaInicio' => '06:00', 'turnoMananaFin' => '14:00', 'turnoTardeInicio' => '14:00', 'turnoTardeFin' => '22:00',
        'turnoNocheInicio' => '20:00', 'turnoNocheFin' => '06:00', 'almuerzoInicio' => '12:00', 'almuerzoDuracionMin' => 60,
        'metaProdHora' => 40, 'metaMinutosZona' => 15, 'costoHoraDefault' => 0,
        'escaneoPicking' => 'no', // escaneo del producto al armar (WMS #1): no | opcional | obligatorio
    ];

    /**
     * Parámetros del día completo (planeación, muelles, patio, portería, auditoría, envases). Son valores de
     * partida para revisar con la operación: se cambian en Configuración › Despacho y retornos.
     */
    const DEFECTO_OPERACION = [
        'planColchonPct' => 10,            // planeación: colchón sobre la gente necesaria
        'palletsHoraPatinador' => 20,      // planeación: pallets que mueve un patinador por hora
        'citaFranjaMin' => 30,             // citas: tamaño de la franja de cada puerta
        'citaToleranciaMin' => 15,         // citas: ± minutos para contar la llegada «a tiempo»
        'patioAlertaMin' => 45,            // patio: alerta si un camión lleva más de esto esperando
        'cargaListaPct' => 80,             // patio: % de marbetes terminados para pasar directo a puerta
        'auditoriaCada' => 10,             // auditoría: 1 de cada N pallets
        'auditoriaRiesgoCada' => 3,        // auditoría: 1 de cada N para armadores nuevos o con errores recientes
        'auditoriaNuevoDias' => 30,        // auditoría: «nuevo» = registrado hace menos de N días
        'auditoriaErroresDias' => 7,       // auditoría: errores recientes = en los últimos N días
        'porteriaConfianzaMin' => 85,      // portería: lectura con menos confianza va a una persona
        'envaseToleranciaUnd' => 0,        // envases: diferencia aceptada antes de contar saldo
        'envaseAlertaSaldo' => 50,         // envases: alerta de saldo alto por ruta y cliente
    ];

    /** Tipos de envase sugeridos si el administrador no ha configurado ninguno. */
    const ENVASES_DEFECTO = [
        ['id' => 'canasta', 'nombre' => 'Canasta'],
        ['id' => 'botella-ret', 'nombre' => 'Botella retornable'],
        ['id' => 'estiba', 'nombre' => 'Estiba'],
    ];

    public function paraVista(Bodega $b): array
    {
        $c = $b->BODE_CONFIG ?? [];
        $general = [];
        foreach (self::DEFECTO as $k => $v) {
            $general[$k] = $c[$k] ?? $v;
        }

        return [
            'nombre' => $b->BODE_NOMBRE, 'direccion' => $b->BODE_DIRECCION, 'logo' => $b->BODE_LOGO,
            'general' => $general,
            'pausaMotivos' => is_array($c['pausaMotivos'] ?? null) ? $c['pausaMotivos'] : [],
            'pausaSugeridos' => Bodega::MOTIVOS_PAUSA_DEFECTO,
            // null = nunca se guardaron: el armador usa los sugeridos.
            'incidenciaMotivos' => is_array($c['incidenciaMotivos'] ?? null) ? $c['incidenciaMotivos'] : null,
            'incidenciaSugeridos' => Bodega::MOTIVOS_INCIDENCIA_DEFECTO,
            'skusPrioritarios' => array_map('strval', $c['skusPrioritarios'] ?? []),
            'operacion' => self::operacion($b),
            'kitTipos' => KitsServicio::tipos($b),
            'envaseTipos' => self::envases($b),
            'porteria' => ['configurada' => (bool) $b->cfg('porteriaClave'), 'url' => route('indega.porteria.evento', ['bodega' => $b->BODE_ID])],
        ];
    }

    /** Parámetros del día completo con sus valores de partida. */
    public static function operacion(Bodega $b): array
    {
        $out = [];
        foreach (self::DEFECTO_OPERACION as $k => $v) {
            $x = $b->cfg($k);
            $out[$k] = is_numeric($x) ? $x + 0 : $v;
        }

        return $out;
    }

    /** Un parámetro del día completo (con su valor de partida). */
    public static function param(Bodega $b, string $clave): int|float
    {
        return self::operacion($b)[$clave] ?? 0;
    }

    /** Tipos de envase retornable de la bodega [{id, nombre}]. */
    public static function envases(Bodega $b): array
    {
        $l = $b->cfg('envaseTipos');

        return is_array($l) && $l ? array_values($l) : self::ENVASES_DEFECTO;
    }

    /**
     * Guarda los parámetros del día completo, los tipos de envase y los de kit.
     *
     * @param  array{parametros?:array, envases?:array, kits?:array}  $d
     */
    public function guardarOperacion(Bodega $b, array $d): void
    {
        $cambios = [];
        foreach ($d['parametros'] ?? [] as $k => $v) {
            if (array_key_exists($k, self::DEFECTO_OPERACION) && is_numeric($v)) {
                $cambios[$k] = max(0, min(100000, $v + 0));
            }
        }
        if (isset($d['envases'])) {
            $env = [];
            foreach ($d['envases'] as $e) {
                $nombre = trim((string) ($e['nombre'] ?? ''));
                if ($nombre !== '') {
                    $env[] = ['id' => ($e['id'] ?? '') !== '' ? (string) $e['id'] : Str::slug($nombre), 'nombre' => mb_substr($nombre, 0, 60)];
                }
            }
            $cambios['envaseTipos'] = $env;
        }
        if (isset($d['kits'])) {
            $cambios['kitTipos'] = KitsServicio::limpiar($d['kits']);
        }
        $b->ajustarConfig($cambios);
        $b->save();
        $this->listo($b, 'Parámetros de despacho, retornos y kits actualizados');
    }

    /** Clave nueva para la cámara de portería: se guarda su huella y se muestra una sola vez. */
    public function nuevaClavePorteria(Bodega $b): string
    {
        $clave = Str::random(40);
        $b->ajustarConfig(['porteriaClave' => hash('sha256', $clave)]);
        $b->save();
        $this->listo($b, 'Nueva clave de la cámara de portería');

        return $clave;
    }

    public function general(Bodega $b, array $d): void
    {
        $num = fn ($v) => is_numeric($v) ? max(0, $v + 0) : 0;
        $cambios = [];
        foreach (self::DEFECTO as $k => $v) {
            if (array_key_exists($k, $d)) {
                $cambios[$k] = is_int($v) ? $num($d[$k]) : (string) $d[$k];
            }
        }
        $b->ajustarConfig($cambios);
        $b->fill(array_filter(['BODE_NOMBRE' => $d['nombre'] ?? null, 'BODE_DIRECCION' => $d['direccion'] ?? null, 'BODE_LOGO' => $d['logo'] ?? null], fn ($v) => $v !== null));
        $b->save();
        $this->listo($b, 'Horario, costos y metas actualizados');
    }

    /** @param array<int,array{id?:string,nombre:string,minutos:int,maxPorTurno?:int|null,activo?:bool}> $motivos */
    public function pausas(Bodega $b, array $motivos): array
    {
        $limpios = [];
        foreach ($motivos as $m) {
            $nombre = trim((string) ($m['nombre'] ?? ''));
            if ($nombre === '') {
                continue;
            }
            $limpios[] = [
                'id' => ($m['id'] ?? '') !== '' ? (string) $m['id'] : (Str::slug($nombre) ?: 'motivo').'-'.Str::lower(Str::random(4)),
                'nombre' => mb_substr($nombre, 0, 60),
                'minutos' => max(1, min(240, (int) ($m['minutos'] ?? 10))),
                'maxPorTurno' => ! empty($m['maxPorTurno']) ? max(1, (int) $m['maxPorTurno']) : null,
                'activo' => (bool) ($m['activo'] ?? true),
            ];
        }
        $b->ajustarConfig(['pausaMotivos' => $limpios]);
        $b->save();
        $this->listo($b, 'Motivos de pausa actualizados ('.count($limpios).')');

        return $limpios;
    }

    /**
     * Motivos de incidencia (Configuración → Motivos de incidencia): lo que el armador elige al reportar
     * un problema con un producto. Reportar no completa el producto; la incidencia la responde el supervisor.
     *
     * @param  array<int,array{id?:string,nombre:string,activo?:bool}>  $motivos
     */
    public function incidencias(Bodega $b, array $motivos): array
    {
        $limpios = [];
        $vistos = [];
        foreach ($motivos as $m) {
            $nombre = mb_substr(trim((string) ($m['nombre'] ?? '')), 0, 80);
            if ($nombre === '' || isset($vistos[mb_strtolower($nombre)])) {
                continue;
            }
            $vistos[mb_strtolower($nombre)] = true;
            $limpios[] = [
                'id' => ($m['id'] ?? '') !== '' ? (string) $m['id'] : (Str::slug($nombre) ?: 'motivo').'-'.Str::lower(Str::random(4)),
                'nombre' => $nombre,
                'activo' => (bool) ($m['activo'] ?? true),
            ];
        }
        $b->ajustarConfig(['incidenciaMotivos' => $limpios]);
        $b->save();
        $this->listo($b, 'Motivos de incidencia actualizados ('.count($limpios).')');

        return $limpios;
    }

    public function prioritarios(Bodega $b, string $texto): array
    {
        $skus = OrdenArmadoServicio::parsearSkus($texto);
        $b->ajustarConfig(['skusPrioritarios' => $skus]);
        $b->save();
        $this->listo($b, 'Productos prioritarios: '.count($skus).' SKU');

        return $skus;
    }

    protected function listo(Bodega $b, string $msg): void
    {
        BitacoraServicio::registrar($b->BODE_ID, 'configuracion', $msg, [], Actor::actual());
        TiempoReal::avisar($b->BODE_ID, 'configuracion');
    }
}
