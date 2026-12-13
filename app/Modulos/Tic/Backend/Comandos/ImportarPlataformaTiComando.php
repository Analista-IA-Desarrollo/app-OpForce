<?php

namespace App\Modulos\Tic\Backend\Comandos;

use App\Modulos\Tic\Backend\Servicios\Importacion\ImportadorPlataformaTiServicio;
use App\Modulos\Tic\Backend\Servicios\Importacion\LectorLibro;
use App\Modulos\Tic\Backend\Servicios\Importacion\VerificadorImportacionServicio;
use Illuminate\Console\Command;

/**
 * Importa la Plataforma TI (Google Sheet exportado a .xlsx) a las tablas de Tic e Infraestructura.
 * Idempotente: se puede correr cada noche durante el paralelo. Ver docs/modulos/plataforma-ti-especificacion.md §1.24 y §9.
 */
class ImportarPlataformaTiComando extends Command
{
    protected $signature = 'tic:importar-plataforma
        {archivo : .xlsx del Sheet principal (Archivo → Descargar → Microsoft Excel)}
        {--presupuesto= : .xlsx del presupuesto (una pestaña por compañía + FACTURAS)}
        {--inventario= : .xlsx del inventario FOR-TI-004 (si el inventario vivía en ese archivo)}
        {--directorio= : .xlsx del directorio CORREOS CORPORATIVOS}
        {--solo= : pasos separados por coma (Config,Catalogos,Usuarios,Inventario,Casos,Proyectos,Tareas,…)}
        {--anio= : año del presupuesto (por defecto anio_presupuesto de la configuración)}
        {--dry-run : simula: corre todo en una transacción que se deshace y muestra el reporte}
        {--verificar : después de importar, recalcula los 14 KPI de 12 meses y compara contra el .xlsx}';

    protected $description = 'Plataforma TI: importa el .xlsx del Google Sheet a OpForce (casos, proyectos, inventario, mantenimientos, encuesta, presupuesto…)';

    public function handle(): int
    {
        $abrir = fn (?string $ruta) => $ruta ? new LectorLibro($ruta) : null;
        try {
            $libro = new LectorLibro($this->argument('archivo'));
            $pres = $abrir($this->option('presupuesto'));
            $inv = $abrir($this->option('inventario'));
            $dir = $abrir($this->option('directorio'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $solo = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('solo')))));
        $simular = (bool) $this->option('dry-run');
        $this->info(($simular ? 'Simulación' : 'Importación').' de '.$this->argument('archivo').' · pestañas: '.implode(', ', $libro->nombres()));

        try {
            $imp = new ImportadorPlataformaTiServicio($libro, $pres, $inv, $dir, $solo);
            $rep = $imp->ejecutar($simular, $this->option('anio') ? (int) $this->option('anio') : null);
        } catch (\Throwable $e) {
            $this->error('La importación se detuvo y no guardó nada: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Pestaña', 'Leídas', 'Creadas', 'Actualizadas', 'Omitidas'], collect($rep['pestanas'])->map(fn ($c, $h) => [$h, $c['leidas'], $c['creadas'], $c['actualizadas'], $c['omitidas']])->values()->all());
        $lista = function (string $titulo, array $items, int $max = 30) {
            if ($items) {
                $this->warn($titulo.' ('.count($items).'):');
                foreach (array_slice($items, 0, $max) as $i) {
                    $this->line('  · '.$i);
                }
                count($items) > $max && $this->line('  … y '.(count($items) - $max).' más');
            }
        };
        $lista('Avisos', $rep['avisos']);
        $lista('Correos que no son usuarios de OpForce (quedan como texto)', $rep['correosSinUsuario']);
        $lista('Usuarios livianos creados (rol ti-solicitante + su rol TI, entran por código)', $rep['usuariosCreados']);
        $lista('Compañías sin EMPL_ID (quedan como texto, D5)', $rep['empresasSinEmpleador']);
        $lista('Fechas no reconocidas (quedaron vacías)', $rep['fechasNoReconocidas']);
        $this->info($simular ? 'Simulación terminada: no se guardó nada.' : 'Importación terminada.');

        if ($this->option('verificar')) {
            if ($simular) {
                $this->warn('--verificar compara contra lo guardado: córrelo sin --dry-run.');

                return self::SUCCESS;
            }
            $v = (new VerificadorImportacionServicio($libro, $pres, $inv))->verificar();
            foreach ($v['conteos'] as $t => $c) {
                $this->line("$t: original ".json_encode($c['original'], JSON_UNESCAPED_UNICODE).' · zafora '.json_encode($c['zafora'], JSON_UNESCAPED_UNICODE));
            }
            if ($v['diferencias']) {
                $lista('Verificación: diferencias (tolerancia 0,1)', $v['diferencias'], 60);

                return self::FAILURE;
            }
            $this->info("Verificación: {$v['comparaciones']} comparaciones (14 KPI × 12 meses × 4 alcances, conteos y costo) sin diferencias.");
        }

        return self::SUCCESS;
    }
}
