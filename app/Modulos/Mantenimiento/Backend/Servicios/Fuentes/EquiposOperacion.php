<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios\Fuentes;

use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Nucleo\Backend\Contratos\EquiposMantenimiento;
use Illuminate\Support\Facades\DB;

/**
 * Mantenimiento entrega sus equipos a la operación (contrato del Núcleo EquiposMantenimiento): hoy lo usa
 * Indega › Equipos para registrar los montacargas, patinadores y baterías de la bodega (se crean AQUÍ, con su plan),
 * saber si están disponibles, registrar el horómetro al entregarlos y convertir una falla del turno en OT correctiva.
 * Un solo maestro: Indega no tiene catálogo propio de equipos.
 */
class EquiposOperacion implements EquiposMantenimiento
{
    /** Grupo de activos de los equipos de bodega (montacargas, patinadores y baterías). */
    public const GRUPO_BODEGA = 'MONTACARGAS';

    // Si las tablas de Mantenimiento no están (Fuentes::disponible()), responde «sin enlace» y la operación sigue.

    public function tiposBodega(): array
    {
        if (! Fuentes::disponible()) {
            return [];
        }
        $grupo = DB::table('ACTIVOS_GRUPOS')->where('ACGR_DESCRIPCION', self::GRUPO_BODEGA)->value('ACGR_ID');

        return Tipo::query()->where('MTTI_ACTIVO', true)->when($grupo, fn ($q) => $q->where('ACGR_ID', $grupo), fn ($q) => $q->where('MTTI_CLAVE', 'like', 'montacargas%'))
            ->orderBy('MTTI_ORDEN')->pluck('MTTI_NOMBRE', 'MTTI_CLAVE')->all();
    }

    public function registrar(string $tipo, string $placa, ?string $nombre = null): array
    {
        $placa = EquiposServicio::normalizarAlias($placa);
        $tipos = $this->tiposBodega();
        if ($placa === '') {
            throw new \DomainException('Falta la placa o el número interno del equipo.');
        }
        if (! isset($tipos[$tipo])) {
            throw new \DomainException('Ese tipo de equipo no está en la biblioteca de Mantenimiento.');
        }
        if ($ya = $this->buscar($placa)) {
            return $ya; // ya estaba registrado: no se duplica
        }
        $f = EquiposServicio::crear([
            'tipo' => $tipo, 'nombre' => trim((string) $nombre) ?: $tipos[$tipo].' '.$placa,
            'alias' => [['MONTACARGA', $placa]], 'especificaciones' => ['placa' => $placa],
        ]);

        return $this->estados([$f->ACFI_ID])[$f->ACFI_ID];
    }

    public function buscar(string $codigo): ?array
    {
        $c = EquiposServicio::normalizarAlias($codigo);
        if ($c === '' || ! Fuentes::disponible()) {
            return null;
        }
        $id = EquiposServicio::porAlias('MONTACARGA', $c)
            ?? DB::table('ACTIVOS_FICHAS')->whereNull('ACFI_FECHAELIMINADO')->whereRaw('UPPER("ACFI_CODIGO") = ?', [$c])->value('ACFI_ID');

        return $id ? ($this->estados([(int) $id])[(int) $id] ?? null) : null;
    }

    public function estados(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (! $ids || ! Fuentes::disponible()) {
            return [];
        }
        $proximo = DB::table('MTTO_PROGRAMACION')->whereIn('ACFI_ID', $ids)->whereIn('MTPR_ESTADO', ['VENCIDO', 'PROXIMO'])
            ->orderByRaw("CASE \"MTPR_ESTADO\" WHEN 'VENCIDO' THEN 0 ELSE 1 END")->get(['ACFI_ID', 'MTPR_ESTADO', 'MTPR_PROXIMAFECHA'])
            ->groupBy('ACFI_ID')->map(fn ($g) => $g->first());

        return DB::table('ACTIVOS_FICHAS as f')->leftJoin('MTTO_TIPOS as t', 't.MTTI_ID', '=', 'f.MTTI_ID')
            ->whereIn('f.ACFI_ID', $ids)->whereNull('f.ACFI_FECHAELIMINADO')
            ->get(['f.ACFI_ID', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 'f.ACFI_ESTADOOPERATIVO', 'f.ACFI_LECTURAACTUAL', 't.MTTI_CLAVE', 't.MTTI_NOMBRE'])
            ->mapWithKeys(function ($f) use ($proximo) {
                $estado = $f->ACFI_ESTADOOPERATIVO ?: 'OPERATIVO';
                $p = $proximo[$f->ACFI_ID] ?? null;

                return [(int) $f->ACFI_ID => [
                    'id' => (int) $f->ACFI_ID, 'codigo' => $f->ACFI_CODIGO, 'nombre' => $f->ACFI_DESCRIPCION, 'tipo' => $f->MTTI_CLAVE, 'tipoNombre' => $f->MTTI_NOMBRE,
                    'estado' => $estado, 'url' => route('mtto.equipos.show', (int) $f->ACFI_ID),
                    'disponible' => $estado === 'OPERATIVO', 'lectura' => $f->ACFI_LECTURAACTUAL !== null ? (float) $f->ACFI_LECTURAACTUAL : null,
                    'proximo' => $p ? ($p->MTPR_ESTADO === 'VENCIDO' ? 'Mantenimiento vencido' : 'Mantenimiento próximo'.($p->MTPR_PROXIMAFECHA ? ' ('.$p->MTPR_PROXIMAFECHA.')' : '')) : null,
                ]];
            })->all();
    }

    public function registrarLectura(int $id, float $valor, string $origen, int $origenId): ?string
    {
        if (! Fuentes::disponible()) {
            return 'Mantenimiento no está disponible: la lectura no se registró.';
        }
        $l = LecturasServicio::registrar($id, $valor, null, $origen, $origenId);

        return $l ? null : (LecturasServicio::$ultimoAviso ?? 'La lectura no se aceptó.');
    }

    public function reportarFalla(int $id, string $descripcion, string $origen, int $origenId, bool $grave = false): ?int
    {
        return Fuentes::seguro('falla '.$origen.' #'.$origenId, function () use ($id, $descripcion, $origen, $origenId, $grave) {
            $codigo = DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $id)->value('ACFI_CODIGO');
            $ot = Fuentes::crearOt($id, $origen, $origenId, [
                'descripcion' => 'Correctivo por falla reportada en la operación del equipo '.$codigo,
                'prioridad' => $grave ? 'ALTA' : 'MEDIA',
                'falla' => mb_substr($descripcion, 0, 250),
                'observaciones' => 'Creada automáticamente desde '.$origen.' #'.$origenId.'.',
                'fechaEstimada' => now()->startOfDay()->addDays($grave ? 1 : 3),
            ]);
            if ($ot && $grave) {
                Fuentes::estadoOperativo($id, 'FUERA DE SERVICIO');
            }

            return $ot?->ORTR_ID;
        });
    }
}
