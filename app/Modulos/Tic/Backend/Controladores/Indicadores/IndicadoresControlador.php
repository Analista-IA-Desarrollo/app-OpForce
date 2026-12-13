<?php

namespace App\Modulos\Tic\Backend\Controladores\Indicadores;

use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Indicadores\CacheIndicadores;
use App\Modulos\Tic\Backend\Servicios\Indicadores\FuenteIndicadores;
use App\Modulos\Tic\Backend\Servicios\Indicadores\KpiAdministracionServicio;
use App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use InvalidArgumentException;

/**
 * Plataforma TI · Indicadores (§3.3): tarjetas, comparación por compañía, histórico, ficha con análisis y notas,
 * metas y «no aplica» (administrador) y CSV del mes.
 * Ven: Admin, Equipo (sin retorno ni presupuesto) y Gerencia. Escriben notas: Admin y Equipo. Metas, «no aplica» y
 * fotos: Admin. Las pantallas se arman en el servidor; las acciones responden JSON si se piden así o vuelven a la
 * pantalla con un mensaje.
 */
class IndicadoresControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function permisos(): PlataformaTiPermisos
    {
        $p = new PlataformaTiPermisos;
        abort_unless($p->esEquipo() || $p->verCostos(), 403, 'No tienes acceso a los indicadores de TI.');

        return $p;
    }

    protected function ym(Request $r): string
    {
        $ym = (string) $r->query('ym', $r->input('ym', ''));
        $hoy = Fecha::ahora()->format('Y-m');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym) && $ym >= '2020-01' && $ym <= $hoy ? $ym : $hoy;
    }

    /** Todas las tarjetas del mes (api_kpisTodo), en caché mientras no cambien los datos. */
    protected function todos(PlataformaTiPermisos $p, string $ym): array
    {
        return CacheIndicadores::recordar('todos:'.$ym.':'.(int) $p->verKpiRestringido().(int) $p->verCostos(), fn () => FuenteIndicadores::kpi()->todos($ym, $p->verKpiRestringido(), $p->verCostos()));
    }

    public function index(Request $r)
    {
        $p = $this->permisos();
        $ym = $this->ym($r);
        $emp = KpiServicio::alcanceValido($r->query('empresa'));
        $vista = in_array($r->query('vista'), ['tarjetas', 'comparar', 'historico'], true) ? $r->query('vista') : 'tarjetas';
        $todos = $this->todos($p, $ym);
        // análisis del alcance elegido: con el consolidado se compara además entre compañías
        $porEmp = array_map(fn ($x) => $x['items'], $todos['porEmpresa']);
        $hallazgos = KpiServicio::hallazgos($emp === 'consolidado' ? $porEmp : ['consolidado' => $porEmp[$emp]]);
        $historico = $vista === 'historico'
            ? CacheIndicadores::recordar('hist:'.$ym.':'.$emp.':'.(int) $p->verKpiRestringido(), fn () => FuenteIndicadores::kpi()->historico($emp, $ym, $p->verKpiRestringido()))
            : null;

        return view('tic::indicadores.index', [
            'ym' => $ym, 'hoyYm' => Fecha::ahora()->format('Y-m'), 'empresa' => $emp, 'vista' => $vista, 'empresas' => PlataformaTiCatalogo::EMPRESAS,
            'todos' => $todos, 'items' => $todos['porEmpresa'][$emp]['items'], 'resumen' => $todos['porEmpresa'][$emp]['resumen'],
            'hallazgos' => $hallazgos, 'historico' => $historico, 'esAdmin' => $p->esAdmin(),
        ]);
    }

    /** Ficha de un indicador (api_kpiDetalle) con las notas de análisis de la compañía (D21). */
    public function ficha(Request $r, string $id)
    {
        $p = $this->permisos();
        $d = KpiCatalogo::def($id);
        abort_unless($d, 404, 'No encontré ese indicador.');
        abort_if(! empty($d['restringido']) && ! $p->verKpiRestringido(), 403, 'No tienes permiso para ver este indicador.');
        $ym = $this->ym($r);
        $emp = KpiServicio::alcanceValido($r->query('empresa'));
        $det = CacheIndicadores::recordar('ficha:'.$id.':'.$ym.':'.$emp.':'.(int) $p->verCostos(), fn () => FuenteIndicadores::kpi()->detalle($id, $ym, $emp, $p->verCostos()));

        return view('tic::indicadores.ficha', [
            'det' => $det, 'ym' => $ym, 'hoyYm' => Fecha::ahora()->format('Y-m'), 'empresa' => $emp, 'empresas' => PlataformaTiCatalogo::EMPRESAS,
            'notas' => KpiAdministracionServicio::notas($id, $emp), 'puedeComentar' => $p->esEquipo(), 'esAdmin' => $p->esAdmin(),
            'visibles' => KpiServicio::visibles($p->verKpiRestringido()),
        ]);
    }

    /** Respuesta común de las acciones: JSON para llamadas con fetch; si no, vuelve a la pantalla con el mensaje. */
    protected function responder(Request $r, bool $ok, string $mensaje, array $extra = [])
    {
        if ($r->wantsJson()) {
            return response()->json(['ok' => $ok, 'mensaje' => $mensaje] + $extra, $ok ? 200 : 422);
        }

        return back()->with($ok ? 'pti_ok' : 'pti_error', $mensaje)->withInput();
    }

    public function meta(Request $r, string $id)
    {
        $p = $this->permisos();
        abort_unless($p->esAdmin(), 403, 'Solo el administrador cambia las metas.');
        try {
            KpiAdministracionServicio::cambiarMeta($id, $r->input('valor'), $r->input('valor2'), (string) ($r->user()->username ?? 'SYSTEM'));
        } catch (InvalidArgumentException $e) {
            return $this->responder($r, false, $e->getMessage());
        }

        return $this->responder($r, true, 'Meta actualizada.');
    }

    public function aplica(Request $r, string $id)
    {
        $p = $this->permisos();
        abort_unless($p->esAdmin(), 403, 'Solo el administrador marca «no aplica».');
        $aplica = $r->boolean('aplica');
        try {
            KpiAdministracionServicio::marcarAplica($id, (string) $r->input('empresa'), $aplica, (string) ($r->user()->username ?? 'SYSTEM'));
        } catch (InvalidArgumentException $e) {
            return $this->responder($r, false, $e->getMessage());
        }

        return $this->responder($r, true, $aplica ? 'El indicador vuelve a aplicar a '.$r->input('empresa').'.' : 'Marcado como «no aplica» a '.$r->input('empresa').'.');
    }

    public function nota(Request $r, string $id)
    {
        $p = $this->permisos();
        abort_unless($p->esEquipo(), 403, 'Tu rol es de solo lectura.');
        abort_if(($d = KpiCatalogo::def($id)) && ! empty($d['restringido']) && ! $p->verKpiRestringido(), 403, 'No tienes permiso para este indicador.');
        $emp = KpiServicio::alcanceValido($r->input('empresa'));
        try {
            KpiAdministracionServicio::agregarNota($id, $this->ym($r), $emp, (string) $r->input('texto', ''), $r->user());
        } catch (InvalidArgumentException $e) {
            return $this->responder($r, false, $e->getMessage());
        }

        return $this->responder($r, true, 'Nota de análisis guardada.', ['comentarios' => KpiAdministracionServicio::notas($id, $emp)]);
    }

    /** CSV del mes (Indicadores_TI_<ym>.csv), con «No aplica» (D17). */
    public function csv(Request $r)
    {
        $p = $this->permisos();
        $ym = $this->ym($r);
        $c = CacheIndicadores::recordar('csv:'.$ym.':'.(int) $p->verKpiRestringido(), fn () => FuenteIndicadores::kpi()->csv($ym, $p->verKpiRestringido()));

        return response($c['csv'], 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$c['nombre'].'"']);
    }

    /** Guarda la foto del mes en TIC_KPI_HISTORIAL (administrador; la fase 3 lo hará sola el día 1, D23). */
    public function fotos(Request $r)
    {
        $p = $this->permisos();
        abort_unless($p->esAdmin(), 403, 'Solo el administrador guarda las fotos del histórico.');
        $ym = $this->ym($r);
        $n = KpiAdministracionServicio::guardarFotos(FuenteIndicadores::kpi(), $ym, (string) ($r->user()->username ?? 'SYSTEM'));

        return $this->responder($r, true, 'Foto de '.$ym.' guardada: '.$n.' valores.', ['guardadas' => $n]);
    }
}
