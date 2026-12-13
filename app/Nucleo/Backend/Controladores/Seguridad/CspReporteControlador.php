<?php

namespace App\Nucleo\Backend\Controladores\Seguridad;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/** Recibe los reportes de la política de contenido (CSP) del navegador y los deja en el registro de seguridad. */
class CspReporteControlador extends Controller
{
    public function __invoke(Request $request)
    {
        $r = json_decode((string) $request->getContent(), true);
        $r = $r['csp-report'] ?? ($r[0]['body'] ?? $r);
        if (is_array($r)) {
            Log::channel('seguridad')->info('CSP: recurso que se bloquearía', [
                'pagina' => mb_substr((string) ($r['document-uri'] ?? $r['documentURL'] ?? ''), 0, 200),
                'directiva' => mb_substr((string) ($r['violated-directive'] ?? $r['effectiveDirective'] ?? ''), 0, 80),
                'recurso' => mb_substr((string) ($r['blocked-uri'] ?? $r['blockedURL'] ?? ''), 0, 200),
            ]);
        }

        return response()->noContent();
    }
}
