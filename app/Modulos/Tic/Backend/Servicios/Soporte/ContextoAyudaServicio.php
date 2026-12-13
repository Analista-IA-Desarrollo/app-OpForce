<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * «Pedir ayuda» con el contexto ya puesto: el botón de la barra superior (y el de las mini guías) manda la pantalla
 * en que estaba la persona (?desde=/ruta), y el formulario de caso llega con lo que se puede saber sin preguntar:
 * compañía (por la empresa del usuario en OpForce), tipo de soporte (aplicativo si se pidió desde un módulo de OpForce),
 * asunto con el nombre de la pantalla y una descripción guiada con módulo, pantalla y dirección.
 */
class ContextoAyudaServicio
{
    /** Línea de soporte para fallas de esta aplicación: OpForce (antes Zafora y Siamo Tools; los casos viejos traen esos nombres). */
    public const PISTAS_LINEA_APP = ['opforce', 'zafora', 'siamo tools'];

    /** ¿Puede la persona registrar casos? (mismo criterio que la pantalla de caso nuevo). */
    public static function puedePedir(?User $u): bool
    {
        if (! $u) {
            return false;
        }
        $p = new PlataformaTiPermisos($u);

        return $p->tiene('tic-solicitar') || $p->esEquipo();
    }

    /** Enlace a «Nueva solicitud» con la pantalla actual. En las pantallas de la propia mesa no se manda contexto. */
    public static function enlace(): string
    {
        $desde = request()->getRequestUri();
        $ruta = trim((string) parse_url($desde, PHP_URL_PATH), '/');
        if ($ruta === '' || str_starts_with($ruta, 'tic/pti/casos') || str_starts_with($ruta, 'tic/pti/mis-solicitudes')) {
            return route('tic.pti.casos.create');
        }

        return route('tic.pti.casos.create', ['desde' => mb_substr($desde, 0, 500)]);
    }

    /**
     * Valores iniciales del formulario. $empresas y $lineas son las listas válidas del formulario.
     *
     * @return array{empresa:?string,linea:?string,asunto:?string,descripcion:?string,contexto:array}
     */
    public static function prellenar(User $u, ?string $desde, array $empresas, array $lineas): array
    {
        $ctx = self::pantalla($desde);
        $empresa = self::empresaDe($u, $empresas);
        $linea = null;
        if ($ctx) { // cualquier pantalla de OpForce es una falla del aplicativo (las de equipos se piden desde su QR)
            $linea = collect($lineas)->first(fn ($l) => Str::contains(Str::lower(Str::ascii($l)), self::PISTAS_LINEA_APP));
        }
        $asunto = $ctx ? 'Problema en '.$ctx['pantalla'].': ' : null;
        $descripcion = $ctx ? implode("\n", [
            'Estaba en: '.$ctx['ruta'],
            'Dirección: '.$ctx['url'],
            '',
            'Qué estaba haciendo:',
            '',
            '',
            'Qué pasó (copia el mensaje de error si salió alguno):',
            '',
        ]) : null;

        return [
            'empresa' => $empresa,
            'linea' => $linea,
            'asunto' => $asunto,
            'descripcion' => $descripcion,
            'contexto' => [
                'nombre' => trim((string) $u->name) ?: (string) $u->username,
                'correo' => (string) $u->email,
                'empresa' => $empresa,
                'pantalla' => $ctx['ruta'] ?? null,
                'url' => $ctx['url'] ?? null,
            ],
        ];
    }

    /**
     * Módulo y pantalla de una dirección interna, buscando la opción del menú que mejor coincide.
     *
     * @return array{pantalla:string,ruta:string,url:string,tecnologia:bool}|null
     */
    public static function pantalla(?string $desde): ?array
    {
        $desde = trim((string) $desde);
        if ($desde === '' || ! str_starts_with($desde, '/') || str_starts_with($desde, '//')) {
            return null; // solo direcciones de esta misma aplicación
        }
        $path = trim((string) parse_url($desde, PHP_URL_PATH), '/');
        $cfg = MenuNavegacionServicio::estructura() ?? config('areas', []);
        $mejor = null;
        $largo = -1;
        foreach ($cfg['areas'] ?? [] as $clave => $area) {
            foreach ($area['items'] ?? [] as $it) {
                $u = trim((string) parse_url((string) ($it['url'] ?? ''), PHP_URL_PATH), '/');
                if ($u !== '' && ($path === $u || str_starts_with($path, $u.'/')) && strlen($u) > $largo) {
                    $largo = strlen($u);
                    $mejor = ['area' => $clave, 'areaNombre' => $area['name'] ?? $clave, 'item' => $it['label'] ?? $u];
                }
            }
        }
        if (! $mejor) {
            foreach ($cfg['areas'] ?? [] as $clave => $area) {
                foreach ($area['prefixes'] ?? [] as $p) {
                    $p = trim((string) $p, '/');
                    if ($p !== '' && str_starts_with($path, $p) && strlen($p) > $largo) {
                        $largo = strlen($p);
                        $mejor = ['area' => $clave, 'areaNombre' => $area['name'] ?? $clave, 'item' => null];
                    }
                }
            }
        }
        $dominio = null;
        if ($mejor) {
            foreach ($cfg['domains'] ?? [] as $dk => $d) {
                if (in_array($mejor['area'], $d['areas'] ?? [], true)) {
                    $dominio = ['clave' => $dk, 'nombre' => $d['short'] ?? $d['name'] ?? $dk];
                    break;
                }
            }
        }
        $pantalla = $mejor['item'] ?? $mejor['areaNombre'] ?? ('/'.$path);
        $ruta = implode(' › ', array_values(array_unique(array_filter([$dominio['nombre'] ?? null, $mejor['areaNombre'] ?? null, $mejor['item'] ?? null]))));

        return [
            'pantalla' => $pantalla,
            'ruta' => $ruta !== '' ? $ruta : $pantalla,
            'url' => url($desde),
            'tecnologia' => ($dominio['clave'] ?? null) === 'tecnologia' || str_starts_with($path, 'tic/') || str_starts_with($path, 'tecnologia/'),
        ];
    }

    /** Compañía de la mesa a partir de la empresa del usuario en OpForce (USUARIOS_EMPLEADORES), si es una de las válidas. */
    public static function empresaDe(User $u, array $empresas): ?string
    {
        $ids = DB::table('USUARIOS_EMPLEADORES')->where('USER_ID', $u->id)->pluck('EMPL_ID')->map(fn ($i) => (int) $i)->all();
        if (! $ids) {
            return null;
        }
        foreach (ConfiguracionTiServicio::equivalencias() as $nombre => $emplId) {
            if ($emplId && in_array((int) $emplId, $ids, true) && in_array($nombre, $empresas, true)) {
                return $nombre;
            }
        }

        return null;
    }
}
