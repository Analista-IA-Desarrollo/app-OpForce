<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

use App\Models\User;
use App\Nucleo\Backend\Contratos\ImportadorExcel;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Carga masiva del inventario de equipos de TI (Tecnología › Inventario de equipos).
 * Usa InventarioTiServicio::guardar: las mismas validaciones, el código EQ-, la hoja de vida y el
 * cierre de mantenimientos que el formulario. Si la fila trae el código del equipo (EQ-0001) o un
 * serial que ya existe, se actualiza ese equipo; si no, se crea. Las celdas vacías no borran nada.
 */
class EquiposTiImportador extends ImportadorExcel
{
    protected ?array $perm = null;

    protected function perm(): array
    {
        return $this->perm ??= InventarioTiServicio::permisos();
    }

    public function titulo(): string
    {
        return 'Inventario de equipos de TI';
    }

    public function descripcion(): string
    {
        return 'Computadores, celulares, impresoras, servidores y red con su responsable, compañía y características.';
    }

    public function area(): string
    {
        return 'Tecnología';
    }

    public function icono(): string
    {
        return 'fas fa-laptop';
    }

    public function puede(?User $usuario): bool
    {
        return (bool) ($usuario && InventarioTiServicio::permisos($usuario)['gestionar']);
    }

    public function reglaActualizar(): string
    {
        return 'Si la fila trae el código del equipo (EQ-0001) o un serial que ya está en el inventario, se actualiza ese equipo; si no, se crea uno nuevo. Las celdas vacías no borran lo que ya tiene el equipo.';
    }

    public function urlVolver(): ?string
    {
        return route('infra.pti.inventario.index');
    }

    public function columnas(): array
    {
        $p = $this->perm();
        $E = InventarioTiServicio::ETIQUETAS;
        $cols = [
            ['clave' => 'ID', 'titulo' => 'Código del equipo', 'ayuda' => 'Déjelo vacío para equipos nuevos (el sistema le asigna EQ-…). Escríbalo para actualizar uno que ya existe.', 'ejemplo' => 'EQ-0012', 'alias' => ['codigo', 'id', 'codigo pti']],
            ['clave' => 'Tipo', 'titulo' => $E['Tipo'], 'requerido' => true, 'tipo' => 'lista', 'lista' => array_values(ReglasInventario::TIPOS), 'ejemplo' => 'Portátil', 'alias' => ['tipo']],
            ['clave' => 'Empresa', 'titulo' => $E['Empresa'], 'requerido' => true, 'sugerencias' => InventarioTiServicio::empresas(), 'ayuda' => 'Compañía dueña del equipo.', 'ejemplo' => 'Proservis', 'alias' => ['empresa']],
            ['clave' => 'Estado', 'titulo' => $E['Estado'], 'tipo' => 'lista', 'lista' => ReglasInventario::ESTADOS, 'ayuda' => 'Si se deja vacío en un equipo nuevo queda Activo.', 'ejemplo' => 'Activo'],
            ['clave' => 'Marca', 'titulo' => $E['Marca'], 'largo' => 50, 'ejemplo' => 'Lenovo'],
            ['clave' => 'Modelo', 'titulo' => $E['Modelo'], 'largo' => 50, 'ejemplo' => 'ThinkPad E14'],
            ['clave' => 'Serial', 'titulo' => $E['Serial'], 'largo' => 50, 'ayuda' => 'No se puede repetir (salvo en servidores virtuales).', 'ejemplo' => 'PF3ABC12', 'alias' => ['serie', 'numero de serie']],
            ['clave' => 'Etiqueta', 'titulo' => $E['Etiqueta'], 'largo' => 40, 'ejemplo' => 'TI-045'],
            ['clave' => 'Usuario', 'titulo' => $E['Usuario'], 'largo' => 150, 'ayuda' => 'Nombre de quien tiene el equipo.', 'ejemplo' => 'Ana Pérez', 'alias' => ['usuario', 'responsable']],
            ['clave' => 'Documento', 'titulo' => 'Cédula del usuario', 'largo' => 30, 'ayuda' => 'Si se escribe, el equipo queda a nombre de esa persona en OpForce (terceros).', 'ejemplo' => '1144000000', 'alias' => ['cedula', 'documento']],
            ['clave' => 'Correo', 'titulo' => $E['Correo'], 'tipo' => 'correo', 'ejemplo' => 'ana.perez@empresa.com'],
            ['clave' => 'Cargo', 'titulo' => $E['Cargo'], 'largo' => 100],
            ['clave' => 'Proceso', 'titulo' => $E['Proceso'], 'largo' => 80],
            ['clave' => 'Ciudad', 'titulo' => $E['Ciudad'], 'largo' => 60, 'ejemplo' => 'Cali'],
            ['clave' => 'NombreEquipo', 'titulo' => $E['NombreEquipo'], 'largo' => 60, 'alias' => ['hostname']],
            ['clave' => 'SO', 'titulo' => $E['SO'], 'largo' => 60, 'ejemplo' => 'Windows 11 Pro', 'alias' => ['so']],
            ['clave' => 'Procesador', 'titulo' => $E['Procesador'], 'largo' => 100, 'ejemplo' => 'Intel Core i5-1235U'],
            ['clave' => 'RamGB', 'titulo' => $E['RamGB'], 'tipo' => 'numero', 'ejemplo' => '16', 'alias' => ['ram']],
            ['clave' => 'DiscoGB', 'titulo' => $E['DiscoGB'], 'tipo' => 'numero', 'ejemplo' => '512', 'alias' => ['disco']],
            ['clave' => 'TipoDisco', 'titulo' => $E['TipoDisco'], 'tipo' => 'lista', 'lista' => ['Sólido', 'Mecánico']],
            ['clave' => 'Antivirus', 'titulo' => $E['Antivirus'], 'tipo' => 'sino'],
            ['clave' => 'Office', 'titulo' => $E['Office'], 'largo' => 60],
            ['clave' => 'IP', 'titulo' => $E['IP'], 'largo' => 45],
            ['clave' => 'MAC', 'titulo' => $E['MAC'], 'largo' => 30],
            ['clave' => 'IMEI', 'titulo' => $E['IMEI'], 'largo' => 30],
            ['clave' => 'CargadorModelo', 'titulo' => $E['CargadorModelo'], 'largo' => 60],
            ['clave' => 'CargadorSerial', 'titulo' => $E['CargadorSerial'], 'largo' => 60],
            ['clave' => 'Licencias', 'titulo' => $E['Licencias'], 'largo' => 500],
            ['clave' => 'UltMantenimiento', 'titulo' => $E['UltMantenimiento'], 'tipo' => 'fecha', 'ayuda' => 'Si cambia, se cierra el mantenimiento programado y se agenda el siguiente.'],
            ['clave' => 'FechaIngreso', 'titulo' => $E['FechaIngreso'], 'tipo' => 'fecha'],
            ['clave' => 'Observaciones', 'titulo' => $E['Observaciones'], 'largo' => 1000],
        ];
        if ($p['sensibles']) {
            array_push($cols,
                ['clave' => 'Celular', 'titulo' => $E['Celular'], 'largo' => 20],
                ['clave' => 'Cuenta', 'titulo' => $E['Cuenta'], 'largo' => 150],
                ['clave' => 'AnyDesk', 'titulo' => $E['AnyDesk'], 'largo' => 40]);
        }
        if ($p['costos']) {
            array_push($cols,
                ['clave' => 'FormaCompra', 'titulo' => $E['FormaCompra'], 'tipo' => 'lista', 'lista' => ReglasInventario::FORMAS_COMPRA],
                ['clave' => 'ValorCompra', 'titulo' => $E['ValorCompra'], 'tipo' => 'numero', 'ejemplo' => '3500000'],
                ['clave' => 'Proveedor', 'titulo' => $E['Proveedor'], 'largo' => 150],
                ['clave' => 'Factura', 'titulo' => $E['Factura'], 'largo' => 40],
                ['clave' => 'FechaFactura', 'titulo' => $E['FechaFactura'], 'tipo' => 'fecha']);
        }

        return $cols;
    }

    /** Equipo que ya existe: por el código (EQ-0001, TI-0001 o id) o por el serial. */
    protected function existente(array $f): ?int
    {
        if (($f['ID'] ?? '') !== '') {
            $id = InventarioTiServicio::idPorCodigo($f['ID']);
            if (! $id) {
                throw new RuntimeException('No existe un equipo con el código «'.$f['ID'].'». Para crearlo, deje vacío el código.');
            }

            return $id;
        }
        if (($f['Serial'] ?? '') !== '' && ($f['Tipo'] ?? '') !== 'Servidor virtual') {
            $id = DB::table('ACTIVOS_FICHAS as a')->leftJoin('INFRA_ESPECIFICACIONES as e', 'e.ACFI_ID', '=', 'a.ACFI_ID')
                ->whereNull('a.ACFI_FECHAELIMINADO')
                ->whereRaw('upper(regexp_replace(a."ACFI_SERIAL", \'\s+\', \'\', \'g\')) = ?', [ReglasInventario::serialClave($f['Serial'])])
                ->where(fn ($q) => $q->whereNull('e.INES_TIPO')->orWhere('e.INES_TIPO', '<>', 'servidor_virtual'))
                ->whereNotNull('e.INES_ID')->value('a.ACFI_ID');

            return $id ? (int) $id : null;
        }

        return null;
    }

    public function guardar(array $fila): array
    {
        $perm = $this->perm();
        $id = $this->existente($fila);
        $doc = trim((string) ($fila['Documento'] ?? ''));
        unset($fila['ID'], $fila['Documento']);
        // Las celdas vacías no cambian nada.
        $d = array_filter($fila, fn ($v) => $v !== '' && $v !== null);
        $tercero = null;
        if ($doc !== '') {
            $tercero = InventarioTiServicio::terceroPorDocumento($doc);
            if (! $tercero) {
                throw new RuntimeException('No hay una persona con la cédula «'.$doc.'» en terceros.');
            }
        }

        if ($id) {
            $antes = InventarioTiServicio::fila($id);
            $cambia = array_filter($d, function ($v, $k) use ($antes) {
                $a = $antes[$k] ?? '';

                return is_numeric($v) && is_numeric($a) ? abs((float) $v - (float) $a) > 0.0001 : mb_strtolower(trim((string) $a)) !== mb_strtolower(trim((string) $v));
            }, ARRAY_FILTER_USE_BOTH);
            if (! $cambia && ! $tercero) {
                return ['accion' => 'omitido', 'ref' => $this->ref($antes), 'mensaje' => 'Ya estaba igual.'];
            }
            InventarioTiServicio::guardar($cambia ?: [], $id, $perm, 'Actualizado por carga masiva', true, $tercero);

            return ['accion' => 'actualizado', 'ref' => $this->ref(InventarioTiServicio::fila($id)), 'mensaje' => $cambia ? 'Cambia: '.implode(', ', array_map(fn ($k) => InventarioTiServicio::ETIQUETAS[$k] ?? $k, array_keys($cambia))) : 'Cambia el responsable.'];
        }
        $id = InventarioTiServicio::guardar($d, null, $perm, 'Creado por carga masiva', true, $tercero);

        return ['accion' => 'creado', 'ref' => $this->ref(InventarioTiServicio::fila($id))];
    }

    protected function ref(?array $e): string
    {
        if (! $e) {
            return '';
        }

        return trim($e['ID'].' · '.$e['Tipo'].' '.trim($e['Marca'].' '.$e['Modelo']).($e['Usuario'] ? ' · '.$e['Usuario'] : ''));
    }

    public function filasActuales(): ?iterable
    {
        $p = $this->perm();
        foreach (InventarioTiServicio::evaluadas()['filas'] as $r) {
            $r = InventarioTiServicio::recortar($r, $p);
            foreach (['RamGB', 'DiscoGB', 'ValorCompra'] as $k) {
                if (isset($r[$k]) && ! $r[$k]) {
                    $r[$k] = '';
                }
            }
            yield $r;
        }
    }
}
