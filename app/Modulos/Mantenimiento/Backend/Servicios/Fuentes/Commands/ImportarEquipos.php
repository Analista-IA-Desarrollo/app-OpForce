<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Crea y enlaza los equipos que la operación ya usa, para que el uso entre solo:
 *  - las embarcaciones del selector TIFL_EMBARCACION (alias EMBARCACION) con su motor hijo;
 *  - los vehículos de VEHICULOS (VEHICULOS.ACFI_ID + alias VEHICULO);
 *  - los montacargas de la lista del trámite de checklist (alias MONTACARGA = placa);
 *  - con --guadanas=N / --tractores=N, N unidades con código (GUA-01…, TRA-01…); los tractores
 *    se enlazan con los recursos agrícolas propios de tipo tractor (alias RECURSO).
 * Luego carga el histórico de lecturas y aplica la biblioteca de planes (último mantenimiento
 * desconocido = desde hoy y la lectura actual). Idempotente: lo ya enlazado no se vuelve a crear.
 * Los equipos de TI no entran: su inventario y mantenimiento son de Tecnología › Infraestructura.
 */
class ImportarEquipos extends Command
{
    protected $signature = 'mantenimiento:importar-equipos
        {--guadanas=0 : Asegura N guadañas (GUA-01…) en el maestro}
        {--tractores=0 : Asegura N tractores (TRA-01…), enlazados a los recursos agrícolas de tractor}
        {--sin-lecturas : No carga el histórico de lecturas (corra luego mantenimiento:sincronizar-lecturas)}
        {--dry-run : Simula todo y deshace los cambios al final}';

    protected $description = 'Mantenimiento: crea/enlaza embarcaciones (+motor), vehículos, montacargas (y guadañas/tractores) y aplica la biblioteca';

    /** Tipo de la biblioteca => [claves candidatas, palabras del nombre]. */
    public const TIPOS = [
        'embarcacion' => [['embarcacion', 'embarcacion-casco', 'casco'], ['EMBARCACI']],
        'motor' => [['motor-fb-4t', 'motor-fuera-borda-4t'], ['FUERA DE BORDA 4T', 'FUERA DE BORDA']],
        'bus' => [['bus-diesel', 'bus'], ['BUS']],
        'liviano' => [['vehiculo-liviano', 'liviano', 'moto'], ['LIVIANO', 'CAMIONETA']],
        'montacargas' => [['montacargas-combustion', 'montacargas'], ['MONTACARGAS COMB', 'MONTACARGAS']],
        'tractor' => [['tractor'], ['TRACTOR']],
        'guadana' => [['guadana-2t', 'guadana'], ['GUADA']],
    ];

    protected array $resumen = [];

    protected array $nuevos = [];

    public function handle(): int
    {
        if (! Fuentes::disponible() || ! Schema::hasTable('MTTO_TIPOS')) {
            $this->error('El núcleo de mantenimiento no está instalado (migre administrativa-mantenimiento).');

            return self::FAILURE;
        }
        $dry = (bool) $this->option('dry-run');
        if ($dry) {
            $this->warn('Simulación (--dry-run): al final se deshacen todos los cambios.');
        }

        DB::beginTransaction();
        try {
            if (! DB::table('MTTO_TIPOS')->exists() && class_exists(BibliotecaServicio::class)) {
                $r = BibliotecaServicio::sembrar();
                $this->info('Biblioteca sembrada: '.$r['tipos_nuevos'].' tipos y '.$r['planes_nuevos'].' rutinas típicas.');
            }
            $this->embarcaciones();
            $this->vehiculos();
            $this->montacargas();
            $this->unidades('guadana', (int) $this->option('guadanas'), 'GUADAÑA');
            $this->unidades('tractor', (int) $this->option('tractores'), 'TRACTOR');

            $sync = ['lecturas' => []];
            if (! $this->option('sin-lecturas')) {
                $this->info('Cargando histórico de lecturas…');
                $sync = SincronizarLecturas::sincronizar();
            }

            $planes = 0;
            if (class_exists(BibliotecaServicio::class)) {
                foreach (array_unique($this->nuevos) as $id) {
                    $f = ActivoFicha::query()->find($id);
                    if ($f && $f->MTTI_ID) {
                        $planes += count(BibliotecaServicio::aplicar($f, null, []));
                    }
                }
            }
            if (class_exists(ProgramadorServicio::class)) {
                ProgramadorServicio::recalcular();
            }

            $this->table(['Grupo', 'Creados', 'Ya existían'], collect($this->resumen)->map(fn ($v, $k) => [$k, $v['creados'], $v['existian']])->values()->all());
            $this->table(['Lecturas por origen', 'Válidas', 'Advertencia', 'Descartadas'], $sync['lecturas']);
            $this->info('Planes aplicados desde la biblioteca: '.$planes);
            $estados = DB::table('MTTO_PROGRAMACION')->selectRaw('"MTPR_ESTADO" e, count(*) n')->groupBy('MTPR_ESTADO')->pluck('n', 'e');
            $this->info('Programación: '.($estados->isEmpty() ? 'sin rutinas' : $estados->map(fn ($n, $e) => "$e $n")->implode(' · ')));

            $dry ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Error: '.$e->getMessage().' ('.basename($e->getFile()).':'.$e->getLine().')');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /* ------------------------------------------------------------------ */

    public static function tipo(string $clave): ?object
    {
        [$claves, $palabras] = static::TIPOS[$clave];
        $t = DB::table('MTTO_TIPOS')->whereIn('MTTI_CLAVE', $claves)->orderByRaw('array_position(ARRAY['.implode(',', array_fill(0, count($claves), '?')).']::varchar[], "MTTI_CLAVE")', $claves)->first();
        foreach ($palabras as $p) {
            $t ??= DB::table('MTTO_TIPOS')->where('MTTI_NOMBRE', 'ilike', '%'.$p.'%')->orderBy('MTTI_ID')->first();
        }

        return $t;
    }

    protected function contar(string $grupo, bool $creado): void
    {
        $this->resumen[$grupo] ??= ['creados' => 0, 'existian' => 0];
        $this->resumen[$grupo][$creado ? 'creados' : 'existian']++;
    }

    protected function crear(string $tipo, array $datos): ActivoFicha
    {
        $t = static::tipo($tipo);
        $f = EquiposServicio::crear(array_filter(['mtti_id' => $t?->MTTI_ID], fn ($v) => $v) + $datos + ['aplicar_biblioteca' => false]);
        $this->nuevos[] = $f->ACFI_ID;

        return $f;
    }

    protected function embarcaciones(): void
    {
        $opciones = DB::table('SELECTORES_OPCIONES')->join('SELECTORES', 'SELECTORES.SELE_ID', '=', 'SELECTORES_OPCIONES.SELE_ID')
            ->where('SELE_NAME', 'TIFL_EMBARCACION')->whereNull('SEOP_FECHAELIMINADO')->orderBy('SEOP_VALUE')->get(['SEOP_VALUE', 'SEOP_TEXT']);
        $motor = static::tipo('motor');
        foreach ($opciones as $o) {
            $acfi = EquiposServicio::porAlias('EMBARCACION', $o->SEOP_VALUE);
            if (! $acfi) {
                $acfi = $this->crear('embarcacion', [
                    'nombre' => 'EMBARCACIÓN '.$o->SEOP_TEXT,
                    'alias' => [['EMBARCACION', $o->SEOP_VALUE]],
                    'observaciones' => 'Importada del selector de embarcaciones (código '.$o->SEOP_VALUE.').',
                ])->ACFI_ID;
            }
            $this->contar('Embarcaciones', in_array($acfi, $this->nuevos, true));

            $hijo = ActivoFicha::query()->where('ACFI_PADRE_ID', $acfi)->when($motor, fn ($q) => $q->where('MTTI_ID', $motor->MTTI_ID))->exists();
            if (! $hijo) {
                $this->crear('motor', [
                    'nombre' => 'MOTOR EMBARCACIÓN '.$o->SEOP_TEXT,
                    'padre_id' => $acfi,
                    'medidor' => 'HORAS',
                    'observaciones' => 'Motor de la embarcación '.$o->SEOP_TEXT.'. Toma las horas del horómetro de los viajes fluviales. Complete marca, modelo y potencia.',
                ]);
            }
            $this->contar('Motores de embarcación', ! $hijo);
        }
    }

    protected function vehiculos(): void
    {
        $tieneCol = Schema::hasColumn('VEHICULOS', 'ACFI_ID');
        foreach (DB::table('VEHICULOS')->whereNull('VEHI_FECHAELIMINADO')->orderBy('VEHI_ID')->get() as $v) {
            $acfi = ($tieneCol ? $v->ACFI_ID : null) ?: EquiposServicio::porAlias('VEHICULO', (string) $v->VEHI_ID);
            $creado = false;
            if (! $acfi) {
                $tipo = str_contains(strtoupper($v->VEHI_TIPO.' '.$v->VEHI_DESCRIPCION), 'BUS') ? 'bus' : 'liviano';
                $acfi = $this->crear($tipo, [
                    'nombre' => $v->VEHI_DESCRIPCION ?: ($v->VEHI_TIPO.' '.$v->VEHI_PLACA),
                    'medidor' => 'KM',
                    'especificaciones' => ['placa' => $v->VEHI_PLACA, 'capacidad' => $v->VEHI_CAPACIDAD],
                    'alias' => [['VEHICULO', (string) $v->VEHI_ID]],
                    'observaciones' => 'Importado de Transporte (vehículo #'.$v->VEHI_ID.').',
                ])->ACFI_ID;
                $creado = true;
            } else {
                EquiposServicio::enlazar('VEHICULO', (string) $v->VEHI_ID, $acfi);
            }
            if ($tieneCol && (int) $v->ACFI_ID !== (int) $acfi) {
                DB::table('VEHICULOS')->where('VEHI_ID', $v->VEHI_ID)->update(['ACFI_ID' => $acfi]);
            }
            $this->contar('Vehículos', $creado);
        }
    }

    protected function montacargas(): void
    {
        foreach (Fuentes::placasMontacargas() as $placa) {
            $creado = false;
            if (! EquiposServicio::porAlias('MONTACARGA', $placa)) {
                $this->crear('montacargas', [
                    'nombre' => 'MONTACARGAS '.$placa,
                    'medidor' => 'HORAS',
                    'especificaciones' => ['placa' => $placa],
                    'alias' => [['MONTACARGA', $placa]],
                    'observaciones' => 'Importado de la lista del checklist preoperacional de montacargas.',
                ]);
                $creado = true;
            }
            $this->contar('Montacargas', $creado);
        }
    }

    /** Asegura N unidades del tipo (cuenta las que ya existen). */
    protected function unidades(string $tipo, int $n, string $nombre): void
    {
        if ($n <= 0) {
            return;
        }
        $t = static::tipo($tipo);
        if (! $t) {
            $this->warn("No hay tipo «{$tipo}» en la biblioteca; no se crean {$nombre}S.");

            return;
        }
        $existen = ActivoFicha::query()->where('MTTI_ID', $t->MTTI_ID)->where('ACFI_ESTADO', '<>', 'BAJA')->count();
        $grupo = $tipo === 'tractor' ? 'Tractores' : 'Guadañas';
        for ($i = 0; $i < $existen && $i < $n; $i++) {
            $this->contar($grupo, false);
        }
        // Recursos agrícolas propios del tipo sin máquina enlazada (TRACTOR MEDIANO, TRACTOR GRANDE…).
        $recursos = DB::table('RECURSOS')->whereNull('RECU_FECHAELIMINADO')->where('RECU_TIPO', 'MAQUINARIA')
            ->where('RECU_TIPOPROPIETARIO', 'PROPIO')->orderBy('RECU_ID')->get(['RECU_ID', 'RECU_DESCRIPCION'])
            ->filter(fn ($r) => in_array($t->MTTI_ID, Fuentes::tiposDeRecurso((int) $r->RECU_ID), true) && ! EquiposServicio::porAlias('RECURSO', (string) $r->RECU_ID))
            ->values();
        for ($i = $existen; $i < $n; $i++) {
            $recurso = $recursos->shift();
            // Sin recurso, el núcleo nombra la unidad con el tipo y su código (p. ej. «GUADAÑA 2T GUA-03»).
            $this->crear($tipo, array_filter([
                'nombre' => $recurso?->RECU_DESCRIPCION,
                'alias' => $recurso ? [['RECURSO', (string) $recurso->RECU_ID]] : null,
                'observaciones' => $recurso ? 'Enlazado al recurso agrícola '.$recurso->RECU_DESCRIPCION.': toma el horómetro de sus apuntamientos.' : null,
            ]));
            $this->contar($grupo, true);
        }
    }
}
