<?php

namespace App\Modulos\Tesoreria\Backend\Comandos;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use App\Modulos\Tesoreria\Backend\Servicios\TableroServicio;
use Illuminate\Console\Command;

/**
 * Imprime el P&G mensual consolidado de una carga (fórmulas de Dataservice.gs → buildMensual_) para
 * compararlo contra la hoja CONSOLIDADO del Excel. Sin argumento usa la carga vigente más reciente.
 */
class VerificarTablero extends Command
{
    protected $signature = 'tesoreria:verificar {carga? : Número de la carga (FICA_ID)} {--desde= : Mes inicial 1-12} {--hasta= : Mes final 1-12}';

    protected $description = 'Tesorería: imprime el P&G mensual de una carga para verificar el tablero contra el Excel';

    public function handle(MovimientosServicio $movimientos, TableroServicio $tablero): int
    {
        $id = $this->argument('carga');
        $carga = $id ? Carga::find($id) : $movimientos->cargaActiva();
        if (! $carga) {
            $this->error($id ? "No existe la carga $id." : 'No hay ninguna carga activa. Suba el auxiliar en Tesorería → Cargar información.');

            return self::FAILURE;
        }
        $t0 = microtime(true);
        $d = $tablero->calcular($carga, $tablero->limpiarFiltros(['desde' => $this->option('desde'), 'hasta' => $this->option('hasta')]));
        $ms = round((microtime(true) - $t0) * 1000);

        $this->info('Carga #'.$carga->FICA_ID.' · '.$carga->FICA_NOMBREORIGINAL.' · '.($carga->FICA_COMPANIA ?: 'sin compañía').' '.$carga->FICA_ANIO.' · '.$carga->FICA_ESTADO);
        $this->line('Filas leídas: '.number_format($carga->FICA_FILAS, 0, ',', '.').' · filas con Grupo 1: '.number_format($carga->FICA_FILASUTILES, 0, ',', '.').' · calculado en '.$ms.' ms');
        if (isset($d['meta']['error'])) {
            $this->error($d['meta']['error']);

            return self::FAILURE;
        }
        $f = fn ($n) => number_format(round($n), 0, ',', '.');
        $p = fn ($n) => $n === null ? '—' : number_format($n * 100, 1, ',', '.').'%';
        $rows = array_map(fn ($m) => [mb_strtolower($m['mes']), $f($m['ingresos']), $f($m['costo']), $f($m['margenBruto']), $f($m['gastosOp']), $f($m['utilidadNeta']), $p($m['mnPct'])], $d['mensual']);
        $t = $d['total'];
        $rows[] = ['TOTAL', $f($t['ingresos']), $f($t['costo']), $f($t['margenBruto']), $f($t['gastosOp']), $f($t['utilidadNeta']), $p($t['mnPct'])];
        $this->table(['mes', 'ingresos', 'costo', 'margen bruto', 'gastos op', 'utilidad neta', 'margen neto'], $rows);
        $this->line('Clientes con ingreso: '.$t['nClientes'].' · contratos: '.$t['nContratos'].' · meses detectados: '.implode(', ', $d['meses']));
        foreach ($d['meta']['warnings'] as $w) {
            $this->warn('⚠ '.$w);
        }

        return self::SUCCESS;
    }
}
