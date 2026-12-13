<?php

namespace App\Modulos\Infraestructura\Backend\Servicios;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;
use App\Modulos\Infraestructura\Backend\Modelos\Acta;
use App\Modulos\Infraestructura\Backend\Modelos\Especificacion;
use App\Modulos\Infraestructura\Backend\Modelos\Historial;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\InventarioTiServicio;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\MantenimientosTiServicio;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de Infraestructura: los equipos de TI son activos de la empresa
 * (ACTIVOS_FICHAS de un grupo tecnológico) con su ficha técnica; las actas
 * firmadas cambian quién tiene cada equipo.
 */
class InfraestructuraServicio
{
    /*
     * Tipos y estados de equipo: la única fuente es ReglasInventario (TIPOS, ICONOS, ESTADOS). Aquí solo quedan
     * los tipos de acta, que son propios de las actas de entrega.
     */

    public const TIPOS_ACTA = [
        'entrega' => ['label' => 'Entrega', 'icon' => 'fas fa-hand-holding', 'color' => '#008358', 'guia' => 'TIC entrega equipos a una persona; desde la firma quedan a su cargo.'],
        'devolucion' => ['label' => 'Devolución', 'icon' => 'fas fa-rotate-left', 'color' => '#2f63c9', 'guia' => 'La persona devuelve los equipos a TIC; quedan disponibles.'],
        'traslado' => ['label' => 'Traslado', 'icon' => 'fas fa-right-left', 'color' => '#5662b9', 'guia' => 'Los equipos pasan de una persona a otra.'],
        'baja' => ['label' => 'Baja', 'icon' => 'fas fa-trash-can', 'color' => '#be222a', 'guia' => 'Los equipos salen del inventario (daño, pérdida u obsolescencia).'],
    ];

    public static function puede(string $que): bool
    {
        $u = auth()->user();
        if (! $u) {
            return false;
        }
        if ($u->hasAnyRole(['admin', 'owner'])) {
            return true;
        }
        try {
            return match ($que) {
                'ver' => $u->can('infra-ver') || $u->can('infra-gestionar'),
                'gestionar' => $u->can('infra-gestionar'),
                default => false,
            };
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function autorizar(string $que): void
    {
        abort_unless(static::puede($que), 403, 'No tienes permiso para esta opción de Infraestructura.');
    }

    /** Grupo de activos para los equipos de TI (lo crea si no existe). */
    public static function grupoTi(): ActivoGrupo
    {
        $g = ActivoGrupo::query()->where('ACGR_TECNOLOGIA', true)->orderBy('ACGR_ID')->first();
        if ($g) {
            return $g;
        }
        $g = ActivoGrupo::query()->where('ACGR_CODIGO', 'TI')->first() ?? ActivoGrupo::create(['ACGR_CODIGO' => 'TI', 'ACGR_DESCRIPCION' => 'EQUIPOS DE TECNOLOGÍA']);
        DB::table('ACTIVOS_GRUPOS')->where('ACGR_ID', $g->ACGR_ID)->update(['ACGR_TECNOLOGIA' => true]);

        return $g->refresh();
    }

    /** Consulta de equipos de TI (activos de grupos tecnológicos o con ficha técnica). */
    public static function equipos()
    {
        $grupos = ActivoGrupo::query()->where('ACGR_TECNOLOGIA', true)->pluck('ACGR_ID');

        return ActivoFicha::query()->withoutAppends()
            ->where(fn ($q) => $q->whereIn('ACGR_ID', $grupos)->orWhereIn('ACFI_ID', Especificacion::query()->select('ACFI_ID')));
    }

    /**
     * Código interno del activo (ACTIVOS_FICHAS.ACFI_CODIGO, TI-0001). Activos lo exige único; no se muestra en las
     * pantallas de TI: el código visible del equipo, el del QR, es INES_CODIGOPTI (EQ-0001, ver siguienteCodigoPti()).
     * Lo usan también el importador de la Plataforma TI (módulo Tic).
     */
    public static function siguienteCodigo(): string
    {
        $n = (int) ActivoFicha::withTrashed()->where('ACFI_CODIGO', 'like', 'TI-%')->count() + 1;
        do {
            $codigo = 'TI-'.str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (ActivoFicha::withTrashed()->where('ACFI_CODIGO', $codigo)->exists());

        return $codigo;
    }

    /** Siguiente código visible del equipo (INES_CODIGOPTI): EQ-0001, la misma serie de los QR ya impresos. */
    public static function siguienteCodigoPti(): string
    {
        $max = (int) DB::table('INFRA_ESPECIFICACIONES')->whereRaw('"INES_CODIGOPTI" ~ ?', ['^EQ-[0-9]+$'])
            ->selectRaw('max(substring("INES_CODIGOPTI" from 4)::int) m')->value('m');
        $n = $max + 1;
        do {
            $codigo = 'EQ-'.str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (DB::table('INFRA_ESPECIFICACIONES')->where('INES_CODIGOPTI', $codigo)->exists());

        return $codigo;
    }

    /** Código que se muestra de un equipo: el EQ-0001 si lo tiene; si no, el del activo. */
    public static function codigoVisible(?Especificacion $sp, ?ActivoFicha $a): string
    {
        return (string) (($sp->INES_CODIGOPTI ?? null) ?: ($a->ACFI_CODIGO ?? ''));
    }

    /**
     * Aplica un acta firmada. Para cada equipo deja todo en un solo modelo de responsable:
     *  - ACTIVOS_FICHAS.TERC_ID (el tercero del acta; si el acta no lo trae, se busca por la cédula y luego por el nombre),
     *  - INES_USUARIONOMBRE / INES_USUARIOCORREO / INES_CARGO (lo que ve el inventario) y
     *  - una fila en INFRA_HISTORIAL (hoja de vida), a través de InventarioTiServicio::guardar.
     * La baja además pasa el equipo a «De baja» y quita sus mantenimientos pendientes.
     */
    public static function aplicar(Acta $acta): void
    {
        $tipo = $acta->INAC_TIPO;
        $nota = 'Acta '.$acta->codigo.' ('.(static::TIPOS_ACTA[$tipo]['label'] ?? $tipo).')';
        $perm = ['sensibles' => false, 'costos' => false];
        $entrega = in_array($tipo, ['entrega', 'traslado'], true);
        $tercero = null;
        $correo = '';
        if ($entrega) {
            $tercero = $acta->TERC_ID ? (int) $acta->TERC_ID
                : (InventarioTiServicio::terceroPorDocumento($acta->INAC_PERSONADOCUMENTO) ?? InventarioTiServicio::terceroPorNombre((string) $acta->INAC_PERSONANOMBRE));
            $correo = InventarioTiServicio::correoDeTercero($tercero, $acta->INAC_PERSONADOCUMENTO);
        }

        foreach ($acta->items as $item) {
            $d = match ($tipo) {
                'entrega', 'traslado' => array_filter(['Usuario' => (string) $acta->INAC_PERSONANOMBRE, 'Correo' => $correo, 'Cargo' => (string) $acta->INAC_PERSONACARGO], fn ($v) => $v !== ''),
                'devolucion' => ['Usuario' => ''],
                'baja' => ['Usuario' => '', 'Estado' => 'De baja'],
                default => [],
            };
            if (! $d) {
                continue;
            }
            // Si cambia el usuario y no se conoce su correo, guardar() borra el del anterior.
            $ultimo = (int) Historial::query()->where('ACFI_ID', $item->ACFI_ID)->max('INHI_ID');
            InventarioTiServicio::guardar($d, (int) $item->ACFI_ID, $perm, $nota, false);
            if ((int) Historial::query()->where('ACFI_ID', $item->ACFI_ID)->max('INHI_ID') === $ultimo) {
                // nada cambió en el inventario (p. ej. se le vuelve a entregar a la misma persona): el acta igual queda en la hoja de vida
                Historial::create(['ACFI_ID' => $item->ACFI_ID, 'INHI_FECHA' => now(), 'USER_ID' => auth()->id(),
                    'INHI_AUTORNOMBRE' => mb_substr((string) (auth()->user()->name ?? auth()->user()->username ?? 'Sistema'), 0, 150),
                    'INHI_TIPO' => 'Acta', 'INHI_DETALLE' => mb_substr($nota.' firmada · '.$acta->INAC_PERSONANOMBRE, 0, 500)]);
            }

            // El acta manda sobre la búsqueda por nombre que hace guardar(): el responsable es el tercero del acta.
            $cambios = ['TERC_ID' => $entrega ? $tercero : null, 'ACFI_MODIFICADOPOR' => auth()->user()->username ?? 'SYSTEM', 'ACFI_FECHAMODIFICADO' => now()];
            if ($tipo === 'baja') {
                $cambios += ['ACFI_ESTADO' => 'BAJA', 'ACFI_FECHABAJA' => $acta->INAC_FECHA];
                MantenimientosTiServicio::desprogramar([(int) $item->ACFI_ID]);
            }
            ActivoFicha::query()->where('ACFI_ID', $item->ACFI_ID)->update($cambios);
        }
    }
}
