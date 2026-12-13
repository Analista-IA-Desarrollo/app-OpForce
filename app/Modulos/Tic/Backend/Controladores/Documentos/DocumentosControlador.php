<?php

namespace App\Modulos\Tic\Backend\Controladores\Documentos;

use App\Modulos\Tic\Backend\Modelos\Documento;
use App\Modulos\Tic\Backend\Servicios\Documentos\DocumentosServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Plataforma TI · Documentos (§3.9). Ver: Admin, Equipo, Gerencia. Editar: Admin y Equipo. Borrar: Admin. */
class DocumentosControlador extends Controller
{
    public function __construct(protected DocumentosServicio $docs) {}

    protected function permisos(): PlataformaTiPermisos
    {
        return new PlataformaTiPermisos;
    }

    protected function exigirVer(): PlataformaTiPermisos
    {
        $p = $this->permisos();
        abort_unless($p->esEquipo() || $p->tiene('tic-gerencia'), 403, 'Los documentos del área son para el equipo de TI y gerencia.');

        return $p;
    }

    protected function exigirEditar(): void
    {
        abort_unless($this->permisos()->esEquipo(), 403, 'Tu rol es de solo lectura.');
    }

    public function index(Request $request)
    {
        $p = $this->exigirVer();
        $f = $request->only(['q', 'tipo', 'empresa', 'estado', 'rev']);

        return view('tic::documentos.index', $this->docs->pantalla($f) + [
            'f' => $f, 'tipos' => DocumentosServicio::TIPOS, 'estados' => DocumentosServicio::ESTADOS, 'responsables' => $this->docs->responsables(),
            'puedeEditar' => $p->esEquipo(), 'puedeBorrar' => $p->esAdmin(),
        ]);
    }

    public function show(Documento $documento)
    {
        $p = $this->exigirVer();

        return view('tic::documentos.show', [
            'd' => $documento->load('responsable:id,name,email'), 'versiones' => $this->docs->versiones($documento), 'tieneArchivo' => $this->docs->existeArchivo($documento),
            'responsables' => $this->docs->responsables(), 'tipos' => DocumentosServicio::TIPOS, 'estados' => DocumentosServicio::ESTADOS,
            'puedeEditar' => $p->esEquipo(), 'puedeBorrar' => $p->esAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        $this->exigirEditar();
        $d = $this->docs->guardar($request->all(), $request->file('archivo'));
        flash_alert('Documento guardado.', 'success');

        return redirect()->route('tic.pti.documentos.show', $d->TIDO_ID);
    }

    public function update(Request $request, Documento $documento)
    {
        $this->exigirEditar();
        $this->docs->guardar($request->all(), $request->file('archivo'), $documento);
        flash_alert('Documento actualizado.', 'success');

        return redirect()->route('tic.pti.documentos.show', $documento->TIDO_ID);
    }

    public function version(Request $request, Documento $documento)
    {
        $this->exigirEditar();
        $nuevo = $this->docs->nuevaVersion($documento, $request->all(), $request->file('archivo'));
        flash_alert('Versión '.$nuevo->TIDO_VERSION.' publicada; la anterior quedó obsoleta.', 'success');

        return redirect()->route('tic.pti.documentos.show', $nuevo->TIDO_ID);
    }

    public function destroy(Documento $documento)
    {
        abort_unless($this->permisos()->esAdmin(), 403, 'Solo un administrador borra documentos.');
        $documento->delete();
        flash_alert('Documento eliminado (el archivo se conserva).', 'warning');

        return redirect()->route('tic.pti.documentos.index');
    }

    public function archivo(Documento $documento)
    {
        $this->exigirVer();
        if ($this->docs->existeArchivo($documento)) {
            return disco_archivos()->response($documento->TIDO_ARCHIVO, $documento->TIDO_ARCHIVONOMBRE ?: basename($documento->TIDO_ARCHIVO));
        }
        abort_unless($documento->TIDO_ENLACE, 404, 'Este documento no tiene archivo ni enlace.');
        // Auditoría 2026-12: solo http/https (los importados no pasan por validar(); evita javascript:, data:, etc.).
        abort_unless(preg_match('~^https?://~i', $documento->TIDO_ENLACE), 404, 'Enlace no válido.');

        return redirect()->away($documento->TIDO_ENLACE);
    }
}
