<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Campana de la barra superior · para quien pidió el soporte (el solicitante, por usuario o por correo, como
 * CasosServicio::esSolicitanteDe):
 *  · «TI respondió tu caso»: el último comentario público de otra persona, si es más nuevo que su propia última respuesta
 *    (de los últimos 15 días). Las notas internas del equipo no se avisan.
 *  · «Tu caso quedó resuelto»: mientras esté Resuelto y no se haya cerrado, para que confirme si funcionó o lo reabra.
 */
class AvisosMisCasosFuente implements FuenteAvisos
{
    public const DIAS = 15;

    public function avisos(User $u): array
    {
        $correo = mb_strtolower(trim((string) $u->email));
        $mios = fn ($q) => $q->where('s.USER_ID', $u->id)
            ->when($correo !== '', fn ($w) => $w->orWhereRaw('lower(trim(s."TISO_SOLICITANTECORREO")) = ?', [$correo]));
        $base = fn () => DB::table('TIC_SOLICITUDES as s')->whereNull('s.TISO_FECHAELIMINADO')->where($mios);
        $codigo = fn ($r) => $r->TISO_CODIGOPTI ?: 'TIC-'.str_pad((string) $r->TISO_ID, 5, '0', STR_PAD_LEFT);
        $out = [];

        // Resueltos esperando su confirmación
        foreach ($base()->where('s.TISO_ESTADO', 'resuelta')->orderByDesc('s.TISO_FECHARESOLUCION')->limit(10)
            ->get(['s.TISO_ID', 's.TISO_CODIGOPTI', 's.TISO_TITULO', 's.TISO_FECHARESOLUCION']) as $r) {
            $out['c'.$r->TISO_ID] = [
                'id' => 'tic:resuelto:'.$r->TISO_ID.':'.Carbon::parse($r->TISO_FECHARESOLUCION ?? 'now')->timestamp,
                'tipo' => 'solicitud',
                'icono' => 'fa-circle-check',
                'titulo' => 'Tu caso '.$codigo($r).' quedó resuelto',
                'texto' => Str::limit((string) $r->TISO_TITULO, 110).' · Confirma si funcionó o reábrelo.',
                'nivel' => 'alto',
                'fecha' => $r->TISO_FECHARESOLUCION ? Carbon::parse($r->TISO_FECHARESOLUCION)->toIso8601String() : null,
                'url' => route('tic.pti.casos.show', $r->TISO_ID),
            ];
        }

        // Respuestas públicas de otra persona, más nuevas que la última suya en ese caso
        $respuestas = DB::table('TIC_SOLICITUDES_NOTAS as n')
            ->join('TIC_SOLICITUDES as s', 's.TISO_ID', '=', 'n.TISO_ID')
            ->whereNull('s.TISO_FECHAELIMINADO')->where($mios)
            ->where('s.TISO_ESTADO', '<>', 'cerrada')
            ->where('n.TISN_TIPO', 'comentario')->whereNull('n.TISN_FECHAELIMINADO')
            ->where('n.TISN_FECHACREADO', '>=', now()->subDays(self::DIAS))
            ->where(fn ($w) => $w->whereNull('n.USER_ID')->orWhere('n.USER_ID', '<>', $u->id))
            ->whereNotExists(fn ($q) => $q->from('TIC_SOLICITUDES_NOTAS as m')->whereColumn('m.TISO_ID', 'n.TISO_ID')
                ->where('m.USER_ID', $u->id)->whereNull('m.TISN_FECHAELIMINADO')->whereColumn('m.TISN_FECHACREADO', '>', 'n.TISN_FECHACREADO'))
            ->orderByDesc('n.TISN_FECHACREADO')->limit(30)
            ->get(['n.TISN_ID', 'n.TISN_TEXTO', 'n.TISN_AUTORNOMBRE', 'n.TISN_FECHACREADO', 's.TISO_ID', 's.TISO_CODIGOPTI']);
        foreach ($respuestas->unique('TISO_ID') as $r) {
            $texto = Str::limit(Str::squish((string) $r->TISN_TEXTO), 160);
            if (isset($out['c'.$r->TISO_ID])) { // ya avisa que quedó resuelto: un solo aviso que lleva la respuesta
                $out['c'.$r->TISO_ID]['texto'] = Str::limit(Str::squish((string) $r->TISN_TEXTO), 110).' · Confirma si funcionó o reábrelo.';
                $out['c'.$r->TISO_ID]['id'] .= ':'.$r->TISN_ID;

                continue;
            }
            $quien = trim((string) $r->TISN_AUTORNOMBRE);
            $out['r'.$r->TISO_ID] = [
                'id' => 'tic:respuesta:'.$r->TISN_ID,
                'tipo' => 'solicitud',
                'icono' => 'fa-comment-dots',
                'titulo' => ($quien !== '' ? Str::title(Str::lower(Str::before($quien, ' '))).' de TI' : 'TI').' respondió tu caso '.$codigo($r),
                'texto' => $texto,
                'nivel' => 'normal',
                'fecha' => Carbon::parse($r->TISN_FECHACREADO)->toIso8601String(),
                'url' => route('tic.pti.casos.show', $r->TISO_ID),
            ];
        }

        return array_values(array_slice($out, 0, 15));
    }
}
