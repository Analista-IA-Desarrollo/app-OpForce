<?php

namespace App\Modulos\Tic\Backend\Controladores\Encuesta;

use App\Modulos\Tic\Backend\Modelos\Encuesta;
use App\Modulos\Tic\Backend\Servicios\Encuesta\DirectorioServicio;
use App\Modulos\Tic\Backend\Servicios\Encuesta\EncuestaAdminServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Plataforma TI · Encuesta de sistemas, administración (§3.12). Ver: Admin y Gerencia. Operar: Admin. */
class EncuestaControlador extends Controller
{
    public function __construct(protected EncuestaAdminServicio $enc) {}

    protected function exigirVer(): PlataformaTiPermisos
    {
        $p = new PlataformaTiPermisos;
        abort_unless($p->verCostos(), 403, 'La encuesta de sistemas es para administradores y gerencia de TI.');

        return $p;
    }

    protected function exigirAdmin(): void
    {
        abort_unless((new PlataformaTiPermisos)->esAdmin(), 403, 'Solo un administrador de TI opera la encuesta.');
    }

    protected function quien(Request $r): string
    {
        return (string) ($r->user()->name ?? $r->user()->username ?? 'Admin');
    }

    public function index()
    {
        $p = $this->exigirVer();

        return view('tic::encuesta.index', $this->enc->pantalla() + ['puedeEditar' => $p->esAdmin()]);
    }

    public function destinatarios()
    {
        $this->exigirAdmin();
        $d = $this->enc->destinatarios() ?? [];
        $por = [];
        foreach ($d as $x) {
            $por[$x['empresa'] ?: 'Otra'] = ($por[$x['empresa'] ?: 'Otra'] ?? 0) + 1;
        }

        return response()->json(['total' => count($d), 'porEmpresa' => $por, 'personas' => $d]);
    }

    public function enviar(Request $request)
    {
        $this->exigirAdmin();
        @set_time_limit(600);
        $r = $request->input('modo') === 'uno'
            ? $this->enc->enviarUno((string) $request->input('correo'), $request->input('nombre'), $this->quien($request))
            : $this->enc->enviarTodos($this->quien($request));
        flash_alert('Enviada a '.$r['enviados'].' de '.$r['invitados'].($r['fallidos'] ? ' · '.$r['fallidos'].' fallaron (ver últimas notificaciones en Administración)' : '').'.', $r['fallidos'] ? 'warning' : 'success');

        return redirect()->route('tic.pti.encuesta.show', $r['ronda']->TIEN_ID);
    }

    public function directorio(Request $request)
    {
        $this->exigirAdmin();
        $request->validate(['archivo' => 'required|file|max:10240'], ['archivo.required' => 'Elige el archivo .xlsx del directorio.']);
        if (! in_array(mb_strtolower($request->file('archivo')->getClientOriginalExtension()), ['xlsx', 'xls'], true)) {
            throw ValidationException::withMessages(['archivo' => 'El directorio debe ser .xlsx.']);
        }
        try {
            $r = (new DirectorioServicio)->cargar($request->file('archivo')->getRealPath(), (string) ($request->user()->username ?? 'SYSTEM'));
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['archivo' => $e->getMessage()]);
        }
        flash_alert('Directorio cargado: '.$r['activos'].' activos, '.$r['inactivos'].' inactivos, '.$r['omitidas'].' filas omitidas'.($r['retirados'] ? ', '.$r['retirados'].' ya no están y quedaron inactivos' : '').'.', 'success');

        return redirect()->route('tic.pti.encuesta.index');
    }

    public function programar(Request $request)
    {
        $this->exigirAdmin();
        $r = $this->enc->programar($request->all(), $this->quien($request));
        flash_alert('Envío programado para el '.$r->TIEN_ENVIO->format('d/m/Y').'.', 'success');

        return redirect()->route('tic.pti.encuesta.index');
    }

    public function show(Encuesta $encuesta)
    {
        $p = $this->exigirVer();
        abort_if(in_array($encuesta->TIEN_ESTADO, ['Programada', 'Cancelada', 'Omitida'], true), 404);

        return view('tic::encuesta.resultados', $this->enc->resultados($encuesta) + ['puedeEditar' => $p->esAdmin()]);
    }

    public function recordar(Encuesta $encuesta)
    {
        $this->exigirAdmin();
        @set_time_limit(600);
        flash_alert('Recordatorio enviado a '.$this->enc->recordar($encuesta).'.', 'success');

        return redirect()->route('tic.pti.encuesta.show', $encuesta->TIEN_ID);
    }

    public function cerrar(Encuesta $encuesta)
    {
        $this->exigirAdmin();
        $this->enc->cerrar($encuesta);
        flash_alert('Encuesta cerrada.', 'success');

        return redirect()->route('tic.pti.encuesta.show', $encuesta->TIEN_ID);
    }

    public function quitar(Encuesta $encuesta)
    {
        $this->exigirAdmin();
        $this->enc->quitar($encuesta);
        flash_alert('Envío quitado.', 'success');

        return redirect()->route('tic.pti.encuesta.index');
    }
}
