<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\DatosPlataformaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\LimitesSlaServicio;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Lecturas de la mesa de ayuda (frente A): lista de casos con filtros (casosVisibles_ gs:525-545), Mis solicitudes,
 * comentarios visibles, casos parecidos, problemas recurrentes y datos del tablero de costos (api_dashboardCostos gs:1014-1062).
 */
class ConsultaCasosServicio
{
    public const POR_PAGINA = 50;

    /** Código visible en SQL (C-0001 o TIC-00001). */
    public const SQL_CODIGO = 'coalesce("TISO_CODIGOPTI", \'TIC-\' || lpad("TISO_ID"::text, 5, \'0\'))';

    /**
     * Lista del equipo. Filtros: estado (abiertos | cerrados | todos | texto del estado), prioridad (texto), responsable
     * (id | 'sin'), empresa, q (código, asunto o solicitante), todo (histórico completo).
     *
     * @return array{casos:LengthAwarePaginator,enVentana:int,total:int,meses:int,todo:bool}
     */
    public static function lista(array $f): array
    {
        $meses = (int) ConfiguracionTiServicio::get('lista_casos_meses', 12);
        $todo = ! empty($f['todo']);
        $q = Solicitud::query()->with('asignado:id,name');
        $total = (clone $q)->count();
        if (! $todo && $meses > 0) {
            $corte = Fecha::ahora()->modify('first day of this month')->modify('-'.$meses.' months')->format('Y-m-01');
            $q->where(fn (Builder $w) => $w->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS)
                ->orWhereRaw('coalesce("TISO_FECHAMODIFICADO", "TISO_FECHACREADO") >= ?', [$corte]));
        }
        $enVentana = (clone $q)->count();
        $estado = $f['estado'] ?? 'abiertos';
        match (true) {
            $estado === 'abiertos' || $estado === '' => $q->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS),
            $estado === 'cerrados' => $q->whereIn('TISO_ESTADO', ['resuelta', 'cerrada']),
            $estado === 'todos' => null,
            default => $q->where('TISO_ESTADO', MesaCatalogo::codigoEstado($estado) ?? '-'),
        };
        if ($cp = MesaCatalogo::codigoPrioridad((string) ($f['prioridad'] ?? ''))) {
            $q->where('TISO_PRIORIDAD', $cp);
        }
        $r = (string) ($f['responsable'] ?? '');
        if ($r === 'sin') {
            $q->whereNull('TISO_ASIGNADO')->whereNull('TISO_RESPONSABLECORREO');
        } elseif ($r !== '' && ctype_digit($r)) {
            $q->where('TISO_ASIGNADO', (int) $r);
        }
        if (in_array($f['empresa'] ?? '', MesaCatalogo::empresas(), true)) {
            $q->where('TISO_EMPRESA', $f['empresa']);
        }
        if (($anio = (int) ($f['anio'] ?? 0)) >= 2000) {
            $q->whereRaw('extract(year from "TISO_FECHACREADO") = ?', [$anio]);
        }
        $texto = trim((string) ($f['q'] ?? ''));
        if ($texto !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($texto)).'%';
            $q->where(fn (Builder $w) => $w->whereRaw('lower('.self::SQL_CODIGO.') like ?', [$like])
                ->orWhereRaw('lower("TISO_TITULO") like ?', [$like])
                ->orWhereRaw('lower(coalesce("TISO_SOLICITANTENOMBRE", \'\')) like ?', [$like])
                ->orWhereRaw('lower(coalesce("TISO_SOLICITANTECORREO", \'\')) like ?', [$like]));
        }
        $casos = $q->orderByDesc('TISO_FECHACREADO')->orderByDesc('TISO_ID')->paginate(self::POR_PAGINA)->withQueryString();

        return ['casos' => $casos, 'enVentana' => $enVentana, 'total' => $total, 'meses' => $meses, 'todo' => $todo];
    }

    /** Casos de quien pidió: por usuario o por su correo (importados y externos). */
    public static function mias(User $u)
    {
        $correo = mb_strtolower(trim((string) $u->email));

        return Solicitud::query()->where(fn (Builder $w) => $w->where('USER_ID', $u->id)->orWhereRaw('lower("TISO_SOLICITANTECORREO") = ?', [$correo]))
            ->orderByDesc('TISO_FECHACREADO')->orderByDesc('TISO_ID')->limit(500)->get();
    }

    /** Semáforo del caso (slaTxt html:2935-2944): {texto, color: ok|warn|bad|mu}. */
    public static function semaforo(Solicitud $s): array
    {
        return LimitesSlaServicio::semaforo(CasosServicio::aMotor($s), Fecha::ahora());
    }

    /** Responsable visible: el usuario o, si fue un exempleado importado, su correo. */
    public static function responsable(Solicitud $s): string
    {
        if ($s->TISO_ASIGNADO) {
            return $s->relationLoaded('asignado') && $s->asignado ? (string) $s->asignado->name : EquipoTiServicio::nombre((int) $s->TISO_ASIGNADO);
        }

        return (string) $s->TISO_RESPONSABLECORREO;
    }

    /** Comentarios: el solicitante solo ve los públicos (sin la nota de asignación automática). */
    public static function notas(Solicitud $s, bool $todas)
    {
        $notas = $s->notas()->with('autor:id,name')->get();
        if ($todas) {
            return $notas;
        }

        return $notas->filter(fn ($n) => $n->TISN_TIPO === 'comentario' || (in_array($n->TISN_TIPO, ['sistema', 'estado'], true) && $n->TISN_EVENTO !== 'asignacion-auto'))->values();
    }

    /* ============================================================ casos parecidos */

    public static function parecidos(Solicitud $s): array
    {
        $an = new AnalisisCasosServicio;
        $caso = ['ID' => $s->codigo, 'Asunto' => $s->TISO_TITULO, 'Descripcion' => (string) $s->TISO_DESCRIPCION, 'Empresa' => (string) $s->TISO_EMPRESA];
        if (count(AnalisisCasosServicio::tokens($caso['Asunto'].' '.mb_substr($caso['Descripcion'], 0, 400))) < 2) {
            return [];
        }
        $desde = Fecha::ahora()->modify('first day of this month')->modify('-24 months')->format('Y-m-01');
        $filas = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->whereIn('TISO_ESTADO', ['resuelta', 'cerrada'])->where('TISO_ID', '<>', $s->TISO_ID)
            ->whereRaw('coalesce("TISO_FECHARESOLUCION", "TISO_FECHACIERRE") >= ?', [$desde])
            ->get(['TISO_ID', 'TISO_CODIGOPTI', 'TISO_TITULO', 'TISO_DESCRIPCION', 'TISO_EMPRESA', 'TISO_ESTADO', 'TISO_FECHARESOLUCION', 'TISO_FECHACIERRE', 'TISO_ASIGNADO', 'TISO_RESPONSABLECORREO', 'TISO_SOLICITANTENOMBRE']);
        $casos = [];
        foreach ($filas as $c) {
            $casos[] = ['ID' => $c->TISO_CODIGOPTI ?: 'TIC-'.str_pad((string) $c->TISO_ID, 5, '0', STR_PAD_LEFT), '_id' => $c->TISO_ID, 'Asunto' => $c->TISO_TITULO,
                'Descripcion' => (string) $c->TISO_DESCRIPCION, 'Empresa' => (string) $c->TISO_EMPRESA, 'Estado' => MesaCatalogo::estado($c->TISO_ESTADO),
                'Resuelto' => (string) $c->TISO_FECHARESOLUCION, 'Cerrado' => (string) $c->TISO_FECHACIERRE, 'Solicitante' => (string) $c->TISO_SOLICITANTENOMBRE,
                'Responsable' => $c->TISO_ASIGNADO ? 'u'.$c->TISO_ASIGNADO : (string) $c->TISO_RESPONSABLECORREO];
        }
        // Solo se piden los comentarios de los casos que comparten alguna palabra (descarta rápido, como el original).
        $q = AnalisisCasosServicio::tokens($caso['Asunto'].' '.mb_substr($caso['Descripcion'], 0, 400));
        $casos = array_values(array_filter($casos, function ($c) use ($q) {
            $crudo = AnalisisCasosServicio::sinTild($c['Asunto'].' '.mb_substr($c['Descripcion'], 0, 400));
            foreach ($q as $w) {
                if (str_contains($crudo, $w)) {
                    return true;
                }
            }

            return false;
        }));
        if (! $casos) {
            return [];
        }
        $com = [];
        foreach (DB::table('TIC_SOLICITUDES_NOTAS as n')->leftJoin('users as u', 'u.id', '=', 'n.USER_ID')->whereNull('n.TISN_FECHAELIMINADO')
            ->whereIn('n.TISO_ID', array_column($casos, '_id'))->get(['n.TISO_ID', 'n.TISN_TIPO', 'n.TISN_TEXTO', 'n.TISN_FECHACREADO', 'n.TISN_AUTORNOMBRE', 'u.name']) as $n) {
            $com[$n->TISO_ID][] = ['Autor' => $n->TISN_TIPO === 'sistema' ? 'Sistema' : (string) ($n->TISN_AUTORNOMBRE ?: $n->name), 'Texto' => (string) $n->TISN_TEXTO,
                'Fecha' => (string) $n->TISN_FECHACREADO, 'Publico' => $n->TISN_TIPO === 'comentario'];
        }
        $porCodigo = [];
        $nombres = [];
        foreach ($casos as $c) {
            $porCodigo[$c['ID']] = $com[$c['_id']] ?? [];
            if (str_starts_with($c['Responsable'], 'u')) {
                $nombres[$c['Responsable']] = EquipoTiServicio::nombre((int) substr($c['Responsable'], 1));
            } elseif ($c['Responsable'] !== '') {
                $nombres[$c['Responsable']] = explode('@', $c['Responsable'])[0];
            }
        }

        return $an->parecidos($caso, $casos, $porCodigo, $nombres);
    }

    /* ============================================================ recurrentes */

    /** Casos con los campos del motor más la descripción (300 caracteres) y el id interno. */
    public static function casosConDescripcion(): array
    {
        $desc = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->selectRaw('"TISO_ID", left(coalesce("TISO_DESCRIPCION", \'\'), 400) as d')->pluck('d', 'TISO_ID')->all();
        $casos = DatosPlataformaServicio::casos();
        foreach ($casos as &$c) {
            $c['Descripcion'] = $desc[$c['_id']] ?? '';
        }

        return $casos;
    }

    public static function recurrentes(?int $dias, bool $verCostos): array
    {
        return (new AnalisisCasosServicio)->recurrentes(self::casosConDescripcion(), DatosPlataformaServicio::inventario(), ConfiguracionTiServicio::todo(), $verCostos, $dias);
    }

    /* ============================================================ costos por caso */

    /**
     * Filas del tablero de costos: casos + mantenimientos hechos con minutos (Tipo «Mantenimiento preventivo»).
     * Cada fila: [id, idInterno, fecha (Y-m-d), año, mes, cliente, técnico, tipo, estado (Cerrado|En proceso), negocio, solicitante, descripción, horas, costo, compañía].
     */
    public static function filasCostos(): array
    {
        $nombre = [];
        foreach (DB::table('users')->get(['email', 'name']) as $u) {
            $nombre[mb_strtolower((string) $u->email)] = (string) $u->name;
        }
        $nom = fn ($correo) => $correo ? ($nombre[$correo] ?? explode('@', $correo)[0]) : 'Sin técnico';
        $titulos = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->pluck('TISO_TITULO', 'TISO_ID')->all();
        $filas = [];
        foreach (DatosPlataformaServicio::casos() as $c) {
            $f = substr((string) $c['Creado'], 0, 10);
            if (! $f) {
                continue;
            }
            $cerrado = in_array($c['Estado'], ['Resuelto', 'Cerrado'], true);
            $filas[] = [$c['ID'], $c['_id'], $f, (int) substr($f, 0, 4), (int) substr($f, 5, 2), ($c['Cliente'] ?: $c['Empresa']) ?: 'Sin cliente', $nom($c['Responsable']),
                ($c['Tipo'] ?: $c['Linea']) ?: 'Sin tipo', $cerrado ? 'Cerrado' : 'En proceso', $c['Negocio'] ?: 'Sin negocio', $c['Solicitante'] ?: 'Sin solicitante',
                mb_substr((string) ($titulos[$c['_id']] ?? $c['Asunto']), 0, 90), round((float) $c['Horas'], 2), round((float) $c['Costo'], 2), (string) $c['Empresa']];
        }
        try {
            $inv = [];
            foreach (DatosPlataformaServicio::inventario() as $e) {
                $inv[$e['ID']] = $e;
            }
            foreach (DatosPlataformaServicio::mantenimientos() as $m) {
                if (! $m['Hecha'] || ! ((float) $m['Minutos'] > 0)) {
                    continue;
                }
                $e = $inv[$m['EquipoID']] ?? [];
                $f = substr((string) $m['Hecha'], 0, 10);
                $filas[] = [$m['ID'], null, $f, (int) substr($f, 0, 4), (int) substr($f, 5, 2), ($m['Empresa'] ?: ($e['Empresa'] ?? '')) ?: 'Sin cliente', $nom($m['Responsable']),
                    'Mantenimiento preventivo', 'Cerrado', 'Sin negocio', ($e['Usuario'] ?? '') ?: 'Sin solicitante', 'Mantenimiento '.(($e['Etiqueta'] ?? '') ?: $m['EquipoID']),
                    round((float) $m['Minutos'] / 60, 2), round((float) $m['Costo'], 2), (string) ($m['Empresa'] ?: ($e['Empresa'] ?? ''))];
            }
        } catch (\Throwable) {
            // sin mantenimientos no cambia nada
        }
        usort($filas, fn ($a, $b) => strcmp($b[2], $a[2]));

        return $filas;
    }
}
