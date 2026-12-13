<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Nucleo\Backend\Contratos\ImportadorExcel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Carga masiva de equipos de mantenimiento (embarcaciones, motores, vehículos, maquinaria,
 * herramientas…). Los nuevos se crean con EquiposServicio::crear, igual que «Nuevo equipo»: con su
 * plan de la biblioteca según el tipo y la lectura inicial. Si el código ya existe, se actualizan sus
 * datos básicos (nombre, marca, modelo, serial, responsable, ubicación, estado, observaciones).
 */
class EquiposImportador extends ImportadorExcel
{
    public function titulo(): string
    {
        return 'Equipos de mantenimiento';
    }

    public function descripcion(): string
    {
        return 'Embarcaciones, motores, vehículos, maquinaria y herramientas, con su plan de mantenimiento según el tipo.';
    }

    public function area(): string
    {
        return 'Mantenimiento';
    }

    public function icono(): string
    {
        return 'fas fa-screwdriver-wrench';
    }

    public function puede(?User $usuario): bool
    {
        return (bool) $usuario && ($usuario->hasAnyRole(['owner']) || $usuario->hasAnyPermission(['mantenimiento-gestionar', 'mantenimiento-admin']));
    }

    public function reglaActualizar(): string
    {
        return 'Si el código ya existe, se actualizan sus datos básicos; si no (o se deja vacío), se crea el equipo con el plan de su tipo. Las celdas vacías no borran nada.';
    }

    public function urlVolver(): ?string
    {
        return route('mtto.equipos.index');
    }

    protected function tipos(): array
    {
        return Tipo::query()->where('MTTI_ACTIVO', true)->orderBy('MTTI_NOMBRE')->pluck('MTTI_NOMBRE', 'MTTI_ID')->all();
    }

    protected function ubicaciones(): array
    {
        return DB::table('ACTIVOS_LOCACIONES')->whereNull('ACLO_FECHAELIMINADO')->orderBy('ACLO_DESCRIPCION')->pluck('ACLO_DESCRIPCION', 'ACLO_ID')->all();
    }

    public function columnas(): array
    {
        return [
            ['clave' => 'codigo', 'titulo' => 'Código', 'largo' => 20, 'ayuda' => 'Vacío: se le asigna el siguiente del tipo (GUA-01…). Si ya existe, se actualiza ese equipo.', 'ejemplo' => 'LAN-07'],
            ['clave' => 'tipo', 'titulo' => 'Tipo de equipo', 'tipo' => 'lista', 'lista' => array_values($this->tipos()), 'ayuda' => 'Obligatorio para equipos nuevos: define el plan de mantenimiento.'],
            ['clave' => 'nombre', 'titulo' => 'Nombre', 'largo' => 100, 'ejemplo' => 'Lancha Yamaha 7'],
            ['clave' => 'marca', 'titulo' => 'Marca', 'largo' => 50],
            ['clave' => 'modelo', 'titulo' => 'Modelo', 'largo' => 50],
            ['clave' => 'serial', 'titulo' => 'Serial', 'largo' => 50],
            ['clave' => 'padre', 'titulo' => 'Código del equipo padre', 'largo' => 20, 'ayuda' => 'Para un motor: el código de su embarcación (debe existir o venir antes en el archivo).'],
            ['clave' => 'responsable', 'titulo' => 'Cédula del responsable', 'largo' => 50],
            ['clave' => 'ubicacion', 'titulo' => 'Ubicación', 'tipo' => 'lista', 'lista' => array_values($this->ubicaciones())],
            ['clave' => 'medidor', 'titulo' => 'Medidor', 'tipo' => 'lista', 'lista' => EquiposServicio::MEDIDORES, 'ayuda' => 'HORAS (horómetro), KM (odómetro) o NINGUNO. Vacío: el del tipo.'],
            ['clave' => 'lectura', 'titulo' => 'Lectura actual', 'tipo' => 'numero', 'ayuda' => 'Horas o km de hoy (solo equipos nuevos).'],
            ['clave' => 'estado', 'titulo' => 'Estado operativo', 'tipo' => 'lista', 'lista' => EquiposServicio::ESTADOS_OPERATIVOS],
            ['clave' => 'fecha_compra', 'titulo' => 'Fecha de compra', 'tipo' => 'fecha'],
            ['clave' => 'precio_compra', 'titulo' => 'Valor de compra', 'tipo' => 'numero'],
            ['clave' => 'observaciones', 'titulo' => 'Observaciones', 'largo' => 300],
        ];
    }

    protected function idPorCodigo(string $codigo): ?int
    {
        $q = DB::table('ACTIVOS_FICHAS')->whereNull('ACFI_FECHAELIMINADO')->whereRaw('upper("ACFI_CODIGO") = ?', [mb_strtoupper(trim($codigo))]);
        $id = EquiposServicio::sinTecnologia(clone $q)->value('ACFI_ID');
        if (! $id && $q->exists()) {
            throw new RuntimeException('El código «'.$codigo.'» es de un equipo de TI: esos se cargan en Tecnología › Inventario de equipos.');
        }

        return $id ? (int) $id : null;
    }

    public function guardar(array $f): array
    {
        $d = array_filter($f, fn ($v) => $v !== '' && $v !== null);
        $terc = null;
        if (isset($d['responsable'])) {
            $terc = DB::table('TERCEROS')->whereNull('TERC_FECHAELIMINADO')->where('TERC_IDENTIFICACION', preg_replace('/[\s.]/u', '', $d['responsable']))->value('TERC_ID');
            if (! $terc) {
                throw new RuntimeException('No hay una persona con la cédula «'.$d['responsable'].'».');
            }
        }
        $padre = null;
        if (isset($d['padre'])) {
            $padre = $this->idPorCodigo($d['padre']);
            if (! $padre) {
                throw new RuntimeException('No existe el equipo padre «'.$d['padre'].'».');
            }
        }
        $aclo = isset($d['ubicacion']) ? (array_search($d['ubicacion'], $this->ubicaciones(), true) ?: null) : null;
        $mtti = isset($d['tipo']) ? (array_search($d['tipo'], $this->tipos(), true) ?: null) : null;
        $id = isset($d['codigo']) ? $this->idPorCodigo($d['codigo']) : null;

        if ($id) {
            $a = ActivoFicha::query()->withoutAppends()->findOrFail($id);
            $cambios = array_filter([
                'ACFI_DESCRIPCION' => isset($d['nombre']) ? mb_substr(mb_strtoupper($d['nombre']), 0, 100) : null,
                'ACFI_MARCA' => isset($d['marca']) ? mb_substr($d['marca'], 0, 50) : null, 'ACFI_MODELO' => isset($d['modelo']) ? mb_substr($d['modelo'], 0, 50) : null,
                'ACFI_SERIAL' => isset($d['serial']) ? mb_substr($d['serial'], 0, 50) : null, 'TERC_ID' => $terc, 'ACLO_ID' => $aclo, 'ACFI_PADRE_ID' => $padre,
                'ACFI_MEDIDOR' => $d['medidor'] ?? null, 'ACFI_ESTADOOPERATIVO' => $d['estado'] ?? null, 'ACFI_FECHACOMPRA' => $d['fecha_compra'] ?? null,
                'ACFI_PRECIOCOMPRA' => isset($d['precio_compra']) ? (int) round($d['precio_compra']) : null,
                'ACFI_OBSERVACIONES' => isset($d['observaciones']) ? mb_substr($d['observaciones'], 0, 300) : null, 'MTTI_ID' => $mtti,
            ], fn ($v) => $v !== null);
            if ($padre === $id) {
                throw new RuntimeException('Un equipo no puede ser su propio padre.');
            }
            $dif = array_keys(array_filter($cambios, fn ($v, $k) => (string) $a->{$k} !== (string) $v && ! ($k === 'ACFI_FECHACOMPRA' && substr((string) $a->{$k}, 0, 10) === $v), ARRAY_FILTER_USE_BOTH));
            if (! $dif) {
                return ['accion' => 'omitido', 'ref' => $a->ACFI_CODIGO.' · '.$a->ACFI_DESCRIPCION, 'mensaje' => 'Ya estaba igual.'];
            }
            $a->forceFill(array_intersect_key($cambios, array_flip($dif)))->save();
            if (in_array('MTTI_ID', $dif, true) || in_array('ACFI_MEDIDOR', $dif, true)) {
                ProgramadorServicio::recalcular($a->ACFI_ID);
            }

            return ['accion' => 'actualizado', 'ref' => $a->ACFI_CODIGO.' · '.$a->ACFI_DESCRIPCION, 'mensaje' => count($dif).' dato'.(count($dif) === 1 ? '' : 's').' cambia'.(count($dif) === 1 ? '' : 'n').'.'];
        }

        if (! $mtti) {
            throw ValidationException::withMessages(['tipo' => 'Es obligatorio para un equipo nuevo.']);
        }
        $f = EquiposServicio::crear([
            'mtti_id' => $mtti, 'codigo' => $d['codigo'] ?? null, 'nombre' => $d['nombre'] ?? null, 'marca' => $d['marca'] ?? null, 'modelo' => $d['modelo'] ?? null,
            'serial' => $d['serial'] ?? null, 'padre_id' => $padre, 'terc_id' => $terc, 'aclo_id' => $aclo, 'medidor' => $d['medidor'] ?? null,
            'lectura' => $d['lectura'] ?? null, 'estado_operativo' => $d['estado'] ?? null, 'fecha_compra' => $d['fecha_compra'] ?? null,
            'precio_compra' => isset($d['precio_compra']) ? (int) round($d['precio_compra']) : null, 'observaciones' => $d['observaciones'] ?? null,
        ]);

        return ['accion' => 'creado', 'ref' => $f->ACFI_CODIGO.' · '.$f->ACFI_DESCRIPCION];
    }
}
