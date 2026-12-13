<?php

namespace App\Modulos\Tic\Backend\Controladores\Administracion;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\CatalogoTi;
use App\Modulos\Tic\Backend\Servicios\Administracion\AutomatizacionesServicio;
use App\Modulos\Tic\Backend\Servicios\Administracion\CatalogosTiServicio;
use App\Modulos\Tic\Backend\Servicios\Administracion\ConfiguracionPantallaServicio;
use App\Modulos\Tic\Backend\Servicios\Administracion\PerfilesTiServicio;
use App\Modulos\Tic\Backend\Servicios\Encuesta\EncuestaAdminServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/** Plataforma TI · Administración (§3.13), solo Admin TI: perfiles, configuración, catálogos, automatizaciones y notificaciones. */
class AdministracionControlador extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless((new PlataformaTiPermisos($request->user()))->esAdmin(), 403, 'La administración de la Plataforma TI es solo para administradores de TI.');

            return $next($request);
        });
    }

    protected function usuario(Request $r): string
    {
        return (string) ($r->user()->username ?? 'SYSTEM');
    }

    public function inicio()
    {
        return redirect()->route('tic.pti.administracion.perfiles');
    }

    /* ------------------------------------------------------------ perfiles */

    public function perfiles(PerfilesTiServicio $s)
    {
        $lista = $s->listar();

        return view('tic::administracion.perfiles', ['tab' => 'perfiles', 'lista' => $lista, 'candidatos' => $s->candidatos()->whereNotIn('id', $lista->pluck('id')->all()),
            'roles' => array_keys(PerfilesTiServicio::ROLES), 'lineas' => PlataformaTiCatalogo::LINEAS_SOPORTE]);
    }

    public function guardarPerfil(Request $request, PerfilesTiServicio $s)
    {
        $u = $s->guardar($request->all());
        flash_alert('Perfil de '.$u->name.' guardado.', 'success');

        return redirect()->route('tic.pti.administracion.perfiles');
    }

    public function borrarPerfil(Request $request, PerfilesTiServicio $s, int $usuario)
    {
        $s->quitar($usuario, (int) $request->user()->id);
        flash_alert('Se quitó el rol de la Plataforma TI (el usuario de OpForce sigue activo).', 'warning');

        return redirect()->route('tic.pti.administracion.perfiles');
    }

    public function costoHora(PerfilesTiServicio $s)
    {
        $r = $s->costoHoraDesdePresupuesto();
        flash_alert(count($r['actualizados']).' actualizados con el presupuesto '.$r['anio'].' ('.$r['horasMes'].' h/mes)'.($r['sinCoincidencia'] ? ' · sin coincidencia: '.implode(', ', $r['sinCoincidencia']) : '').'.', $r['sinCoincidencia'] ? 'warning' : 'success');

        return redirect()->route('tic.pti.administracion.perfiles');
    }

    /* ------------------------------------------------------- configuración */

    public function configuracion()
    {
        return view('tic::administracion.configuracion', ['tab' => 'configuracion', 'grupos' => ConfiguracionPantallaServicio::grupos(), 'cfg' => ConfiguracionTiServicio::todo()]);
    }

    public function guardarConfiguracion(Request $request, ConfiguracionPantallaServicio $s)
    {
        $n = $s->guardar($request->except(['_token', '_method']), $this->usuario($request));
        flash_alert($n ? 'Configuración guardada ('.$n.' cambios).' : 'No había cambios.', 'success');

        return redirect()->route('tic.pti.administracion.configuracion');
    }

    public function correoPrueba(Request $request)
    {
        $para = (string) $request->user()->email;
        abort_if($para === '', 422, 'Tu usuario no tiene correo.');
        $ok = EncuestaAdminServicio::enviar('Prueba', $para, 'Correo de prueba', '<h2>Las notificaciones funcionan</h2><p>Este correo lo envió la Plataforma TI de OpForce a pedido de '.e($request->user()->name).'.</p>');
        flash_alert($ok ? 'Correo de prueba enviado a '.$para.'.' : 'No se pudo enviar: revisa «Últimas notificaciones».', $ok ? 'success' : 'danger');

        return redirect()->route('tic.pti.administracion.configuracion');
    }

    /* ----------------------------------------------------------- catálogos */

    public function catalogos(CatalogosTiServicio $s)
    {
        return view('tic::administracion.catalogos', ['tab' => 'catalogos', 'listas' => $s->listas(), 'nombres' => CatalogosTiServicio::LISTAS]);
    }

    public function guardarCatalogo(Request $request, CatalogosTiServicio $s, ?CatalogoTi $catalogo = null)
    {
        $s->guardar($request->all(), $catalogo?->exists ? $catalogo : null);
        flash_alert('Catálogo actualizado.', 'success');

        return redirect()->route('tic.pti.administracion.catalogos');
    }

    public function borrarCatalogo(CatalogoTi $catalogo)
    {
        $catalogo->delete();
        flash_alert('Valor quitado de la lista.', 'warning');

        return redirect()->route('tic.pti.administracion.catalogos');
    }

    /* ------------------------------------------- automatizaciones y avisos */

    public function automatizaciones(AutomatizacionesServicio $s)
    {
        return view('tic::administracion.automatizaciones', ['tab' => 'automatizaciones'] + $s->panel());
    }

    public function cambiarAutomatizacion(Request $request, AutomatizacionesServicio $s, string $id)
    {
        $s->cambiar($id, $request->boolean('encender'), $this->usuario($request));
        flash_alert('Automatización '.($request->boolean('encender') ? 'activada' : 'apagada').'.', 'success');

        return redirect()->route('tic.pti.administracion.automatizaciones');
    }

    public function notificaciones(Request $request)
    {
        $tipo = (string) $request->query('tipo', '');
        $res = (string) $request->query('resultado', '');
        $q = DB::table('TIC_NOTIFICACIONES')
            ->when($tipo !== '', fn ($q) => $q->where('TINF_TIPO', $tipo))
            ->when($res === 'error', fn ($q) => $q->where('TINF_RESULTADO', 'like', 'Error%'))
            ->when($res === 'enviado', fn ($q) => $q->where('TINF_RESULTADO', 'Enviado'))
            ->when($res === 'omitido', fn ($q) => $q->where('TINF_RESULTADO', 'like', 'Omitido%'))
            ->orderByDesc('TINF_FECHA')->orderByDesc('TINF_ID');

        return view('tic::administracion.notificaciones', ['tab' => 'notificaciones', 'filas' => $q->paginate(50)->withQueryString(),
            'tipos' => DB::table('TIC_NOTIFICACIONES')->distinct()->orderBy('TINF_TIPO')->pluck('TINF_TIPO'), 'tipo' => $tipo, 'resultado' => $res]);
    }
}
